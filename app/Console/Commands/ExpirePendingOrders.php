<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderStatusUpdater;
use Illuminate\Console\Command;
use Throwable;

/**
 * تحرير المخزون المحجوز في الطلبات المعلقة القديمة.
 *
 * الطلب يخصم المخزون لحظة إنشائه، فإن لم يؤكّده العميل يبقى محجوزًا.
 * هذا الأمر يلغي الطلبات المعلقة الأقدم من عدد الأيام المحدد ويعيد الكميات.
 */
class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending
                            {--days=3 : عدد الأيام قبل اعتبار الطلب مهملًا}
                            {--dry-run : عرض الطلبات التي ستُلغى دون تنفيذ}';

    protected $description = 'إلغاء الطلبات المعلقة القديمة وإعادة مخزونها إلى المتجر';

    public function handle(OrderStatusUpdater $statuses): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');

        $orders = Order::query()
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subDays($days))
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            $this->info('لا توجد طلبات معلقة أقدم من '.$days.' يومًا.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->table(
                ['الطلب', 'العميل', 'التاريخ', 'الإجمالي'],
                $orders->map(fn (Order $order) => [
                    $order->id,
                    $order->customer_name,
                    $order->created_at?->toDateTimeString(),
                    $order->total,
                ])->all()
            );

            $this->warn('وضع المعاينة: لم يُلغَ أي طلب.');

            return self::SUCCESS;
        }

        $cancelled = 0;

        foreach ($orders as $order) {
            try {
                if ($statuses->update($order, 'cancelled')) {
                    $cancelled++;
                }
            } catch (Throwable $e) {
                $this->error('تعذّر إلغاء الطلب #'.$order->id.': '.$e->getMessage());
            }
        }

        $this->info('أُلغي '.$cancelled.' طلبًا من '.$orders->count().' وأُعيد مخزونها.');

        return self::SUCCESS;
    }
}
