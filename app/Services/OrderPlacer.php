<?php

namespace App\Services;

use App\Exceptions\CheckoutInProgressException;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Support\PlacedOrder;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * نقطة واحدة لإنشاء الطلب وخصم المخزون، يستخدمها الموقع (سلة الجلسة) والـ API (سلة الداتابيز).
 *
 * الضمانات:
 *  1) قفل لكل مستخدم يمنع تنفيذ طلبين لنفس المشتري في وقت واحد.
 *  2) الكميات تُقرأ داخل القفل، فلا يبني الطلب الثاني على سلة قرأها قبل إفراغ الأولى.
 *  3) صفوف المنتجات تُقفل بـ FOR UPDATE بترتيب ثابت (id) لمنع الجمود عند تعدّد القطع.
 *  4) الخصم شرطي (stock >= quantity)، فلا يصبح المخزون سالبًا حتى لو تجاوز أحدهم الفحص.
 *  5) مفتاح Idempotency اختياري يعيد نفس الطلب عند تكرار الإرسال بدل إنشاء طلب ثانٍ.
 */
class OrderPlacer
{
    /** مدة قفل المستخدم بالثواني — أطول من أي طلب عادي، وأقصر من أن يعلّق المستخدم. */
    private const USER_LOCK_SECONDS = 15;

    /** أقصى انتظار لقفل المستخدم قبل إرجاع «طلبك قيد المعالجة». */
    private const USER_LOCK_WAIT = 10;

    /** مدة تذكّر مفتاح Idempotency (24 ساعة). */
    private const IDEMPOTENCY_TTL = 86400;

    /**
     * @param  callable():array<int, int>  $resolveQuantities  تُنفَّذ داخل القفل لتقرأ أحدث محتوى للسلة
     * @param  array<string, mixed>  $data  بيانات التوصيل المتحقَّق منها
     * @param  callable|null  $withinTransaction  عمل إضافي داخل نفس المعاملة (مثل إفراغ سلة الـ API)
     */
    public function place(
        int $userId,
        callable $resolveQuantities,
        array $data,
        ?string $idempotencyKey = null,
        ?callable $withinTransaction = null,
    ): PlacedOrder {
        $cacheKey = $idempotencyKey !== null && $idempotencyKey !== ''
            ? 'checkout:idempotency:'.$userId.':'.$idempotencyKey
            : null;

        try {
            return Cache::lock('checkout:user:'.$userId, self::USER_LOCK_SECONDS)
                ->block(self::USER_LOCK_WAIT, function () use ($userId, $resolveQuantities, $data, $cacheKey, $withinTransaction): PlacedOrder {
                    if ($cacheKey !== null && ($existing = Cache::get($cacheKey)) !== null) {
                        return new PlacedOrder(Order::query()->findOrFail((int) $existing), true);
                    }

                    $order = $this->transaction($userId, (array) $resolveQuantities(), $data, $withinTransaction);

                    if ($cacheKey !== null) {
                        Cache::put($cacheKey, $order->getKey(), self::IDEMPOTENCY_TTL);
                    }

                    return new PlacedOrder($order);
                });
        } catch (LockTimeoutException) {
            throw new CheckoutInProgressException();
        }
    }

    /**
     * @param  array<int, int>  $quantities
     * @param  array<string, mixed>  $data
     */
    private function transaction(int $userId, array $quantities, array $data, ?callable $withinTransaction): Order
    {
        // ثلاث محاولات: إن اختار MySQL إحداها كضحية لجمود، تُعاد المعاملة كاملة بدل أن يفشل الطلب.
        return DB::transaction(function () use ($userId, $quantities, $data, $withinTransaction): Order {
            $quantities = array_filter(
                array_map('intval', $quantities),
                fn (int $quantity): bool => $quantity > 0
            );

            if ($quantities === []) {
                throw new InsufficientStockException(['سلتك فارغة، أضف قطعة واحدة على الأقل قبل إتمام الطلب']);
            }

            // ترتيب ثابت للمعرّفات: معاملتان تشملان نفس القطع يقفلان الصفوف بالترتيب ذاته فلا تتصادم.
            $products = Product::query()
                ->whereIn('id', array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shortages = [];
            $subtotal = 0.0;

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product) {
                    $shortages[] = '«قطعة رقم '.$productId.'»: حُذفت من المتجر وأُزيلت من سلتك';

                    continue;
                }

                $available = (int) $product->stock;

                if ($quantity > $available) {
                    $shortages[] = '«'.$product->name.'»: المتاح '.$available.' فقط وطلبت '.$quantity;
                }

                $subtotal += round((float) $product->price * $quantity, 2);
            }

            if ($shortages !== []) {
                throw new InsufficientStockException($shortages);
            }

            $subtotal = round($subtotal, 2);
            $shipping = Cart::shippingFor($subtotal);

            $order = Order::create([
                ...$data,
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'total' => round($subtotal + $shipping, 2),
                'status' => 'pending',
            ]);

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => round((float) $product->price * $quantity, 2),
                ]);

                // خصم مشروط: يخصم فقط إن كان المتاح يكفي في لحظة الخصم نفسها.
                $affected = Product::query()
                    ->whereKey($product->id)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($affected === 0) {
                    throw new InsufficientStockException([
                        '«'.$product->name.'»: تغيّر المخزون أثناء إتمام الطلب، أعد المحاولة',
                    ]);
                }
            }

            if ($withinTransaction !== null) {
                $withinTransaction();
            }

            return $order;
        }, 3);
    }
}
