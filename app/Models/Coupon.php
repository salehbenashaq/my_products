<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public const TYPES = [
        'percent' => 'نسبة مئوية',
        'fixed' => 'مبلغ ثابت',
    ];

    protected $fillable = [
        'code',
        'type',
        'value',
        'max_discount',
        'min_subtotal',
        'per_user_limit',
        'active',
        'usage_limit',
        'used_count',
        'expires_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_subtotal' => 'decimal:2',
        'per_user_limit' => 'integer',
        'active' => 'boolean',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    /**
     * سبب عدم صلاحية الكوبون، أو null إن كان صالحًا للاستخدام.
     */
    public function rejectionReason(float $subtotal): ?string
    {
        if (! $this->active) {
            return __('ui.messages.coupon_inactive');
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return __('ui.messages.coupon_expired');
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return __('ui.messages.coupon_exhausted');
        }

        if ($subtotal < (float) $this->min_subtotal) {
            return __('ui.messages.coupon_minimum', [
                'amount' => \App\Support\Money::format($this->min_subtotal),
            ]);
        }

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }

    /**
     * عدد مرات استخدام الكوبون من هذا المستخدم في طلبات غير ملغاة.
     */
    public function usageCountForUser(int $userId): int
    {
        return Order::query()
            ->where('user_id', $userId)
            ->where('coupon_code', $this->code)
            ->where('status', '!=', 'cancelled')
            ->count();
    }
}
