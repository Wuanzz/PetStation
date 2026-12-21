<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Order;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VietQrWebhookService
{
    public function isAuthorized(Request $request): bool
    {
        $secret = (string) config('services.vietqr.webhook_secret');
        if ($secret === '') {
            return false;
        }

        $provider = Str::lower((string) config('services.vietqr.webhook_provider', 'sepay'));
        $tokens = [];

        $authHeader = trim((string) $request->header('Authorization', ''));
        if ($authHeader !== '' && preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', $authHeader, $matches)) {
            $bearerOrApikey = trim($matches[1]);
            if (in_array($provider, ['sepay', 'auto'], true) || $provider === '') {
                $tokens[] = $bearerOrApikey;
            }
        }

        $secureToken = trim((string) $request->header('secure-token', ''));
        if ($secureToken !== '' && (in_array($provider, ['casso', 'auto'], true) || $provider === '')) {
            $tokens[] = $secureToken;
        }

        $genericSecret = trim((string) $request->header('X-Webhook-Secret', ''));
        if ($genericSecret !== '') {
            $tokens[] = $genericSecret;
        }

        foreach ($tokens as $token) {
            if (hash_equals($secret, $token)) {
                return true;
            }
        }

        return false;
    }

    public function handle(array $payload): array
    {
        $provider = Str::lower((string) config('services.vietqr.webhook_provider', 'sepay'));
        $transactions = $this->extractTransactions($payload, $provider);

        if ($transactions === []) {
            return [
                'success' => true,
                'message' => 'No incoming transactions to process',
                'processed' => 0,
                'results' => [],
            ];
        }

        $results = [];
        $processed = 0;

        foreach ($transactions as $tx) {
            $result = $this->processTransaction($tx, $provider);
            $results[] = $result;
            if ($result['status'] === 'processed') {
                $processed++;
            }
        }

        if (count($results) === 1) {
            $single = $results[0];

            return [
                'success' => $single['status'] !== 'underpayment',
                'message' => $single['message'],
                'processed' => $processed,
                'results' => $results,
            ];
        }

        $allAlreadyProcessed = collect($results)->every(fn (array $item) => $item['status'] === 'already_processed');

        return [
            'success' => true,
            'message' => $allAlreadyProcessed ? 'Already processed' : 'Webhook processed',
            'processed' => $processed,
            'results' => $results,
        ];
    }

    /**
     * @return array<int, array{amount: int, content: string, transaction_ref: ?string, source: string}>
     */
    private function extractTransactions(array $payload, string $provider): array
    {
        if (isset($payload['data']) && is_array($payload['data'])) {
            $rawItems = array_is_list($payload['data']) ? $payload['data'] : [$payload['data']];
            $defaultSource = 'casso';
        } elseif (array_is_list($payload)) {
            $rawItems = $payload;
            $defaultSource = $provider === 'casso' ? 'casso' : 'sepay';
        } else {
            $rawItems = [$payload];
            $defaultSource = isset($payload['tid']) ? 'casso' : ($provider === 'casso' ? 'casso' : 'sepay');
        }

        $transactions = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $isSepayShape = isset($item['transferType']) || isset($item['transferAmount']);
            if ($isSepayShape && isset($item['transferType']) && Str::lower((string) $item['transferType']) !== 'in') {
                continue;
            }

            $rawAmount = $item['transferAmount'] ?? $item['amount'] ?? null;
            if (! is_numeric($rawAmount)) {
                continue;
            }

            $amount = (int) floor((float) $rawAmount);
            if ($amount <= 0) {
                continue;
            }

            $contentParts = array_filter([
                isset($item['code']) && is_scalar($item['code']) ? (string) $item['code'] : null,
                isset($item['content']) && is_scalar($item['content']) ? (string) $item['content'] : null,
                isset($item['description']) && is_scalar($item['description']) ? (string) $item['description'] : null,
            ], fn ($part) => $part !== null && trim($part) !== '');

            $content = trim(implode(' ', $contentParts));
            $source = $isSepayShape ? 'sepay' : (isset($item['tid']) ? 'casso' : $defaultSource);
            $transactionRef = $this->resolveTransactionRef($item, $source);

            $transactions[] = [
                'amount' => $amount,
                'content' => $content,
                'transaction_ref' => $transactionRef,
                'source' => $source,
            ];
        }

        return $transactions;
    }

    private function resolveTransactionRef(array $item, string $source): ?string
    {
        foreach (['referenceCode', 'tid'] as $key) {
            if (isset($item[$key]) && is_scalar($item[$key])) {
                $value = trim((string) $item[$key]);
                if ($value !== '') {
                    return Str::limit($value, 100, '');
                }
            }
        }

        if (isset($item['id']) && is_scalar($item['id'])) {
            $id = trim((string) $item['id']);
            if ($id !== '') {
                $prefix = Str::upper($source ?: 'VIETQR');

                return Str::limit("{$prefix}-{$id}", 100, '');
            }
        }

        return null;
    }

    /**
     * @param array{amount: int, content: string, transaction_ref: ?string, source: string} $tx
     * @return array{status: string, message: string}
     */
    private function processTransaction(array $tx, string $configuredProvider): array
    {
        [$orderCandidates, $bookingCandidates] = $this->extractReferenceCandidates($tx['content']);

        if ($orderCandidates === [] && $bookingCandidates === []) {
            Log::info('VietQR webhook ignored: no matching order or booking code in transfer content', [
                'provider' => $tx['source'] ?: $configuredProvider,
                'transaction_ref' => $tx['transaction_ref'],
                'amount' => $tx['amount'],
            ]);

            return ['status' => 'ignored', 'message' => 'No matching reference code found'];
        }

        return DB::transaction(function () use ($tx, $orderCandidates, $bookingCandidates): array {
            $txRef = $tx['transaction_ref'];

            if ($txRef !== null && (
                Order::query()->where('payment_transaction_ref', $txRef)->lockForUpdate()->exists()
                || Appointment::query()->where('payment_transaction_ref', $txRef)->lockForUpdate()->exists()
            )) {
                return ['status' => 'already_processed', 'message' => 'Already processed'];
            }

            if ($orderCandidates !== []) {
                $order = Order::query()
                    ->whereIn('order_code', $orderCandidates)
                    ->lockForUpdate()
                    ->first();

                if ($order) {
                    return $this->reconcileOrder($order, $tx);
                }
            }

            if ($bookingCandidates !== []) {
                $appointment = Appointment::query()
                    ->whereIn('booking_code', $bookingCandidates)
                    ->lockForUpdate()
                    ->first();

                if ($appointment) {
                    return $this->reconcileAppointment($appointment, $tx);
                }
            }

            Log::info('VietQR webhook ignored: reference code not found in database', [
                'provider' => $tx['source'],
                'transaction_ref' => $txRef,
                'amount' => $tx['amount'],
            ]);

            return ['status' => 'ignored', 'message' => 'Reference code not found'];
        }, 3);
    }

    /**
     * @param array{amount: int, content: string, transaction_ref: ?string, source: string} $tx
     * @return array{status: string, message: string}
     */
    private function reconcileOrder(Order $order, array $tx): array
    {
        if ($order->payment_method !== 'vietqr') {
            Log::warning('VietQR webhook ignored: order payment method is not vietqr', [
                'order_code' => $order->order_code,
                'payment_method' => $order->payment_method,
            ]);

            return ['status' => 'ignored', 'message' => 'Order payment method is not VietQR'];
        }

        if ($order->payment_status !== 'unpaid') {
            return ['status' => 'already_processed', 'message' => 'Already processed'];
        }

        if ($order->order_status === 'cancelled') {
            Log::warning('VietQR webhook ignored: order is already cancelled', [
                'order_code' => $order->order_code,
                'transaction_ref' => $tx['transaction_ref'],
                'amount' => $tx['amount'],
            ]);

            return ['status' => 'ignored', 'message' => 'Order already cancelled'];
        }

        $expected = (int) $order->total_amount;
        if ($tx['amount'] < $expected) {
            Log::warning('VietQR webhook underpayment for order', [
                'order_code' => $order->order_code,
                'expected_amount' => $expected,
                'received_amount' => $tx['amount'],
                'transaction_ref' => $tx['transaction_ref'],
                'provider' => $tx['source'],
            ]);

            return ['status' => 'underpayment', 'message' => 'Insufficient transfer amount'];
        }

        $oldPaymentStatus = $order->payment_status;
        $oldOrderStatus = $order->order_status;

        $order->payment_status = 'paid';
        if ($tx['transaction_ref'] !== null) {
            $order->payment_transaction_ref = $tx['transaction_ref'];
        }
        if ($order->order_status === 'pending') {
            $order->order_status = 'confirmed';
        }
        $order->save();

        $actorName = $tx['source'] === 'casso'
            ? 'Hệ thống (Casso Webhook)'
            : 'Hệ thống (SePay Webhook)';

        ActivityLogger::system(
            action: 'payment.vietqr_webhook_reconciled',
            description: sprintf(
                'Tự động đối soát VietQR đơn hàng %s (%s₫)',
                $order->order_code,
                number_format($tx['amount'], 0, ',', '.')
            ),
            subject: $order,
            properties: [
                'provider' => $tx['source'],
                'order_code' => $order->order_code,
                'amount' => $tx['amount'],
                'transaction_ref' => $tx['transaction_ref'],
                'old' => [
                    'payment_status' => $oldPaymentStatus,
                    'order_status' => $oldOrderStatus,
                ],
                'new' => [
                    'payment_status' => $order->payment_status,
                    'order_status' => $order->order_status,
                ],
            ],
            actorName: $actorName,
        );

        Log::info('VietQR webhook confirmed order payment', [
            'order_code' => $order->order_code,
            'amount' => $tx['amount'],
            'transaction_ref' => $tx['transaction_ref'],
            'provider' => $tx['source'],
        ]);

        return ['status' => 'processed', 'message' => 'Order payment confirmed'];
    }

    /**
     * @param array{amount: int, content: string, transaction_ref: ?string, source: string} $tx
     * @return array{status: string, message: string}
     */
    private function reconcileAppointment(Appointment $appointment, array $tx): array
    {
        if ($appointment->payment_method !== 'vietqr') {
            Log::warning('VietQR webhook ignored: appointment payment method is not vietqr', [
                'booking_code' => $appointment->booking_code,
                'payment_method' => $appointment->payment_method,
            ]);

            return ['status' => 'ignored', 'message' => 'Appointment payment method is not VietQR'];
        }

        if ($appointment->payment_status !== 'unpaid') {
            return ['status' => 'already_processed', 'message' => 'Already processed'];
        }

        if ($appointment->status === 'cancelled') {
            Log::warning('VietQR webhook ignored: appointment is already cancelled', [
                'booking_code' => $appointment->booking_code,
                'transaction_ref' => $tx['transaction_ref'],
                'amount' => $tx['amount'],
            ]);

            return ['status' => 'ignored', 'message' => 'Appointment already cancelled'];
        }

        $expected = (int) $appointment->deposit_amount;
        if ($tx['amount'] < $expected) {
            Log::warning('VietQR webhook underpayment for appointment deposit', [
                'booking_code' => $appointment->booking_code,
                'expected_amount' => $expected,
                'received_amount' => $tx['amount'],
                'transaction_ref' => $tx['transaction_ref'],
                'provider' => $tx['source'],
            ]);

            return ['status' => 'underpayment', 'message' => 'Insufficient transfer amount'];
        }

        $oldPaymentStatus = $appointment->payment_status;

        $appointment->payment_status = 'deposited';
        if ($tx['transaction_ref'] !== null) {
            $appointment->payment_transaction_ref = $tx['transaction_ref'];
        }
        $appointment->save();

        $appointment->paymentEvents()->create([
            'actor_id' => null,
            'event_type' => 'deposit_reconciled_webhook',
            'from_status' => 'unpaid',
            'to_status' => 'deposited',
            'note' => sprintf(
                'Hệ thống tự động đối soát cọc VietQR qua webhook (%s, mã GD: %s, số tiền: %s₫).',
                Str::upper($tx['source']),
                $tx['transaction_ref'] ?? 'N/A',
                number_format($tx['amount'], 0, ',', '.')
            ),
        ]);

        $actorName = $tx['source'] === 'casso'
            ? 'Hệ thống (Casso Webhook)'
            : 'Hệ thống (SePay Webhook)';

        ActivityLogger::system(
            action: 'payment.vietqr_webhook_reconciled',
            description: sprintf(
                'Tự động đối soát cọc VietQR lịch hẹn %s (%s₫)',
                $appointment->booking_code,
                number_format($tx['amount'], 0, ',', '.')
            ),
            subject: $appointment,
            properties: [
                'provider' => $tx['source'],
                'booking_code' => $appointment->booking_code,
                'amount' => $tx['amount'],
                'transaction_ref' => $tx['transaction_ref'],
                'old' => ['payment_status' => $oldPaymentStatus],
                'new' => ['payment_status' => $appointment->payment_status],
            ],
            actorName: $actorName,
        );

        Log::info('VietQR webhook confirmed appointment deposit', [
            'booking_code' => $appointment->booking_code,
            'amount' => $tx['amount'],
            'transaction_ref' => $tx['transaction_ref'],
            'provider' => $tx['source'],
        ]);

        return ['status' => 'processed', 'message' => 'Appointment deposit confirmed'];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function extractReferenceCandidates(string $content): array
    {
        $orders = [];
        $bookings = [];

        if (preg_match_all('/\b(PS-\d{8}-\d{4})\b/i', $content, $matches)) {
            foreach ($matches[1] as $code) {
                $orders[] = Str::upper($code);
            }
        }
        if (preg_match_all('/\b(PS-[A-Z0-9]+(?:-[A-Z0-9]+)*)\b/i', $content, $matches)) {
            foreach ($matches[1] as $code) {
                $orders[] = Str::upper($code);
            }
        }
        if (preg_match_all('/\bPS(\d{8})(\d{4})\b/i', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $orders[] = 'PS-'.$match[1].'-'.$match[2];
            }
        }

        if (preg_match_all('/\b(SPA-\d{8}-\d{4})\b/i', $content, $matches)) {
            foreach ($matches[1] as $code) {
                $bookings[] = Str::upper($code);
            }
        }
        if (preg_match_all('/\b(SPA-[A-Z0-9]+(?:-[A-Z0-9]+)*)\b/i', $content, $matches)) {
            foreach ($matches[1] as $code) {
                $bookings[] = Str::upper($code);
            }
        }
        if (preg_match_all('/\bSPA(\d{8})(\d{4})\b/i', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $bookings[] = 'SPA-'.$match[1].'-'.$match[2];
            }
        }

        return [
            array_values(array_unique($orders)),
            array_values(array_unique($bookings)),
        ];
    }
}
