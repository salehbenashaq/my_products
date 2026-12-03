<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('db:backup', ['--keep-days' => 7])
            ->dailyAt('01:30')
            ->onOneServer();

        // تحرير المخزون المحجوز: معطّل افتراضيًا حتى تُحدَّد سياسة الطلبات المعلقة.
        if ($days = config('store.orders.expire_pending_days')) {
            $schedule->command('orders:expire-pending', ['--days' => (int) $days])
                ->dailyAt('03:00')
                ->onOneServer();
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
