<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\OrderLifecycleService;
use App\Services\VietQrService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderLifecycleService $lifecycle,
        private readonly VietQrService $vietQr
    )
    {
    }

    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])],
        ], ['status.in' => 'Trạng thái lọc không hợp lệ.']);

        $baseQuery = Order::query()->where('user_id', Auth::id());
        $statusCounts = (clone $baseQuery)
            ->selectRaw('order_status, COUNT(*) as aggregate')
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        $orders = $baseQuery
            ->with(['items.variant.product'])
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('order_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('client.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(string $orderCode): View
    {
        $order = $this->ownedOrder($orderCode, ['items.variant.product', 'voucher']);
        $reviewedProductIds = Review::query()
            ->where('user_id', Auth::id())
            ->whereIn('product_id', $order->items->pluck('variant.product_id')->filter()->unique())
            ->pluck('product_id');
        $qrUrl = $order->payment_method === 'vietqr' && $order->payment_status === 'unpaid'
            ? $this->vietQr->imageUrl((float) $order->total_amount, $order->order_code)
            : null;

        return view('client.orders.show', compact('order', 'reviewedProductIds', 'qrUrl'));
    }

    public function cancel(string $orderCode): RedirectResponse
    {
        $order = $this->ownedOrder($orderCode);

        if (! $this->lifecycle->cancelIfPending($order)) {
            return back()->with('error', 'Bạn chỉ có thể tự hủy đơn hàng đang chờ xác nhận.');
        }

        return redirect()->route('my-orders.show', $orderCode)->with('success', 'Đã hủy đơn hàng và hoàn lại tồn kho.');
    }

    public function paymentStatus(Order $order): JsonResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        return response()
            ->json([
                'order_code' => $order->order_code,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'is_paid' => $order->payment_status === 'paid',
                'payment_claimed_at' => $order->payment_claimed_at?->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function review(Request $request, string $orderCode): RedirectResponse
    {
        if ($request->has('comment') && is_string($request->input('comment'))) {
            $cleaned = preg_replace('/[ \t\x{00A0}]+/u', ' ', $request->input('comment'));
            $cleaned = preg_replace('/\R{3,}/u', "\n\n", (string) $cleaned);
            $cleaned = trim((string) $cleaned);
            $request->merge(['comment' => $cleaned === '' ? null : $cleaned]);
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'min:10', 'max:2000'],
        ], [
            'product_id.required' => 'Không xác định được sản phẩm cần đánh giá.',
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.integer' => 'Điểm đánh giá phải là số nguyên từ 1 đến 5 sao.',
            'rating.between' => 'Điểm đánh giá phải từ 1 đến 5 sao.',
            'comment.min' => 'Nhận xét cần có ít nhất 10 ký tự.',
            'comment.max' => 'Nhận xét không được vượt quá 2.000 ký tự.',
        ]);

        try {
            DB::transaction(function () use ($orderCode, $data) {
                DB::table('users')->where('id', Auth::id())->lockForUpdate()->first();

                $order = Order::query()
                    ->where('user_id', Auth::id())
                    ->where('order_code', $orderCode)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->order_status !== 'completed') {
                    throw ValidationException::withMessages(['review' => 'Chỉ có thể đánh giá sản phẩm trong đơn đã hoàn thành.']);
                }

                $purchased = $order->items()
                    ->whereHas('variant', fn ($query) => $query->where('product_id', $data['product_id']))
                    ->exists();
                if (! $purchased) {
                    throw ValidationException::withMessages(['review' => 'Sản phẩm này không thuộc đơn hàng của bạn.']);
                }

                if (Review::where('user_id', Auth::id())->where('product_id', $data['product_id'])->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['review' => 'Bạn đã đánh giá sản phẩm này trước đó.']);
                }

                Review::create([
                    'user_id' => Auth::id(),
                    'product_id' => $data['product_id'],
                    'rating' => (int) $data['rating'],
                    'comment' => $data['comment'] ?? null,
                    'is_approved' => true,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['review' => 'Bạn đã đánh giá sản phẩm này trước đó.']);
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages(['review' => 'Bạn đã đánh giá sản phẩm này trước đó.']);
            }
            throw $exception;
        }

        return back()->with('success', 'Cảm ơn bạn đã đánh giá sản phẩm.');
    }

    private function ownedOrder(string $orderCode, array $with = []): Order
    {
        return Order::query()
            ->with($with)
            ->where('user_id', Auth::id())
            ->where('order_code', $orderCode)
            ->firstOrFail();
    }
}
