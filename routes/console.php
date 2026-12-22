<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Order;
use App\Services\OrderLifecycleService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:expire-vnpay', function (OrderLifecycleService $lifecycle) {
    $expired = 0;

    Order::query()
        ->where('payment_method', 'vnpay')
        ->where('payment_status', 'unpaid')
        ->where('order_status', 'pending')
        ->whereNotNull('payment_expires_at')
        ->where('payment_expires_at', '<=', now())
        ->orderBy('id')
        ->chunkById(100, function ($orders) use ($lifecycle, &$expired): void {
            foreach ($orders as $order) {
                $expired += $lifecycle->expireVnpay($order) ? 1 : 0;
            }
        });

    $this->info("Đã giải phóng {$expired} đơn VNPay quá hạn.");
})->purpose('Hủy đơn VNPay chưa thanh toán quá hạn và hoàn kho/voucher đúng một lần');

Schedule::command('orders:expire-vnpay')->everyMinute()->withoutOverlapping();
Schedule::command('spa:send-reminders')->hourly()->withoutOverlapping();
