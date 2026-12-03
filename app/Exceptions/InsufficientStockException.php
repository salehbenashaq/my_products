<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * تعذّر إتمام الطلب لأن كمية إحدى القطع تتجاوز المخزون المتاح.
 */
class InsufficientStockException extends RuntimeException
{
    /**
     * @param  array<int, string>  $details  وصف عربي لكل قطعة ناقصة
     */
    public function __construct(public readonly array $details)
    {
        parent::__construct(__('ui.messages.stock_failed', ['details' => implode(', ', $details)]));
    }
}
