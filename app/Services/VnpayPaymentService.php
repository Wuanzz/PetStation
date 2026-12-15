<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class VnpayPaymentService
{
    public function handle(array $input): array
    {
        $params = $this->signedParams($input);
        if (! $this->hasValidSignature($input, $params)) {
            return ['code' => '97', 'message' => 'Chữ ký không hợp lệ', 'order' => null, 'successful' => false];
        }

        $orderCode = (string) ($params['vnp_TxnRef'] ?? '');

        return DB::transaction(function () use ($orderCode, $params): array {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->where('payment_method', 'vnpay')
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return ['code' => '01', 'message' => 'Không tìm thấy đơn hàng', 'order' => null, 'successful' => false];
            }

            $rawAmount = (string) ($params['vnp_Amount'] ?? '');
            if ($rawAmount === '' || ! ctype_digit($rawAmount) || (int) $rawAmount !== (int) $order->total_amount * 100) {
                return ['code' => '04', 'message' => 'Số tiền không hợp lệ', 'order' => $order, 'successful' => false];
            }

            if ($order->payment_status === 'paid') {
                return ['code' => '02', 'message' => 'Đơn hàng đã được xác nhận', 'order' => $order, 'successful' => true];
            }

            if ($order->order_status === 'cancelled') {
                return ['code' => '02', 'message' => 'Đơn hàng đã hết hạn hoặc bị hủy', 'order' => $order, 'successful' => false];
            }

            $providerSuccessful = ($params['vnp_ResponseCode'] ?? null) === '00'
                && (! isset($params['vnp_TransactionStatus']) || $params['vnp_TransactionStatus'] === '00');

            if (! $providerSuccessful) {
                return ['code' => '00', 'message' => 'Đã ghi nhận kết quả giao dịch', 'order' => $order, 'successful' => false];
            }

            $transactionRef = (string) ($params['vnp_TransactionNo'] ?? '');
            if ($transactionRef !== '' && Order::query()
                ->where('payment_transaction_ref', $transactionRef)
                ->whereKeyNot($order->id)
                ->exists()) {
                return ['code' => '02', 'message' => 'Mã giao dịch đã được sử dụng', 'order' => $order, 'successful' => false];
            }

            $order->update([
                'payment_status' => 'paid',
                'payment_transaction_ref' => $transactionRef !== '' ? $transactionRef : null,
                'order_status' => 'confirmed',
            ]);

            return ['code' => '00', 'message' => 'Xác nhận thanh toán thành công', 'order' => $order->fresh(), 'successful' => true];
        }, 3);
    }

    public function signedParams(array $input): array
    {
        unset($input['vnp_SecureHash'], $input['vnp_SecureHashType']);
        $params = array_filter(
            $input,
            fn ($value, $key) => str_starts_with((string) $key, 'vnp_') && is_scalar($value),
            ARRAY_FILTER_USE_BOTH
        );
        ksort($params);

        return $params;
    }

    public function buildQuery(array $params): string
    {
        return collect($params)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value, $key) => urlencode((string) $key).'='.urlencode((string) $value))
            ->implode('&');
    }

    private function hasValidSignature(array $input, array $params): bool
    {
        $receivedHash = (string) ($input['vnp_SecureHash'] ?? '');
        $secret = (string) config('services.vnpay.hash_secret');
        if ($receivedHash === '' || $secret === '') {
            return false;
        }

        $calculatedHash = hash_hmac('sha512', $this->buildQuery($params), $secret);

        return hash_equals($calculatedHash, $receivedHash);
    }
}
