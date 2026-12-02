<?php

namespace App\Support;

class Money
{
    /**
     * تنسيق المبلغ بدون أصفار عشرية زائدة: 780.00 → 780 و 245.50 → 245.5.
     */
    public static function format(float|int|string|null $amount): string
    {
        $formatted = number_format((float) $amount, 2, '.', ',');

        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
