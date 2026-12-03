<?php

namespace App\Support;

use App\Models\Order;

/**
 * ناتج محاولة إتمام طلب: الطلب نفسه، وهل أُعيد من مفتاح Idempotency سابق.
 */
final class PlacedOrder
{
    public function __construct(
        public readonly Order $order,
        public readonly bool $replayed = false,
    ) {
    }
}
