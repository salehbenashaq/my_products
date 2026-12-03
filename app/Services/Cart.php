<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

/**
 * سلة مشتريات واحدة لكل مستخدم، محفوظة في جدول cart_items.
 *
 * يستخدمها الموقع والـ API معًا، فلا توجد سلتان مختلفتان بعد اليوم.
 * للزوار غير المسجّلين (لا يوجد مستخدم) يبقى الاحتياط في الجلسة كما كان.
 */
class Cart
{
    public const FREE_SHIPPING_THRESHOLD = 500;

    public const SHIPPING_FEE = 25;

    private const SESSION_KEY = 'cart.items';

    private const MAX_QUANTITY = 99;

    public function __construct(private ?User $user = null)
    {
    }

    public static function forUser(?User $user): self
    {
        return new self($user);
    }

    /**
     * @return array<int, int>
     */
    public function contents(): array
    {
        $userId = $this->userId();

        if ($userId !== null) {
            return CartItem::query()
                ->where('user_id', $userId)
                ->pluck('quantity', 'product_id')
                ->mapWithKeys(fn ($quantity, $productId) => [
                    (int) $productId => min(self::MAX_QUANTITY, (int) $quantity),
                ])
                ->all();
        }

        $raw = session()->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $id => $quantity) {
            $id = (int) $id;
            $quantity = (int) $quantity;

            if ($id > 0 && $quantity > 0) {
                $items[$id] = min(self::MAX_QUANTITY, $quantity);
            }
        }

        return $items;
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $quantity = max(1, $quantity);
        $userId = $this->userId();

        if ($userId !== null) {
            $item = CartItem::firstOrNew([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            $item->quantity = min(self::MAX_QUANTITY, (int) ($item->quantity ?? 0) + $quantity);
            $item->save();

            return;
        }

        $items = $this->contents();
        $current = $items[$productId] ?? 0;
        $items[$productId] = min(self::MAX_QUANTITY, $current + $quantity);

        $this->saveSession($items);
    }

    public function update(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($productId);

            return;
        }

        $quantity = min(self::MAX_QUANTITY, $quantity);
        $userId = $this->userId();

        if ($userId !== null) {
            CartItem::updateOrCreate(
                [
                    'user_id' => $userId,
                    'product_id' => $productId,
                ],
                ['quantity' => $quantity]
            );

            return;
        }

        $items = $this->contents();
        $items[$productId] = $quantity;

        $this->saveSession($items);
    }

    public function remove(int $productId): void
    {
        $userId = $this->userId();

        if ($userId !== null) {
            CartItem::query()
                ->where('user_id', $userId)
                ->where('product_id', $productId)
                ->delete();

            return;
        }

        $items = $this->contents();
        unset($items[$productId]);

        $this->saveSession($items);
    }

    public function clear(): void
    {
        $userId = $this->userId();

        if ($userId !== null) {
            CartItem::query()->where('user_id', $userId)->delete();

            return;
        }

        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum($this->contents());
    }

    public function isEmpty(): bool
    {
        return $this->contents() === [];
    }

    /**
     * @return array<int, array{product: Product, quantity: int, line_total: float}>
     */
    public function items(): array
    {
        $items = $this->contents();

        if ($items === []) {
            return [];
        }

        $products = Product::query()
            ->with('category')
            ->whereIn('id', array_keys($items))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $id => $quantity) {
            $product = $products->get($id);

            if (! $product) {
                continue;
            }

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'line_total' => round((float) $product->price * $quantity, 2),
            ];
        }

        return $lines;
    }

    public function subtotal(): float
    {
        $subtotal = 0.0;

        foreach ($this->items() as $line) {
            $subtotal += $line['line_total'];
        }

        return round($subtotal, 2);
    }

    public function shipping(): float
    {
        return self::shippingFor($this->subtotal());
    }

    public static function shippingFor(float $subtotal): float
    {
        if ($subtotal <= 0 || $subtotal >= self::FREE_SHIPPING_THRESHOLD) {
            return 0.0;
        }

        return (float) self::SHIPPING_FEE;
    }

    public function total(): float
    {
        return round($this->subtotal() + $this->shipping(), 2);
    }

    /**
     * القطع التي تتجاوز كميتها المخزون المتاح.
     *
     * @return array<int, array{product: Product, requested: int, available: int}>
     */
    public function shortages(): array
    {
        $shortages = [];

        foreach ($this->items() as $line) {
            $available = (int) $line['product']->stock;

            if ($line['quantity'] > $available) {
                $shortages[] = [
                    'product' => $line['product'],
                    'requested' => $line['quantity'],
                    'available' => $available,
                ];
            }
        }

        return $shortages;
    }

    /**
     * حذف القطع التي لم تعد موجودة في المتجر من السلة.
     *
     * @return array<int, int>  معرّفات القطع المحذوفة
     */
    public function pruneMissing(): array
    {
        $items = $this->contents();

        if ($items === []) {
            return [];
        }

        $existing = Product::query()
            ->whereIn('id', array_keys($items))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $missing = array_values(array_diff(array_keys($items), $existing));

        foreach ($missing as $id) {
            $this->remove($id);
        }

        return $missing;
    }

    private function userId(): ?int
    {
        return $this->user?->id ?? auth()->id();
    }

    /**
     * @param  array<int, int>  $items
     */
    private function saveSession(array $items): void
    {
        if ($items === []) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, $items);
    }
}
