<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * طلب آخر لنفس المستخدم ما زال قيد المعالجة، فلم ننتظر أكثر من المهلة المسموحة.
 */
class CheckoutInProgressException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('ui.messages.order_in_progress'));
    }
}
