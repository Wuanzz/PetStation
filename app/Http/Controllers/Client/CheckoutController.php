<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\VnpayPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly VnpayPaymentService $vnpay
    ) {}

    public function index(): View|RedirectResponse
    {
        $cartData = $this->cartService->details();
        session(['cart' => $cartData['cart']]);
        if ($cartData['voucherError']) {
            session()->forget('applied_voucher');
        }
        if ($cartData['items']->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng đang trống.']);
        }

        session(['checkout_quote' => $this->cartService->quote($cartData)]);

        return view('client.checkout.index', $cartData);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'receiver_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:20', 'regex:/^(?=(?:\D*\d){8,15}\D*$)[0-9+ .()-]+$/'],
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

        // Preserve the submitted cart and voucher until all transaction checks pass.
        $cart = session('cart', []);
        $quote = session('checkout_quote');
        if (empty($cart)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng đang trống.']);
        }

        try {
            $order = DB::transaction(function () use ($cart, $data, $quote) {
                User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
                $variantIds = collect(array_keys($cart))->map(fn ($id) => (int) $id)->sort()->values();
                $variants = ProductVariant::query()
                    ->with('product.category')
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

                    if ($quantity < 1 || $quantity > 999
                        || ! $variant->is_active
                        || ! $variant->product?->is_active
                        || ! $variant->product?->category?->is_active) {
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

                $shippingFee = $this->cartService->shippingFee($subtotal);
                $totalAmount = max(0, $subtotal - $discount) + $shippingFee;
                $currentQuote = [
                    'cart' => $cart,
                    'prices' => $variants->mapWithKeys(fn ($v) => [$v->id => (int) ($v->sale_price ?? $v->price)])->all(),
                    'voucher_id' => $voucher?->id, 'discount' => $discount,
                    'shipping_fee' => $shippingFee, 'total' => $totalAmount,
                ];
                if ($quote !== null && $quote != $currentQuote) {
                    throw ValidationException::withMessages(['cart' => 'Số lượng, giá hoặc phí giao hàng đã thay đổi. Vui lòng kiểm tra và xác nhận lại.']);
                }
                if ($totalAmount > 0 && $data['payment_method'] === 'vnpay'
                    && (blank(config('services.vnpay.tmn_code')) || blank(config('services.vnpay.hash_secret')))) {
                    throw ValidationException::withMessages(['payment_method' => 'VNPay chưa được cấu hình.']);
                }
                $isZeroTotal = $totalAmount === 0;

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
                    'shipping_fee' => $shippingFee,
                    'total_amount' => $totalAmount,
                    'payment_method' => $data['payment_method'],
                    'payment_status' => $isZeroTotal ? 'paid' : 'unpaid',
                    'payment_expires_at' => $data['payment_method'] === 'vnpay' && ! $isZeroTotal
                        ? now()->addMinutes((int) config('services.vnpay.timeout_minutes', 15))
                        : null,
                    'order_status' => $isZeroTotal ? 'confirmed' : 'pending',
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

        } catch (ValidationException $exception) {
            return redirect()->route('checkout.index')->withInput()->withErrors($exception->errors());
        }
        session()->forget(['cart', 'applied_voucher', 'checkout_quote']);

        if ($order->payment_method === 'vnpay' && $order->total_amount > 0) {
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
        if ($order->can_confirm_vietqr) {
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
        $order = DB::transaction(function () use ($orderCode) {
            $order = Order::where('user_id', Auth::id())->where('order_code', $orderCode)->lockForUpdate()->firstOrFail();
            if (! $order->can_confirm_vietqr) {
                throw ValidationException::withMessages(['payment_status' => 'Đơn không còn chờ chuyển khoản.']);
            }
            if (! $order->payment_claimed_at) {
                $order->update(['payment_claimed_at' => now()]);
            }

            return $order;
        });

        return redirect()->route('checkout.complete', $order->order_code)->with(
            'success',
            'PetStation đã ghi nhận thông báo của bạn. Đơn hàng sẽ được xác nhận sau khi đối soát giao dịch.'
        );
    }

    public function vnpayReturn(Request $request): View
    {
        $result = $this->vnpay->handle($request->query());
        $order = $result['order'] && $result['order']->user_id === Auth::id() ? $result['order'] : null;
        $validSignature = $result['code'] !== '97';
        $successful = $order && $result['successful'];

        return view('client.checkout.vnpay-return', compact('order', 'validSignature', 'successful'));
    }

    public function vnpayIpn(Request $request): JsonResponse
    {
        $result = $this->vnpay->handle($request->query());

        return response()->json([
            'RspCode' => $result['code'],
            'Message' => $result['message'],
        ]);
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
            'vnp_ExpireDate' => ($order->payment_expires_at ?? now()->addMinutes((int) config('services.vnpay.timeout_minutes', 15)))->format('YmdHis'),
        ];
        ksort($params);
        $query = $this->vnpay->buildQuery($params);
        $secureHash = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return rtrim((string) config('services.vnpay.url'), '?').'?'.$query.'&vnp_SecureHash='.$secureHash;
    }
}
