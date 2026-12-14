<?php

namespace App\Services;

use App\Models\Order;

class OrderExpiryService
{
    public function __construct(private readonly OrderLifecycleService $lifecycle) {}

    public function expire(?int $limit = null): int
    {
        $expired = 0;
        $processed = 0;
        Order::query()->where('payment_method', 'vnpay')->where('payment_status', 'unpaid')
            ->where('order_status', 'pending')->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())->orderBy('id')
            ->chunkById(100, function ($orders) use (&$expired, &$processed, $limit) {
                foreach ($orders as $order) {
                    if ($limit !== null && $processed >= $limit) {
                        return false;
                    }
                    $processed++;
                    $expired += $this->lifecycle->expireVnpay($order) ? 1 : 0;
                }

                return true;
            });

        return $expired;
    }
}
