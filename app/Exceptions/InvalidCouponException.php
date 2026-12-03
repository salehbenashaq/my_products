<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * كود خصم غير صالح (غير موجود، منتهٍ، مستنفد، أو لا يبلغ الحد الأدنى).
 */
class InvalidCouponException extends RuntimeException
{
}
