<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cartService)
    {
    }

    public function index(): View|RedirectResponse
    {
        $cartData = $this->cartService->details();
        if ($cartData['items']->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng đang trống.']);
        }

        return view('client.checkout.index', $cartData);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'receiver_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+ .()-]{8,20}$/'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod,vietqr,vnpay'],
        ], [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'receiver_name.max' => 'Tên người nhận không được vượt quá 255 ký tự.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'receiver_phone.regex' => 'Số điện thoại không đúng định dạng.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'shipping_address.max' => 'Địa chỉ giao hàng không được vượt quá 1.000 ký tự.',
            'note.max' => 'Ghi chú không được vượt quá 1.000 ký tự.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        if ($data['payment_method'] === 'vnpay'
            && (blank(config('services.vnpay.tmn_code')) || blank(config('services.vnpay.hash_secret')))) {
            return back()->withInput()->withErrors([
                'payment_method' => 'VNPay chưa được cấu hình. Vui lòng chọn phương thức thanh toán khác.',
            ]);
        }

        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng đang trống.']);
        }

        $order = DB::transaction(function () use ($cart, $data) {
            $variantIds = collect(array_keys($cart))->map(fn ($id) => (int) $id)->sort()->values();
            $variants = ProductVariant::query()
                ->with('product')
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($variants->count() !== $variantIds->count()) {
                throw ValidationException::withMessages(['cart' => 'Một sản phẩm trong giỏ không còn tồn tại.']);
            }

            foreach ($cart as $variantId => $item) {
                $variant = $variants->get((int) $variantId);
                $quantity = (int) ($item['quantity'] ?? 0);

                if ($quantity < 1 || ! $variant->product?->is_active) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ hàng chứa sản phẩm không hợp lệ.']);
                }

                if ($quantity > $variant->stock_quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Sản phẩm {$variant->product->name} - {$variant->variant_name} chỉ còn {$variant->stock_quantity} sản phẩm.",
                    ]);
                }
            }

            $subtotal = $this->cartService->subtotalFromLockedVariants($variants, $cart);
            $voucher = $this->lockedVoucher();
            $discount = 0;

            if ($voucher) {
                if ($error = $this->cartService->voucherError($voucher, $subtotal)) {
                    throw ValidationException::withMessages(['voucher' => $error]);
                }
                $discount = $this->cartService->discount($voucher, $subtotal);
            }

            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => Auth::id(),
                'voucher_id' => $voucher?->id,
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'],
                'shipping_address' => $data['shipping_address'],
                'note' => $data['note'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => max(0, $subtotal - $discount),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
            ]);

            foreach ($cart as $variantId => $item) {
                $variant = $variants->get((int) $variantId);
                $quantity = (int) $item['quantity'];
                $unitPrice = (int) ($variant->sale_price ?? $variant->price);

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ]);
                $variant->decrement('stock_quantity', $quantity);
            }

            $voucher?->increment('used_count');

            return $order;
        }, 3);

        session()->forget(['cart', 'applied_voucher']);

        if ($order->payment_method === 'vnpay') {
            return redirect()->away($this->vnpayPaymentUrl($order, $request));
        }

        return redirect()->route('checkout.complete', $order->order_code)
            ->with('success', 'Đơn hàng đã được tạo thành công.');
    }

    public function complete(string $orderCode): View
    {
        $order = Order::with('items.variant.product')
            ->where('user_id', Auth::id())
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $qrUrl = null;
        if ($order->payment_method === 'vietqr') {
            $qrUrl = sprintf(
                'https://img.vietqr.io/image/%s-%s-compact2.png?%s',
                rawurlencode((string) config('services.vietqr.bank_id')),
                rawurlencode((string) config('services.vietqr.account_no')),
                http_build_query([
                    'amount' => (int) $order->total_amount,
                    'addInfo' => $order->order_code,
                ], '', '&', PHP_QUERY_RFC3986)
            );
        }

        return view('client.checkout.complete', compact('order', 'qrUrl'));
    }

    public function confirmVietQr(string $orderCode): RedirectResponse
    {
        $order = Order::where('user_id', Auth::id())
            ->where('order_code', $orderCode)
            ->where('payment_method', 'vietqr')
            ->firstOrFail();

        return redirect()->route('checkout.complete', $order->order_code)->with(
            'success',
            'PetStation đã ghi nhận thông báo của bạn. Đơn hàng sẽ được xác nhận sau khi đối soát giao dịch.'
        );
    }

    public function vnpayReturn(Request $request): View
    {
        $params = $request->query();
        $receivedHash = (string) ($params['vnp_SecureHash'] ?? '');
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        $params = array_filter($params, fn ($value, $key) => str_starts_with($key, 'vnp_') && is_scalar($value), ARRAY_FILTER_USE_BOTH);
        ksort($params);

        $calculatedHash = hash_hmac('sha512', $this->buildVnpayQuery($params), (string) config('services.vnpay.hash_secret'));
        $validSignature = $receivedHash !== '' && hash_equals($calculatedHash, $receivedHash);
        $orderCode = (string) ($params['vnp_TxnRef'] ?? '');

        $order = DB::transaction(function () use ($orderCode, $validSignature, $params) {
            $order = Order::where('user_id', Auth::id())
                ->where('order_code', $orderCode)
                ->where('payment_method', 'vnpay')
                ->lockForUpdate()
                ->first();

            $validAmount = $order && (int) ($params['vnp_Amount'] ?? -1) === (int) $order->total_amount * 100;

            if ($order && $validSignature && $validAmount && ($params['vnp_ResponseCode'] ?? null) === '00') {
                $order->update([
                    'payment_status' => 'paid',
                    'order_status' => 'confirmed',
                ]);
            }

            return $order;
        });

        $successful = $order
            && $validSignature
            && (int) ($params['vnp_Amount'] ?? -1) === (int) $order->total_amount * 100
            && ($params['vnp_ResponseCode'] ?? null) === '00'
            && $order->payment_status === 'paid';

        return view('client.checkout.vnpay-return', compact('order', 'validSignature', 'successful'));
    }

    private function lockedVoucher(): ?Voucher
    {
        $applied = session('applied_voucher');
        $voucherId = is_array($applied) ? ($applied['id'] ?? null) : $applied;

        if (! $voucherId) {
            return null;
        }

        $voucher = Voucher::whereKey($voucherId)->lockForUpdate()->first();
        if (! $voucher) {
            throw ValidationException::withMessages(['voucher' => 'Mã giảm giá không còn tồn tại.']);
        }

        return $voucher;
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'PS-'.now()->format('Ymd').'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }

    private function vnpayPaymentUrl(Order $order, Request $request): string
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => (int) $order->total_amount * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $order->order_code,
            'vnp_OrderInfo' => 'Thanh toan don hang '.$order->order_code,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => config('services.vnpay.return_url'),
            'vnp_IpAddr' => $request->ip() ?: '127.0.0.1',
            'vnp_CreateDate' => now()->format('YmdHis'),
            'vnp_ExpireDate' => now()->addMinutes(15)->format('YmdHis'),
        ];
        ksort($params);
        $query = $this->buildVnpayQuery($params);
        $secureHash = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return rtrim((string) config('services.vnpay.url'), '?').'?'.$query.'&vnp_SecureHash='.$secureHash;
    }

    private function buildVnpayQuery(array $params): string
    {
        return collect($params)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value, $key) => urlencode((string) $key).'='.urlencode((string) $value))
            ->implode('&');
    }
}
