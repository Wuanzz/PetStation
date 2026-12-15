<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService)
    {
    }

    public function index(): View
    {
        return view('client.cart.index', $this->cartService->details());
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'product_variant_id.required' => 'Vui lòng chọn biến thể sản phẩm.',
            'product_variant_id.exists' => 'Biến thể sản phẩm không tồn tại.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng phải ít nhất là 1.',
            'quantity.max' => 'Số lượng không hợp lệ.',
        ]);

        $variant = ProductVariant::with('product.category')->findOrFail($data['product_variant_id']);
        abort_unless(
            $variant->is_active && $variant->product?->is_active && $variant->product?->category?->is_active,
            404
        );

        $cart = session('cart', []);
        $currentQuantity = max(0, (int) (is_array($cart[$variant->id] ?? null) ? ($cart[$variant->id]['quantity'] ?? 0) : 0));
        $newQuantity = $currentQuantity + (int) $data['quantity'];

        if ($newQuantity > $variant->stock_quantity) {
            return back()->withErrors([
                'quantity' => "Kho chỉ còn {$variant->stock_quantity} sản phẩm; giỏ hàng của bạn đang có {$currentQuantity} sản phẩm.",
            ])->withInput();
        }

        $cart[$variant->id] = ['quantity' => $newQuantity];
        session(['cart' => $cart]);

        return back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng phải ít nhất là 1.',
            'quantity.max' => 'Số lượng không hợp lệ.',
        ]);

        $cart = session('cart', []);
        $variantId = (int) $data['product_variant_id'];

        if (! isset($cart[$variantId])) {
            return back()->withErrors(['cart' => 'Sản phẩm không còn trong giỏ hàng.']);
        }

        $variant = ProductVariant::with('product.category')->find($variantId);
        if (! $variant || ! $variant->is_active || ! $variant->product?->is_active || ! $variant->product?->category?->is_active) {
            unset($cart[$variantId]);
            session(['cart' => $cart]);

            return back()->withErrors(['cart' => 'Biến thể sản phẩm không còn tồn tại và đã được xóa khỏi giỏ.']);
        }

        if ($variant->stock_quantity < 1) {
            unset($cart[$variantId]);
            session(['cart' => $cart]);

            return back()->withErrors([
                'cart' => 'Sản phẩm đã hết hàng và được xóa khỏi giỏ.',
            ]);
        }

        if ((int) $data['quantity'] > $variant->stock_quantity) {
            return back()->withErrors([
                'quantity' => "Kho chỉ còn {$variant->stock_quantity} sản phẩm.",
            ]);
        }

        $cart[$variantId]['quantity'] = (int) $data['quantity'];
        session(['cart' => $cart]);
        $this->cartService->details();

        return back()->with('success', 'Đã cập nhật số lượng sản phẩm.');
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer'],
        ]);

        $cart = session('cart', []);
        unset($cart[(int) $data['product_variant_id']]);
        session(['cart' => $cart]);
        $this->cartService->details();

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    public function applyVoucher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.max' => 'Mã giảm giá không hợp lệ.',
        ]);

        $voucher = Voucher::where('code', Str::upper(trim($data['code'])))->first();
        if (! $voucher) {
            return back()->withErrors(['code' => 'Mã giảm giá không tồn tại.']);
        }

        $details = $this->cartService->details();
        if ($details['items']->isEmpty()) {
            return back()->withErrors(['code' => 'Giỏ hàng đang trống, không thể áp dụng mã giảm giá.']);
        }

        $subtotal = $details['subtotal'];
        if ($error = $this->cartService->voucherError($voucher, $subtotal)) {
            return back()->withErrors(['code' => $error]);
        }

        session(['applied_voucher' => ['id' => $voucher->id, 'code' => $voucher->code]]);

        return back()->with('success', 'Đã áp dụng mã giảm giá '.$voucher->code.'.');
    }

    public function removeVoucher(): RedirectResponse
    {
        session()->forget('applied_voucher');

        return back()->with('success', 'Đã gỡ mã giảm giá.');
    }
}
