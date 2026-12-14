<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CheckoutPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_vnpay_redirect_uses_configured_timeout_for_expire_date(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0, 'Asia/Ho_Chi_Minh'));

        try {
            config()->set('services.vnpay.tmn_code', 'TESTTMN');
            config()->set('services.vnpay.hash_secret', 'TESTSECRET123456');
            config()->set('services.vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
            config()->set('services.vnpay.timeout_minutes', 30);

            $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
            $variant = $this->createActiveVariant(150000);

            $response = $this->actingAs($user)
                ->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
                ->post(route('checkout.store'), [
                    'receiver_name' => 'Nguyen Van A',
                    'receiver_phone' => '0901234567',
                    'shipping_address' => '123 Duong ABC, TP.HCM',
                    'payment_method' => 'vnpay',
                ]);

            $order = Order::firstOrFail();
            $this->assertSame('20261202103000', $order->payment_expires_at->format('YmdHis'));

            $location = (string) $response->headers->get('Location');
            $this->assertStringContainsString('vnp_ExpireDate=20261202103000', $location);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_zero_total_vnpay_order_skips_gateway_redirect_and_confirms_immediately(): void
    {
        config()->set('services.vnpay.tmn_code', 'TESTTMN');
        config()->set('services.vnpay.hash_secret', 'TESTSECRET123456');

        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $variant = $this->createActiveVariant(400000);

        $voucher = Voucher::create([
            'code' => 'FREE100',
            'discount_type' => 'fixed',
            'discount_value' => 400000,
            'min_order_amount' => 0,
            'usage_limit' => 10,
            'used_count' => 0,
            'expires_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                'cart' => [$variant->id => ['quantity' => 1]],
                'applied_voucher' => ['id' => $voucher->id],
            ])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van B',
                'receiver_phone' => '0909876543',
                'shipping_address' => '456 Duong XYZ, Ha Noi',
                'payment_method' => 'vnpay',
            ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('checkout.complete', $order->order_code));
        $this->assertSame(0, (int) $order->shipping_fee);
        $this->assertSame(0, (int) $order->total_amount);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertNull($order->payment_expires_at);
    }

    public function test_shipping_fee_applies_below_399k_and_is_free_from_399k(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $cheapVariant = $this->createActiveVariant(150000);

        $this->actingAs($user)
            ->withSession(['cart' => [$cheapVariant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Khach A',
                'receiver_phone' => '0901112222',
                'shipping_address' => '789 Duong DEF, Da Nang',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $underOrder = Order::latest('id')->firstOrFail();
        $this->assertSame(30000, (int) $underOrder->shipping_fee);
        $this->assertSame(180000, (int) $underOrder->total_amount);

        $freeVariant = $this->createActiveVariant(399000);

        $this->actingAs($user)
            ->withSession(['cart' => [$freeVariant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Khach B',
                'receiver_phone' => '0903334444',
                'shipping_address' => '789 Duong DEF, Da Nang',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $freeOrder = Order::latest('id')->firstOrFail();
        $this->assertSame(0, (int) $freeOrder->shipping_fee);
        $this->assertSame(399000, (int) $freeOrder->total_amount);
    }

    public function test_buy_now_adds_item_to_cart_and_redirects_to_checkout(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $variant = $this->createActiveVariant(120000);

        $response = $this->actingAs($user)->post(route('cart.add'), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'buy_now' => 1,
        ]);

        $response->assertRedirect(route('checkout.index'));
        $this->assertSame(2, session("cart.{$variant->id}.quantity"));
    }

    private function createActiveVariant(int $price): ProductVariant
    {
        $category = Category::create([
            'name' => 'Thức ăn',
            'slug' => 'thuc-an-'.uniqid(),
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sản phẩm test',
            'slug' => 'san-pham-test-'.uniqid(),
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'variant_name' => 'Gói chuẩn',
            'price' => $price,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
    }
}
