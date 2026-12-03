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
        parent::__construct('طلبك السابق ما زال قيد المعالجة، انتظر لحظة ثم أعد المحاولة.');
    }
}
