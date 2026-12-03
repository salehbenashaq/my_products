<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

/**
 * سلة مشتريات خاصة بـ API، محفوظة في جدول cart_items لكل مستخدم.
 * منفصلة عن سلة الجلسة (App\Services\Cart) حتى لا تتأثر واجهة الموقع.
 */
class ApiCart
{
    private const MAX_QUANTITY = 99;

    public function __construct(private User $user)
    {
    }

    /**
     * @return array<int, int>
     */
    public function contents(): array
    {
        return CartItem::query()
            ->where('user_id', $this->user->id)
            ->pluck('quantity', 'product_id')
            ->mapWithKeys(fn ($quantity, $productId) => [
                (int) $productId => min(self::MAX_QUANTITY, (int) $quantity),
            ])
            ->all();
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $item = CartItem::firstOrNew([
            'user_id' => $this->user->id,
            'product_id' => $productId,
        ]);

        $item->quantity = min(
            self::MAX_QUANTITY,
            (int) ($item->quantity ?? 0) + max(1, $quantity)
        );

        $item->save();
    }

    public function update(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($productId);

            return;
        }

        CartItem::updateOrCreate(
            [
                'user_id' => $this->user->id,
                'product_id' => $productId,
            ],
            ['quantity' => min(self::MAX_QUANTITY, $quantity)]
        );
    }

    public function remove(int $productId): void
    {
        CartItem::query()
            ->where('user_id', $this->user->id)
            ->where('product_id', $productId)
            ->delete();
    }

    public function clear(): void
    {
        CartItem::query()->where('user_id', $this->user->id)->delete();
    }

    public function isEmpty(): bool
    {
        return $this->contents() === [];
    }

    public function count(): int
    {
        return array_sum($this->contents());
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

        foreach ($items as $productId => $quantity) {
            $product = $products->get($productId);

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
        return Cart::shippingFor($this->subtotal());
    }

    public function total(): float
    {
        return round($this->subtotal() + $this->shipping(), 2);
    }

    /**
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
     * حذف سطور السلة التي لم تعد منتجاتها موجودة.
     *
     * @return array<int, int>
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

        foreach ($missing as $productId) {
            $this->remove($productId);
        }

        return $missing;
    }
}
