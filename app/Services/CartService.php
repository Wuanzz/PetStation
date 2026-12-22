<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CartService
{
    public function details(bool $clearInvalidVoucher = true): array
    {
        $originalCart = session('cart', []);
        $cart = collect(is_array($originalCart) ? $originalCart : [])
            ->mapWithKeys(fn ($item, $variantId) => [
                (int) $variantId => is_array($item) ? max(0, (int) ($item['quantity'] ?? 0)) : 0,
            ])
            ->filter();

        $variants = ProductVariant::query()
            ->with('product.category')
            ->whereIn('id', $cart->keys())
            ->get()
            ->keyBy('id');

        $items = $cart->map(function (int $quantity, int $variantId) use ($variants) {
            $variant = $variants->get($variantId);

            if (! $variant
                || ! $variant->is_active
                || ! $variant->product?->is_active
                || ! $variant->product?->category?->is_active
                || $variant->stock_quantity < 1) {
                return null;
            }

            $quantity = min($quantity, $variant->stock_quantity);

            $unitPrice = (int) ($variant->sale_price ?? $variant->price);

            return (object) [
                'variant' => $variant,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
            ];
        })->filter()->values();

        $validCart = $items->mapWithKeys(fn ($item) => [
            $item->variant->id => ['quantity' => $item->quantity],
        ])->all();
        $wasSanitized = $this->normalizedCart(is_array($originalCart) ? $originalCart : []) !== $validCart;

        if ($wasSanitized) {
            session(['cart' => $validCart]);
            if (! session()->has('warning')) {
                session()->flash('warning', 'Giỏ hàng đã được cập nhật vì một số sản phẩm không còn bán, hết hàng hoặc có số lượng không hợp lệ.');
            }
        }

        $subtotal = (int) $items->sum('line_total');
        $voucher = $this->appliedVoucher();
        $voucherError = $voucher ? $this->voucherError($voucher, $subtotal) : null;

        if ($voucherError) {
            if ($clearInvalidVoucher) {
                session()->forget('applied_voucher');
            }
            $voucher = null;
        }

        $discount = $voucher ? $this->discount($voucher, $subtotal) : 0;

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'voucher' => $voucher,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
            'voucherError' => $voucherError,
            'cart' => $validCart,
            'count' => (int) $items->sum('quantity'),
            'wasSanitized' => $wasSanitized,
        ];
    }

    private function normalizedCart(array $cart): array
    {
        return collect($cart)
            ->mapWithKeys(fn ($item, $variantId) => [
                (int) $variantId => ['quantity' => is_array($item) ? max(0, (int) ($item['quantity'] ?? 0)) : 0],
            ])
            ->filter(fn ($item) => $item['quantity'] > 0)
            ->all();
    }

    public function appliedVoucher(): ?Voucher
    {
        $applied = session('applied_voucher');
        $voucherId = is_array($applied) ? ($applied['id'] ?? null) : $applied;

        return $voucherId ? Voucher::find($voucherId) : null;
    }

    public function voucherError(Voucher $voucher, int $subtotal, ?int $userId = null): ?string
    {
        $resolvedUserId = $userId ?? Auth::id();

        if (! $voucher->isAvailableTo($resolvedUserId !== null ? (int) $resolvedUserId : null)) {
            return 'Mã giảm giá này chỉ áp dụng cho chủ sở hữu đã đổi điểm.';
        }

        if ($voucher->starts_at && $voucher->starts_at->isFuture()) {
            return 'Mã giảm giá chưa đến thời gian áp dụng.';
        }

        if (! $voucher->expires_at || ! $voucher->expires_at->isFuture()) {
            return 'Mã giảm giá đã hết hạn.';
        }

        if ($voucher->used_count >= $voucher->usage_limit) {
            return 'Mã giảm giá đã hết lượt sử dụng.';
        }

        if ($subtotal < (int) $voucher->min_order_amount) {
            return 'Đơn hàng chưa đạt giá trị tối thiểu '.number_format((float) $voucher->min_order_amount, 0, ',', '.').'₫.';
        }

        return null;
    }

    public function discount(Voucher $voucher, int $subtotal): int
    {
        $discount = $voucher->discount_type === 'percent'
            ? (int) floor($subtotal * (float) $voucher->discount_value / 100)
            : (int) $voucher->discount_value;

        if ($voucher->max_discount !== null) {
            $discount = min($discount, (int) $voucher->max_discount);
        }

        return min(max(0, $discount), $subtotal);
    }

    public function subtotalFromLockedVariants(Collection $variants, array $cart): int
    {
        return collect($cart)->map(function ($item, $variantId) use ($variants) {
            $id = (int) ($item['variant_id'] ?? $variantId);
            $variant = $variants->get($id);
            $quantity = (int) ($item['quantity'] ?? 0);

            return $variant ? (int) ($variant->sale_price ?? $variant->price) * $quantity : 0;
        })->sum();
    }
}
