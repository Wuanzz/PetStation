<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Services\OrderLifecycleService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderManagementController extends Controller
{
    public function __construct(private readonly OrderLifecycleService $lifecycle)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('manage-orders');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'order_status' => ['nullable', Rule::in(['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'paid', 'refunded'])],
        ], [
            'q.max' => 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.',
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ.',
        ]);

        $orders = Order::query()
            ->with(['user', 'items'])
            ->when($filters['q'] ?? null, function ($query, $keyword) {
                $keyword = trim($keyword);
                $query->where(function ($nested) use ($keyword) {
                    $nested->whereLike('order_code', "%{$keyword}%")
                        ->orWhereLike('receiver_name', "%{$keyword}%")
                        ->orWhereLike('receiver_phone', "%{$keyword}%")
                        ->orWhereHas('user', fn ($user) => $user->whereLike('name', "%{$keyword}%")
                            ->orWhereLike('phone', "%{$keyword}%"));
                });
            })
            ->when($filters['order_status'] ?? null, fn ($query, $status) => $query->where('order_status', $status))
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('manage-orders');

        $order->load(['user', 'voucher', 'items.variant.product']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('manage-orders');

        $data = $request->validate([
            'order_status' => ['required', Rule::in(['confirmed', 'shipping', 'completed', 'cancelled'])],
        ], [
            'order_status.required' => 'Vui lòng chọn trạng thái tiếp theo.',
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ.',
        ]);

        $oldOrderStatus = $order->order_status;
        $oldPaymentStatus = $order->payment_status;

        $updatedOrder = $this->lifecycle->transition($order, $data['order_status']);

        $statusLabels = [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
        $fromLabel = $statusLabels[$oldOrderStatus] ?? $oldOrderStatus;
        $toLabel = $statusLabels[$updatedOrder->order_status] ?? $updatedOrder->order_status;

        ActivityLogger::log(
            action: 'order.status_updated',
            description: "Cập nhật trạng thái đơn hàng {$updatedOrder->order_code}: {$fromLabel} -> {$toLabel}",
            subject: $updatedOrder,
            properties: [
                'order_code' => $updatedOrder->order_code,
                'old' => [
                    'order_status' => $oldOrderStatus,
                    'payment_status' => $oldPaymentStatus,
                ],
                'new' => [
                    'order_status' => $updatedOrder->order_status,
                    'payment_status' => $updatedOrder->payment_status,
                ],
            ],
            actor: $request->user(),
        );

        if ($oldOrderStatus !== 'completed' && $updatedOrder->order_status === 'completed') {
            $pointTransaction = PointTransaction::query()
                ->where('reference_type', PointTransaction::REF_ORDER)
                ->where('reference_id', $updatedOrder->id)
                ->where('type', PointTransaction::TYPE_EARN)
                ->first();

            if ($pointTransaction) {
                ActivityLogger::log(
                    action: 'loyalty.points_earned',
                    description: "Cộng {$pointTransaction->points} điểm thành viên từ đơn hàng {$updatedOrder->order_code}",
                    subject: $updatedOrder,
                    properties: [
                        'order_code' => $updatedOrder->order_code,
                        'user_id' => $pointTransaction->user_id,
                        'points' => $pointTransaction->points,
                        'balance_after' => $pointTransaction->balance_after,
                    ],
                    actor: $request->user(),
                );
            }
        }

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    public function reconcileVietQr(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('manage-orders');

        $oldPaymentStatus = $order->payment_status;
        $oldOrderStatus = $order->order_status;

        $updatedOrder = $this->lifecycle->reconcileVietQr($order);

        ActivityLogger::log(
            action: 'payment.vietqr_reconciled',
            description: "Đối soát thủ công VietQR đơn hàng {$updatedOrder->order_code}",
            subject: $updatedOrder,
            properties: [
                'order_code' => $updatedOrder->order_code,
                'amount' => (int) $updatedOrder->total_amount,
                'old' => [
                    'payment_status' => $oldPaymentStatus,
                    'order_status' => $oldOrderStatus,
                ],
                'new' => [
                    'payment_status' => $updatedOrder->payment_status,
                    'order_status' => $updatedOrder->order_status,
                ],
            ],
            actor: $request->user(),
        );

        return back()->with('success', 'Đã xác nhận nhận tiền VietQR và đối soát đơn hàng.');
    }
}
