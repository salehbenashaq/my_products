<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'قيد المراجعة',
        'confirmed' => 'مؤكد',
        'shipped' => 'قيد التوصيل',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ];

    protected $fillable = [
        'user_id',
        'customer_name',
        'phone',
        'city',
        'address',
        'notes',
        'coupon_code',
        'discount',
        'subtotal',
        'shipping',
        'total',
        'status',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * هل ما زال الطلب داخل مدة الإلغاء المسموحة للعميل؟
     */
    public function isWithinCancelWindow(): bool
    {
        if ($this->created_at === null) {
            return false;
        }

        $minutes = (int) config('store.orders.cancel_window_minutes', 60);

        return $this->created_at->greaterThanOrEqualTo(now()->subMinutes($minutes));
    }

    public function canBeCancelledBy(?User $user): bool
    {
        return $user !== null
            && (int) $this->user_id === (int) $user->id
            && $this->status === 'pending'
            && $this->isWithinCancelWindow();
    }

    public function statusLabel(): string
    {
        $key = 'ui.status.'.$this->status;
        $translated = __($key);

        return $translated === $key
            ? (self::STATUSES[$this->status] ?? $this->status)
            : $translated;
    }
}
