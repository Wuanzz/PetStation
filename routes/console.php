<?php

use App\Services\OrderExpiryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:expire-vnpay', function (OrderExpiryService $expiry) {
    $expired = $expiry->expire();

    $this->info("Đã giải phóng {$expired} đơn VNPay quá hạn.");
})->purpose('Hủy đơn VNPay chưa thanh toán quá hạn và hoàn kho/voucher đúng một lần');

Schedule::command('orders:expire-vnpay')->everyMinute()->withoutOverlapping();
