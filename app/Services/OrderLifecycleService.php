<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderLifecycleService
{
    private const NEXT_STATUS = [
        'pending' => 'confirmed',
        'confirmed' => 'shipping',
        'shipping' => 'completed',
    ];

    public function transition(Order $order, string $targetStatus, bool $customerCancellation = false): Order
    {
        return DB::transaction(function () use ($order, $targetStatus, $customerCancellation) {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $currentStatus = $lockedOrder->order_status;

            if (in_array($currentStatus, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'order_status' => 'Đơn hàng đã kết thúc nên không thể thay đổi trạng thái.',
                ]);
            }

            if ($customerCancellation && $currentStatus !== 'pending') {
                throw ValidationException::withMessages(['order_status' => 'Chỉ có thể tự hủy đơn đang chờ xác nhận.']);
            }
            if (in_array($targetStatus, ['shipping', 'completed'], true)
                && $lockedOrder->payment_method !== 'cod' && $lockedOrder->payment_status !== 'paid') {
                throw ValidationException::withMessages(['payment_status' => 'Cần xác nhận thanh toán trước khi giao hàng.']);
            }

            $allowed = [self::NEXT_STATUS[$currentStatus] ?? null, 'cancelled'];
            if (! in_array($targetStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'order_status' => 'Không thể chuyển trạng thái đơn hàng theo chiều ngược hoặc bỏ qua bước xử lý.',
                ]);
            }

            if ($targetStatus === 'cancelled') {
                $this->restoreInventory($lockedOrder);
                $this->releaseVoucher($lockedOrder);

                if ($lockedOrder->payment_status === 'paid') {
                    $lockedOrder->refund_status = 'pending';
                }
            }

            if ($targetStatus === 'completed' && $lockedOrder->payment_method === 'cod' && $lockedOrder->payment_status === 'unpaid') {
                $lockedOrder->payment_status = 'paid';
            }

            $lockedOrder->order_status = $targetStatus;
            $lockedOrder->save();

            return $lockedOrder->fresh(['user', 'voucher', 'items.variant.product']);
        }, 3);
    }

    public function reconcileVietQr(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_method !== 'vietqr') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Chỉ có thể đối soát thanh toán cho đơn chuyển khoản VietQR.',
                ]);
            }

            if (in_array($lockedOrder->order_status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Không thể đối soát một đơn hàng đã kết thúc.',
                ]);
            }

            if ($lockedOrder->payment_status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Giao dịch này đã được đối soát trước đó.',
                ]);
            }

            $lockedOrder->payment_status = 'paid';
            if ($lockedOrder->order_status === 'pending') {
                $lockedOrder->order_status = 'confirmed';
            }
            $lockedOrder->save();

            return $lockedOrder->fresh();
        }, 3);
    }

    public function confirmRefund(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->order_status !== 'cancelled' || $locked->refund_status !== 'pending' || $locked->payment_status !== 'paid') {
                throw ValidationException::withMessages(['refund_status' => 'Đơn không ở trạng thái chờ hoàn tiền.']);
            }
            $locked->update(['refund_status' => 'completed', 'payment_status' => 'refunded',
                'refunded_at' => now(), 'refund_confirmed_by' => auth()->id()]);
        });
    }

    public function expireVnpay(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();

            if (! $lockedOrder
                || $lockedOrder->payment_method !== 'vnpay'
                || $lockedOrder->payment_status !== 'unpaid'
                || $lockedOrder->order_status !== 'pending'
                || ! $lockedOrder->payment_expires_at
                || $lockedOrder->payment_expires_at->isFuture()) {
                return false;
            }

            $this->restoreInventory($lockedOrder);
            $this->releaseVoucher($lockedOrder);
            $lockedOrder->update(['order_status' => 'cancelled']);

            return true;
        }, 3);
    }

    private function restoreInventory(Order $order): void
    {
        $items = $order->items()->orderBy('product_variant_id')->lockForUpdate()->get();
        $variantIds = $items->pluck('product_variant_id')->unique()->sort()->values();
        $variants = ProductVariant::query()
            ->whereIn('id', $variantIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $variants->get($item->product_variant_id)?->increment('stock_quantity', $item->quantity);
        }
    }

    private function releaseVoucher(Order $order): void
    {
        if (! $order->voucher_id) {
            return;
        }

        $voucher = Voucher::query()->whereKey($order->voucher_id)->lockForUpdate()->first();
        if ($voucher && $voucher->used_count > 0) {
            $voucher->decrement('used_count');
        }
    }
}
