<?php

namespace App\Services;

use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\Product;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * تغيير حالة الطلب في مكان واحد: يُعيد المخزون عند الإلغاء، ويرسل إشعار البريد.
 */
class OrderStatusUpdater
{
    /**
     * @return bool  false إن كانت الحالة نفسها بالفعل
     *
     * @throws DomainException  إن كان الطلب ملغيًا
     */
    public function update(Order $order, string $status): bool
    {
        $previous = $order->status;

        if ($previous === $status) {
            return false;
        }

        if ($previous === 'cancelled') {
            throw new DomainException(
                'الطلب #'.$order->id.' ملغي، ولا يمكن تغيير حالته حتى لا تختلّ الكميات.'
            );
        }

        DB::transaction(function () use ($order, $status): void {
            if ($status === 'cancelled') {
                $order->load('items');

                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::query()
                            ->whereKey($item->product_id)
                            ->increment('stock', $item->quantity);
                    }
                }
            }

            $order->update(['status' => $status]);
        });

        $this->notify($order, $previous);

        return true;
    }

    private function notify(Order $order, string $previous): void
    {
        $email = $order->user?->email;

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new OrderStatusChangedMail($order, $previous));
        } catch (\Throwable $e) {
            Log::warning('تعذّر إرسال بريد تحديث الطلب #'.$order->id.': '.$e->getMessage());
        }
    }
}
