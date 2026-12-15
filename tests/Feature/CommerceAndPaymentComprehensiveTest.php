<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Order;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Models\Voucher;
use App\Services\VnpayPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Js;
use Tests\TestCase;

class CommerceAndPaymentComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // NHIỆM VỤ A - NHÓM 1: GIỎ HÀNG & TÍNH TOÁN GIÁ
    // =========================================================================

    public function test_cart_blocks_overstock_invalid_quantities_and_sanitizes_deactivated_items_with_matching_header_badge(): void
    {
        [, $productA, $variantA] = $this->createCatalog(stock: 3, price: 150000);
        [$categoryB, $productB, $variantB] = $this->createCatalog(stock: 5, price: 200000);

        // Thêm vượt tồn kho ngay lần đầu
        $this->from(route('shop.show', $productA->slug))
            ->post(route('cart.add'), ['product_variant_id' => $variantA->id, 'quantity' => 4])
            ->assertRedirect(route('shop.show', $productA->slug))
            ->assertSessionHasErrors('quantity');
        $this->assertSame([], session('cart', []));

        // Thêm hợp lệ 2 + 1 = 3, sau đó thêm tiếp 1 -> vượt tồn kho
        $this->post(route('cart.add'), ['product_variant_id' => $variantA->id, 'quantity' => 2])->assertRedirect();
        $this->post(route('cart.add'), ['product_variant_id' => $variantA->id, 'quantity' => 1])->assertRedirect();
        $this->post(route('cart.add'), ['product_variant_id' => $variantA->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');

        // Cập nhật âm / 0 / vượt kho đều bị chặn
        foreach ([-2, 0, 4] as $invalidQty) {
            $this->from(route('cart.index'))
                ->patch(route('cart.update'), ['product_variant_id' => $variantA->id, 'quantity' => $invalidQty])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasErrors('quantity');
        }

        // Thêm sản phẩm B, sau đó tắt danh mục B và xóa biến thể C -> giỏ tự làm sạch & badge khớp 100%
        $this->post(route('cart.add'), ['product_variant_id' => $variantB->id, 'quantity' => 2])->assertRedirect();
        $categoryB->update(['is_active' => false]);
        $variantA->update(['stock_quantity' => 2]);

        $response = $this->get(route('cart.index'));
        $response->assertOk()
            ->assertSee('Giỏ hàng có 2 sản phẩm', false)
            ->assertDontSee($productB->name)
            ->assertSessionHas('cart', [$variantA->id => ['quantity' => 2]])
            ->assertSessionHas('warning');

        // Nếu tồn kho tụt về 0 khi đang update -> xóa khỏi giỏ
        $variantA->update(['stock_quantity' => 0]);
        $this->from(route('cart.index'))
            ->patch(route('cart.update'), ['product_variant_id' => $variantA->id, 'quantity' => 1])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');
        $this->assertSame([], session('cart', []));
    }

    public function test_checkout_prevents_client_price_subtotal_and_discount_manipulation(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, , $variant] = $this->createCatalog(stock: 5, price: 250000, salePrice: 180000);

        $this->actingAs($customer)
            ->withSession(['cart' => [$variant->id => ['quantity' => 2]]])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyễn Văn A',
                'receiver_phone' => '0901234567',
                'shipping_address' => '123 Lê Lợi, Q.1, TP.HCM',
                'payment_method' => 'cod',
                // Giả mạo giá từ frontend
                'unit_price' => 1,
                'price' => 1,
                'subtotal' => 2,
                'discount_amount' => 359999,
                'total_amount' => 1,
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(360000, (int) $order->subtotal);
        $this->assertSame(0, (int) $order->discount_amount);
        $this->assertSame(360000, (int) $order->total_amount);
        $this->assertSame(180000, (int) $order->items()->firstOrFail()->unit_price);
    }

    // =========================================================================
    // NHIỆM VỤ A - NHÓM 2: MÃ GIẢM GIÁ (VOUCHER)
    // =========================================================================

    public function test_voucher_validation_handles_expiry_not_started_usage_limit_min_amount_max_cap_and_non_negative_total(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, , $variant] = $this->createCatalog(stock: 10, price: 120000);
        $cartSession = ['cart' => [$variant->id => ['quantity' => 1]]];

        // 0. Không cho áp voucher vào giỏ trống
        $valid = Voucher::create([
            'code' => 'VALID10',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'min_order_amount' => 100000,
            'max_discount' => 15000,
            'usage_limit' => 10,
            'used_count' => 0,
            'starts_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);
        $this->actingAs($customer)->from(route('cart.index'))
            ->post(route('cart.voucher.apply'), ['code' => $valid->code])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('code');

        // 1. Chưa đến ngày bắt đầu
        $future = Voucher::create([
            'code' => 'FUTURE',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'min_order_amount' => 0,
            'usage_limit' => 10,
            'used_count' => 0,
            'starts_at' => now()->addHour(),
            'expires_at' => now()->addDays(2),
        ]);
        // 2. Hết hạn
        $expired = Voucher::create([
            'code' => 'EXPIRED',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'min_order_amount' => 0,
            'usage_limit' => 10,
            'used_count' => 0,
            'expires_at' => now()->subMinute(),
        ]);
        // 3. Hết lượt dùng
        $exhausted = Voucher::create([
            'code' => 'EXHAUSTED',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'min_order_amount' => 0,
            'usage_limit' => 2,
            'used_count' => 2,
            'expires_at' => now()->addDay(),
        ]);
        // 4. Chưa đạt đơn tối thiểu
        $minOrder = Voucher::create([
            'code' => 'MIN500K',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'min_order_amount' => 500000,
            'usage_limit' => 10,
            'used_count' => 0,
            'expires_at' => now()->addDay(),
        ]);

        foreach ([$future->code, $expired->code, $exhausted->code, $minOrder->code] as $badCode) {
            $this->actingAs($customer)->withSession($cartSession)->from(route('cart.index'))
                ->post(route('cart.voucher.apply'), ['code' => $badCode])
                ->assertRedirect(route('cart.index'))
                ->assertSessionHasErrors('code');
        }

        // 5. Phần trăm có trần max_discount (20% của 120.000 = 24.000 -> trần 15.000)
        $this->actingAs($customer)->withSession($cartSession)->from(route('cart.index'))
            ->post(route('cart.voucher.apply'), ['code' => $valid->code])
            ->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('15.000₫')
            ->assertSee('105.000₫');

        // 6. Giảm cố định lớn hơn tổng tiền hàng -> tổng đơn bằng 0₫ (không âm)
        $bigFixed = Voucher::create([
            'code' => 'BIG500K',
            'discount_type' => 'fixed',
            'discount_value' => 500000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'used_count' => 0,
            'expires_at' => now()->addDay(),
        ]);
        $this->actingAs($customer)->withSession(array_merge($cartSession, [
            'applied_voucher' => ['id' => $bigFixed->id, 'code' => $bigFixed->code],
        ]))->post(route('checkout.store'), $this->checkoutPayload('cod'))->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(120000, (int) $order->subtotal);
        $this->assertSame(120000, (int) $order->discount_amount);
        $this->assertSame(0, (int) $order->total_amount);
        $this->assertSame(1, $bigFixed->fresh()->used_count);
    }

    public function test_last_voucher_usage_cannot_be_consumed_by_two_orders(): void
    {
        $first = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $second = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, , $variant] = $this->createCatalog(stock: 10, price: 200000);
        $voucher = Voucher::create([
            'code' => 'LAST1',
            'discount_type' => 'fixed',
            'discount_value' => 30000,
            'min_order_amount' => 0,
            'usage_limit' => 1,
            'used_count' => 0,
            'expires_at' => now()->addDay(),
        ]);

        $session = [
            'cart' => [$variant->id => ['quantity' => 1]],
            'applied_voucher' => ['id' => $voucher->id, 'code' => $voucher->code],
        ];

        $this->actingAs($first)->withSession($session)
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect();

        $this->actingAs($second)->withSession($session)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('voucher');

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertSame(1, Order::count());
    }

    public function test_admin_voucher_crud_validates_starts_at_before_expires_at(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'code' => 'BADWINDOW',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'min_order_amount' => 100000,
            'max_discount' => 50000,
            'usage_limit' => 20,
            'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'expires_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('expires_at');

        $this->assertDatabaseMissing('vouchers', ['code' => 'BADWINDOW']);
    }

    // =========================================================================
    // NHIỆM VỤ A - NHÓM 3: ĐẶT HÀNG & KHÓA TỒN KHO
    // =========================================================================

    public function test_checkout_blocks_race_on_last_stock_and_blocks_inactive_product_variant_or_category(): void
    {
        $c1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $c2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [$category, $product, $variant] = $this->createCatalog(stock: 1, price: 150000);

        $this->actingAs($c1)->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect();

        $this->actingAs($c2)->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect(route('cart.index'));

        $this->assertSame(0, $variant->fresh()->stock_quantity);
        $this->assertSame(1, Order::count());

        // Chặn đặt mua biến thể/sản phẩm/danh mục ngừng kinh doanh
        [, $product2, $variant2] = $this->createCatalog(stock: 5, price: 100000);
        $product2->update(['is_active' => false]);
        $this->actingAs($c2)->withSession(['cart' => [$variant2->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect(route('cart.index'));

        [$category3, , $variant3] = $this->createCatalog(stock: 5, price: 100000);
        $category3->update(['is_active' => false]);
        $this->actingAs($c2)->withSession(['cart' => [$variant3->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect(route('cart.index'));

        $variant->update(['stock_quantity' => 3, 'is_active' => false]);
        $this->actingAs($c2)->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $this->checkoutPayload('cod'))
            ->assertRedirect(route('cart.index'));

        $this->assertSame(1, Order::count());
    }

    // =========================================================================
    // NHIỆM VỤ A - NHÓM 4: VNPAY & COMMAND GIẢI PHÓNG ĐƠN QUÁ HẠN
    // =========================================================================

    public function test_vnpay_ipn_validates_signature_amount_failure_code_and_idempotency(): void
    {
        config(['services.vnpay.hash_secret' => 'vnpay-test-secret']);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->createOrder($customer, [
            'order_code' => 'PS-20261215-7777',
            'payment_method' => 'vnpay',
            'total_amount' => 300000,
        ]);

        // 1. Sai chữ ký -> 97
        $badSig = $this->signedVnpayParams($order, 'VNP-1', '00');
        $badSig['vnp_SecureHash'] = 'tampered-hash';
        $this->getJson(route('payments.vnpay.ipn', $badSig))
            ->assertOk()->assertJson(['RspCode' => '97']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // 2. Lệch số tiền (hoặc chuỗi không hợp lệ) -> 04
        $wrongAmount = $this->signedVnpayParams($order, 'VNP-2', '00', 299000 * 100);
        $this->getJson(route('payments.vnpay.ipn', $wrongAmount))
            ->assertOk()->assertJson(['RspCode' => '04']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // 3. Giao dịch thất bại (vnp_ResponseCode = 24) -> giữ nguyên unpaid/pending
        $failed = $this->signedVnpayParams($order, 'VNP-3', '24');
        $this->getJson(route('payments.vnpay.ipn', $failed))
            ->assertOk()->assertJson(['RspCode' => '00']);
        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->order_status);

        // 4. Thành công lần 1 -> paid + confirmed; bắn lặp lại lần 2, 3 -> idempotent (RspCode 02)
        $success = $this->signedVnpayParams($order, 'VNP-OK-100', '00');
        $this->getJson(route('payments.vnpay.ipn', $success))
            ->assertOk()->assertJson(['RspCode' => '00']);
        $this->getJson(route('payments.vnpay.ipn', $success))
            ->assertOk()->assertJson(['RspCode' => '02']);
        $this->getJson(route('payments.vnpay.ipn', $success))
            ->assertOk()->assertJson(['RspCode' => '02']);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('VNP-OK-100', $order->payment_transaction_ref);
    }

    public function test_expire_vnpay_command_restores_stock_and_voucher_idempotently(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, , $variant] = $this->createCatalog(stock: 4, price: 150000);
        $voucher = Voucher::create([
            'code' => 'VNP10',
            'discount_type' => 'fixed',
            'discount_value' => 10000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'used_count' => 2,
            'expires_at' => now()->addDay(),
        ]);

        // Đơn quá hạn cần giải phóng
        $expired = $this->createOrder($customer, [
            'order_code' => 'PS-20261215-8001',
            'voucher_id' => $voucher->id,
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'payment_expires_at' => now()->subMinutes(5),
        ]);
        $expired->items()->create(['product_variant_id' => $variant->id, 'quantity' => 3, 'unit_price' => 150000]);

        // Đơn còn hạn -> không được hủy
        $notExpired = $this->createOrder($customer, [
            'order_code' => 'PS-20261215-8002',
            'voucher_id' => $voucher->id,
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'payment_expires_at' => now()->addMinutes(10),
        ]);
        $notExpired->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 150000]);

        Artisan::call('orders:expire-vnpay');
        $this->assertStringContainsString('1 đơn VNPay quá hạn', Artisan::output());

        // Chạy lại lần 2 -> không được hoàn kho / hoàn voucher đúp
        Artisan::call('orders:expire-vnpay');
        $this->assertStringContainsString('0 đơn VNPay quá hạn', Artisan::output());

        $this->assertSame('cancelled', $expired->fresh()->order_status);
        $this->assertSame('pending', $notExpired->fresh()->order_status);
        $this->assertSame(7, $variant->fresh()->stock_quantity);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    // =========================================================================
    // NHIỆM VỤ A - NHÓM 5: VÒNG ĐỜI ĐƠN HÀNG, HỦY ĐƠN & ĐÁNH GIÁ
    // =========================================================================

    public function test_order_ownership_cancellation_idempotency_and_review_guards(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        [, $purchasedProduct, $purchasedVariant] = $this->createCatalog(stock: 5, price: 200000);
        [, $otherProduct] = $this->createCatalog(stock: 5, price: 100000);

        $voucher = Voucher::create([
            'code' => 'LIFE10',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'used_count' => 1,
            'expires_at' => now()->addDay(),
        ]);

        $order = $this->createOrder($owner, [
            'order_code' => 'PS-20261215-9001',
            'voucher_id' => $voucher->id,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);
        $order->items()->create(['product_variant_id' => $purchasedVariant->id, 'quantity' => 2, 'unit_price' => 200000]);

        // 1. Người khác xem/hủy/đánh giá -> 404
        $this->actingAs($other)->get(route('my-orders.show', $order->order_code))->assertNotFound();
        $this->actingAs($other)->patch(route('my-orders.cancel', $order->order_code))->assertNotFound();
        $this->actingAs($other)->post(route('my-orders.reviews.store', $order->order_code), [
            'product_id' => $purchasedProduct->id,
            'rating' => 5,
        ])->assertNotFound();

        // 2. Khách không thể tự hủy khi đơn đã confirmed / shipping / completed
        $this->actingAs($owner)->patch(route('my-orders.cancel', $order->order_code))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('confirmed', $order->fresh()->order_status);

        // Chuyển sang shipping -> khách vẫn bị chặn hủy, cũng bị chặn đánh giá trước khi completed
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['order_status' => 'shipping'])->assertRedirect();
        $this->actingAs($owner)->patch(route('my-orders.cancel', $order->order_code))
            ->assertRedirect()->assertSessionHas('error');
        $this->actingAs($owner)->post(route('my-orders.reviews.store', $order->order_code), [
            'product_id' => $purchasedProduct->id,
            'rating' => 5,
        ])->assertSessionHasErrors('review');

        // Hoàn thành đơn -> chặn khách hủy, cho phép đánh giá đúng 1 lần sản phẩm đã mua
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['order_status' => 'completed'])->assertRedirect();
        $this->actingAs($owner)->patch(route('my-orders.cancel', $order->order_code))
            ->assertRedirect()->assertSessionHas('error');

        // Chặn đánh giá sản phẩm không thuộc đơn
        $this->actingAs($owner)->post(route('my-orders.reviews.store', $order->order_code), [
            'product_id' => $otherProduct->id,
            'rating' => 5,
        ])->assertSessionHasErrors('review');

        // Đánh giá hợp lệ -> lưu thành công, gửi trùng -> bị chặn
        $this->actingAs($owner)->post(route('my-orders.reviews.store', $order->order_code), [
            'product_id' => $purchasedProduct->id,
            'rating' => 5,
            'comment' => 'Sản phẩm rất chất lượng, bé nhà mình thích mê.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($owner)->post(route('my-orders.reviews.store', $order->order_code), [
            'product_id' => $purchasedProduct->id,
            'rating' => 4,
            'comment' => 'Đánh giá lại lần hai không hợp lệ.',
        ])->assertSessionHasErrors('review');
        $this->assertSame(1, Review::count());

        // 3. Admin hủy đơn khác đã thanh toán -> hoàn kho, hoàn voucher, chuyển refunded; hủy lặp lại hoặc đổi ngược trạng thái bị chặn
        $paidConfirmed = $this->createOrder($owner, [
            'order_code' => 'PS-20261215-9002',
            'voucher_id' => $voucher->id,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);
        $paidConfirmed->items()->create(['product_variant_id' => $purchasedVariant->id, 'quantity' => 2, 'unit_price' => 200000]);

        $this->actingAs($admin)->patch(route('admin.orders.status', $paidConfirmed), ['order_status' => 'cancelled'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('cancelled', $paidConfirmed->fresh()->order_status);
        $this->assertSame('refunded', $paidConfirmed->fresh()->payment_status);
        $this->assertSame(7, $purchasedVariant->fresh()->stock_quantity);
        $this->assertSame(0, $voucher->fresh()->used_count);

        // Bấm hủy lại hoặc chuyển sang confirmed sau khi đã hủy -> bị chặn, không hoàn kho đúp
        $this->actingAs($admin)->patch(route('admin.orders.status', $paidConfirmed), ['order_status' => 'cancelled'])
            ->assertSessionHasErrors('order_status');
        $this->actingAs($admin)->patch(route('admin.orders.status', $paidConfirmed), ['order_status' => 'confirmed'])
            ->assertSessionHasErrors('order_status');
        $this->assertSame(7, $purchasedVariant->fresh()->stock_quantity);
        $this->assertSame(0, $voucher->fresh()->used_count);
    }

    // =========================================================================
    // NHIỆM VỤ B: WEBHOOK VIETQR (SEPAY / CASSO) & CLIENT POLLING
    // =========================================================================

    public function test_vietqr_url_uses_centralized_config_for_orders_and_spa_deposits(): void
    {
        config([
            'services.vietqr.bank_id' => 'VCB',
            'services.vietqr.account_no' => '9988776655',
            'services.vietqr.account_name' => 'PETSTATION DEMO',
            'services.vietqr.template' => 'qr_only',
        ]);

        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->createOrder($customer, [
            'order_code' => 'PS-20261215-1111',
            'payment_method' => 'vietqr',
            'total_amount' => 275000,
        ]);

        $this->actingAs($customer)->get(route('checkout.complete', $order->order_code))
            ->assertOk()
            ->assertSee('https://img.vietqr.io/image/VCB-9988776655-qr_only.png?', false)
            ->assertSee('amount=275000', false)
            ->assertSee('addInfo=PS-20261215-1111', false);

        $pet = Pet::create([
            'user_id' => $customer->id,
            'name' => 'Bông',
            'species' => 'cat',
            'breed' => 'ALD',
            'age_months' => 14,
            'weight_kg' => 4.2,
            'virtual_pet_type' => 'british_shorthair_cat',
            'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Tắm Spa', 'slug' => 'tam-spa-qr', 'duration_minutes' => 60, 'is_active' => true]);
        $appointment = Appointment::create([
            'booking_code' => 'SPA-20261216-2222',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '10:00',
            'total_price' => 300000,
            'deposit_amount' => 90000,
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $this->actingAs($customer)->get(route('spa.confirmation', $appointment->booking_code))
            ->assertOk()
            ->assertSee('https://img.vietqr.io/image/VCB-9988776655-qr_only.png?', false)
            ->assertSee('amount=90000', false)
            ->assertSee('addInfo=SPA-20261216-2222', false);
    }

    public function test_vietqr_webhook_rejects_missing_or_invalid_secret_with_401(): void
    {
        // Chưa cấu hình secret -> luôn 401
        config(['services.vietqr.webhook_secret' => null, 'services.vietqr.webhook_provider' => 'auto']);
        $this->postJson(route('webhooks.vietqr'), ['transferAmount' => 100000, 'content' => 'PS-20261215-0001'], [
            'Authorization' => 'Apikey anything',
        ])->assertStatus(401);

        // Sai token SePay & Casso -> 401
        config(['services.vietqr.webhook_secret' => 'prod-vietqr-secret', 'services.vietqr.webhook_provider' => 'sepay']);
        $this->postJson(route('webhooks.vietqr'), ['transferAmount' => 100000], [
            'Authorization' => 'Apikey wrong-secret',
        ])->assertStatus(401);

        config(['services.vietqr.webhook_provider' => 'casso']);
        $this->postJson(route('webhooks.vietqr'), ['data' => []], [
            'secure-token' => 'wrong-secret',
        ])->assertStatus(401);
    }

    public function test_sepay_webhook_confirms_order_ignores_outgoing_rejects_underpayment_and_is_idempotent(): void
    {
        config([
            'services.vietqr.webhook_secret' => 'sepay-secret-123',
            'services.vietqr.webhook_provider' => 'sepay',
        ]);

        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->createOrder($customer, [
            'order_code' => 'PS-20261215-0101',
            'payment_method' => 'vietqr',
            'total_amount' => 250000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        // 1. Giao dịch tiền ra (transferType = 'out') -> bỏ qua
        $this->postJson(route('webhooks.vietqr'), [
            'id' => 90001,
            'gateway' => 'MBBank',
            'transactionDate' => '2026-12-15 10:00:00',
            'accountNumber' => '0123456789',
            'content' => 'PS-20261215-0101',
            'transferType' => 'out',
            'transferAmount' => 250000,
            'referenceCode' => 'FT-OUT-1',
        ], ['Authorization' => 'Apikey sepay-secret-123'])->assertOk();
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // 2. Chuyển thiếu tiền -> cảnh báo an toàn, không đánh dấu đã thanh toán
        $this->postJson(route('webhooks.vietqr'), [
            'id' => 90002,
            'gateway' => 'MBBank',
            'transactionDate' => '2026-12-15 10:05:00',
            'accountNumber' => '0123456789',
            'content' => 'Thanh toan don ps-20261215-0101',
            'transferType' => 'in',
            'transferAmount' => 240000,
            'referenceCode' => 'FT-SHORT-1',
        ], ['Authorization' => 'Apikey sepay-secret-123'])
            ->assertOk()
            ->assertJson(['success' => false]);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->order_status);

        // 3. Chuyển đủ tiền -> cập nhật paid + confirmed + transaction_ref
        $validPayload = [
            'id' => 90003,
            'gateway' => 'MBBank',
            'transactionDate' => '2026-12-15 10:10:00',
            'accountNumber' => '0123456789',
            'code' => null,
            'content' => 'MBVCB thanh toan ps-20261215-0101',
            'transferType' => 'in',
            'transferAmount' => 250000,
            'accumulated' => 1250000,
            'referenceCode' => 'MBVCB.90003',
            'description' => 'BankAPINotify ps-20261215-0101',
        ];

        $this->postJson(route('webhooks.vietqr'), $validPayload, [
            'Authorization' => 'Apikey sepay-secret-123',
        ])->assertOk()->assertJson(['success' => true]);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('MBVCB.90003', $order->payment_transaction_ref);

        // 4. Bắn trùng webhook -> idempotent 200 OK ("Already processed")
        $this->postJson(route('webhooks.vietqr'), $validPayload, [
            'Authorization' => 'Bearer sepay-secret-123',
        ])->assertOk()->assertJson([
            'success' => true,
            'message' => 'Already processed',
        ]);
    }

    public function test_casso_webhook_confirms_spa_deposit_creates_payment_event_and_is_idempotent(): void
    {
        config([
            'services.vietqr.webhook_secret' => 'casso-secret-456',
            'services.vietqr.webhook_provider' => 'casso',
        ]);

        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = Pet::create([
            'user_id' => $customer->id,
            'name' => 'Milo',
            'species' => 'dog',
            'breed' => 'Poodle',
            'age_months' => 12,
            'weight_kg' => 6,
            'virtual_pet_type' => 'corgi_dog',
            'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Grooming VIP', 'slug' => 'grooming-vip', 'duration_minutes' => 90, 'is_active' => true]);
        SpaServicePrice::create(['spa_service_id' => $service->id, 'min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 300000]);

        $appointment = Appointment::create([
            'booking_code' => 'SPA-20261216-3333',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '13:30',
            'total_price' => 300000,
            'deposit_amount' => 90000,
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $cassoPayload = [
            'error' => 0,
            'data' => [
                [
                    'id' => 555001,
                    'tid' => 'FT263500001',
                    'description' => 'KH chuyen coc spa202612163333',
                    'amount' => 90000,
                    'cusum_balance' => 3000000,
                    'when' => '2026-12-15 11:00:00',
                    'bank_sub_acc_id' => '0123456789',
                ],
            ],
        ];

        $this->postJson(route('webhooks.vietqr'), $cassoPayload, [
            'secure-token' => 'casso-secret-456',
        ])->assertOk()->assertJson(['success' => true]);

        $appointment->refresh();
        $this->assertSame('deposited', $appointment->payment_status);
        $this->assertSame('FT263500001', $appointment->payment_transaction_ref);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $appointment->id,
            'event_type' => 'deposit_reconciled_webhook',
            'from_status' => 'unpaid',
            'to_status' => 'deposited',
        ]);

        // Bắn trùng webhook Casso -> không tạo thêm payment event, trả về Already processed
        $this->postJson(route('webhooks.vietqr'), $cassoPayload, [
            'X-Webhook-Secret' => 'casso-secret-456',
        ])->assertOk()->assertJson([
            'success' => true,
            'message' => 'Already processed',
        ]);
        $this->assertSame(1, $appointment->paymentEvents()->count());
    }

    public function test_client_payment_status_polling_endpoints_enforce_ownership_and_reflect_webhook_updates(): void
    {
        config([
            'services.vietqr.webhook_secret' => 'auto-secret-789',
            'services.vietqr.webhook_provider' => 'auto',
        ]);

        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $order = $this->createOrder($owner, [
            'order_code' => 'PS-20261215-4444',
            'payment_method' => 'vietqr',
            'total_amount' => 180000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $pet = Pet::create([
            'user_id' => $owner->id,
            'name' => 'Kem',
            'species' => 'cat',
            'breed' => 'Munchkin',
            'age_months' => 10,
            'weight_kg' => 3.5,
            'virtual_pet_type' => 'british_shorthair_cat',
            'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Cắt tỉa', 'slug' => 'cat-tia-poll', 'duration_minutes' => 60, 'is_active' => true]);
        $appointment = Appointment::create([
            'booking_code' => 'SPA-20261216-5555',
            'user_id' => $owner->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '15:00',
            'total_price' => 200000,
            'deposit_amount' => 60000,
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        // Guest & người dùng khác bị chặn
        $this->getJson(route('orders.payment-status', $order->order_code))->assertUnauthorized();
        $this->getJson(route('spa.appointments.payment-status', $appointment->booking_code))->assertUnauthorized();
        $this->actingAs($other)->getJson(route('orders.payment-status', $order->order_code))->assertForbidden();
        $this->actingAs($other)->getJson(route('spa.appointments.payment-status', $appointment->booking_code))->assertForbidden();

        // Giao diện render đủ polling script & thông báo thanh toán
        $this->actingAs($owner)->get(route('checkout.complete', $order->order_code))
            ->assertOk()
            ->assertSee(Js::from(route('orders.payment-status', $order->order_code)), false)
            ->assertSee('Đã nhận được thanh toán chuyển khoản!');

        $this->actingAs($owner)->get(route('spa.confirmation', $appointment->booking_code))
            ->assertOk()
            ->assertSee(Js::from(route('spa.appointments.payment-status', $appointment->booking_code)), false)
            ->assertSee('Đã nhận được thanh toán chuyển khoản!');

        // Trước webhook: is_paid = false
        $this->actingAs($owner)->getJson(route('orders.payment-status', $order->order_code))
            ->assertOk()
            ->assertJson(['order_code' => $order->order_code, 'payment_status' => 'unpaid', 'is_paid' => false]);
        $this->actingAs($owner)->getJson(route('spa.appointments.payment-status', $appointment->booking_code))
            ->assertOk()
            ->assertJson(['booking_code' => $appointment->booking_code, 'payment_status' => 'unpaid', 'is_paid' => false]);

        // Bắn webhook cập nhật cả đơn hàng và lịch Spa
        $this->postJson(route('webhooks.vietqr'), [
            'id' => 77001,
            'transferType' => 'in',
            'transferAmount' => 180000,
            'content' => 'PS-20261215-4444',
            'referenceCode' => 'SEPAY-77001',
        ], ['Authorization' => 'Apikey auto-secret-789'])->assertOk();

        $this->postJson(route('webhooks.vietqr'), [
            'error' => 0,
            'data' => [['id' => 77002, 'tid' => 'CASSO-77002', 'description' => 'SPA-20261216-5555', 'amount' => 60000]],
        ], ['secure-token' => 'auto-secret-789'])->assertOk();

        // Sau webhook: is_paid = true
        $this->actingAs($owner)->getJson(route('orders.payment-status', $order->order_code))
            ->assertOk()
            ->assertJson([
                'order_code' => $order->order_code,
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
                'is_paid' => true,
            ]);
        $this->actingAs($owner)->getJson(route('spa.appointments.payment-status', $appointment->booking_code))
            ->assertOk()
            ->assertJson([
                'booking_code' => $appointment->booking_code,
                'payment_status' => 'deposited',
                'is_paid' => true,
            ]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function createCatalog(int $stock = 10, int $price = 100000, ?int $salePrice = null): array
    {
        $category = Category::create([
            'name' => 'Danh mục '.uniqid(),
            'slug' => 'danh-muc-'.uniqid(),
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sản phẩm '.uniqid(),
            'slug' => 'san-pham-'.uniqid(),
            'target_species' => 'all',
            'target_age' => 'all',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.strtoupper(uniqid()),
            'variant_name' => 'Mặc định',
            'price' => $price,
            'sale_price' => $salePrice,
            'stock_quantity' => $stock,
            'is_active' => true,
        ]);

        return [$category, $product, $variant];
    }

    private function createOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'PS-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'receiver_phone' => '0900000000',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_amount' => 200000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ], $overrides));
    }

    private function checkoutPayload(string $paymentMethod): array
    {
        return [
            'receiver_name' => 'Khách hàng kiểm thử',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Đường PetStation, TP.HCM',
            'payment_method' => $paymentMethod,
        ];
    }

    private function signedVnpayParams(Order $order, string $transactionRef, string $responseCode, ?int $amount = null): array
    {
        $params = [
            'vnp_Amount' => $amount ?? (int) $order->total_amount * 100,
            'vnp_ResponseCode' => $responseCode,
            'vnp_TransactionNo' => $transactionRef,
            'vnp_TransactionStatus' => $responseCode,
            'vnp_TxnRef' => $order->order_code,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', app(VnpayPaymentService::class)->buildQuery($params), 'vnpay-test-secret');

        return $params;
    }
}
