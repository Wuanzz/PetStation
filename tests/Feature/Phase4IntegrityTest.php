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
use App\Services\OrderLifecycleService;
use App\Services\VnpayPaymentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class Phase4IntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_rating_component_rounds_visuals_and_handles_empty_state(): void
    {
        $rated = Blade::render('<x-rating-stars :value="4.3" :count="27" />');
        $empty = Blade::render('<x-rating-stars :value="5" :count="0" />');

        $this->assertStringContainsString('aria-label="4,3 trên 5 sao từ 27 đánh giá"', $rated);
        $this->assertStringContainsString('offset="50%"', $rated);
        $this->assertSame(5, substr_count($rated, '<svg'));
        $this->assertStringContainsString('aria-label="Chưa có đánh giá"', $empty);
        $this->assertStringContainsString('Chưa có đánh giá', $empty);
        $this->assertSame(5, substr_count($empty, '<svg'));
        $this->assertStringNotContainsString('offset="100%"', $empty);
    }

    public function test_storefront_rating_aggregate_uses_approved_reviews_only(): void
    {
        [, $product] = $this->catalog();
        Review::create([
            'user_id' => User::factory()->create()->id,
            'product_id' => $product->id,
            'rating' => 5,
            'is_approved' => true,
        ]);
        Review::create([
            'user_id' => User::factory()->create()->id,
            'product_id' => $product->id,
            'rating' => 1,
            'is_approved' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="5,0 trên 5 sao từ 1 đánh giá"', false)
            ->assertDontSee('aria-label="3,0 trên 5 sao từ 2 đánh giá"', false);
    }

    public function test_pet_image_only_prioritizes_the_explicit_lcp_asset(): void
    {
        $path = 'products/banh-thuong-say-lanh-uc-ga-nguyen-chat.png';
        $priority = Blade::render('<x-pet-image :path="$path" :priority="true" />', compact('path'));
        $deferred = Blade::render('<x-pet-image :path="$path" />', compact('path'));

        $this->assertStringContainsString('width="1254"', $priority);
        $this->assertStringContainsString('height="1254"', $priority);
        $this->assertStringContainsString('loading="eager"', $priority);
        $this->assertStringContainsString('fetchpriority="high"', $priority);
        $this->assertStringNotContainsString('decoding="async"', $priority);

        $this->assertStringContainsString('width="1254"', $deferred);
        $this->assertStringContainsString('height="1254"', $deferred);
        $this->assertStringContainsString('loading="lazy"', $deferred);
        $this->assertStringContainsString('decoding="async"', $deferred);
        $this->assertStringNotContainsString('fetchpriority="high"', $deferred);
    }

    public function test_virtual_pet_defers_hidden_gifs_and_honors_reduced_motion(): void
    {
        $html = Blade::render('<x-virtual-pet />');

        $this->assertStringContainsString("prefers-reduced-motion: reduce", $html);
        $this->assertStringContainsString('state === petState && imageOk[petState]', $html);
        $this->assertStringContainsString('if (this.reducedMotion)', $html);
    }

    public function test_virtual_pet_uses_minimize_button_and_persists_session_state(): void
    {
        $guestHtml = Blade::render('<x-virtual-pet />');

        $this->assertStringContainsString('aria-label="Thu gọn thú cưng"', $guestHtml);
        $this->assertStringContainsString('title="Thu gọn"', $guestHtml);
        $this->assertStringNotContainsString('✕', $guestHtml);
        $this->assertStringNotContainsString('>Thu gọn</button>', $guestHtml);
        $this->assertStringNotContainsString('absolute -top-1 right-1', $guestHtml);
        $this->assertSame(1, substr_count($guestHtml, 'aria-label="Thu gọn thú cưng"'));
        $this->assertSame(1, substr_count($guestHtml, 'x-on:click="minimize()"'));
        $this->assertStringNotContainsString('x-show="!isMinimized && !bubble"', $guestHtml);
        $this->assertStringNotContainsString('lg:hidden', $guestHtml);
        $this->assertStringContainsString('petstation_virtual_pet_state_${this.userId}_${this.petId}', $guestHtml);
        $this->assertStringContainsString('\u0022userId\u0022:\u0022guest\u0022', $guestHtml);
        $this->assertStringContainsString('\u0022petId\u0022:\u0022guest\u0022', $guestHtml);
        $this->assertStringContainsString('bottom-20 left-4', $guestHtml);
        $this->assertStringContainsString('sm:bottom-5 sm:left-5', $guestHtml);
        $this->assertStringContainsString('petstation_virtual_pet_state_', $guestHtml);
        $this->assertStringContainsString('isMinimized', $guestHtml);
        $this->assertStringContainsString('percentX', $guestHtml);
        $this->assertStringContainsString('hasGreeted', $guestHtml);
        $this->assertStringContainsString('sessionStorage', $guestHtml);
        $this->assertStringContainsString('pagehide', $guestHtml);
        $this->assertStringContainsString('beforeunload', $guestHtml);

        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = Pet::create([
            'user_id' => $user->id, 'name' => 'Milo', 'species' => 'dog', 'breed' => 'Poodle',
            'age_months' => 18, 'weight_kg' => 5, 'virtual_pet_type' => 'corgi_dog', 'is_active_pet' => true,
        ]);

        $authHtml = $this->actingAs($user)
            ->blade('<x-virtual-pet :pet="$pet" />', ['pet' => $pet]);

        $this->assertStringContainsString('\u0022userId\u0022:\u0022' . $user->id . '\u0022', $authHtml);
        $this->assertStringContainsString('\u0022petId\u0022:\u0022' . $pet->id . '\u0022', $authHtml);
    }

    public function test_cart_and_header_share_the_sanitized_quantity(): void
    {
        [$category, $product, $variant] = $this->catalog(stock: 3);
        $inactiveCategory = Category::create(['name' => 'Ẩn', 'slug' => 'an', 'is_active' => false]);
        $inactiveProduct = Product::create([
            'category_id' => $inactiveCategory->id, 'name' => 'Ẩn', 'slug' => 'san-pham-an',
            'target_species' => 'all', 'target_age' => 'all', 'is_active' => true,
        ]);
        $inactiveVariant = ProductVariant::create([
            'product_id' => $inactiveProduct->id, 'sku' => 'HIDDEN', 'variant_name' => 'Ẩn',
            'price' => 10000, 'stock_quantity' => 5, 'is_active' => true,
        ]);

        $response = $this->withSession(['cart' => [
            $variant->id => ['quantity' => 99],
            $inactiveVariant->id => ['quantity' => 2],
            999999 => ['quantity' => -4],
        ]])->get(route('cart.index'));

        $response->assertOk()->assertSee('Giỏ hàng có 3 sản phẩm', false);
        $response->assertSessionHas('cart', [$variant->id => ['quantity' => 3]]);
        $response->assertSessionHas('warning');
    }

    public function test_inactive_category_cannot_be_added_and_is_removed_from_existing_cart(): void
    {
        [$category, , $variant] = $this->catalog(stock: 5);
        $category->update(['is_active' => false]);

        $this->post(route('cart.add'), [
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertNotFound();

        $this->withSession(['cart' => [$variant->id => ['quantity' => 3]]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSessionHas('cart', []);
    }

    public function test_expired_and_exhausted_vouchers_are_rejected(): void
    {
        [, , $variant] = $this->catalog(stock: 5);
        $expired = Voucher::create([
            'code' => 'EXPIRED', 'discount_type' => 'fixed', 'discount_value' => 10000,
            'min_order_amount' => 0, 'usage_limit' => 10, 'used_count' => 0, 'expires_at' => now()->subMinute(),
        ]);
        $exhausted = Voucher::create([
            'code' => 'EXHAUSTED', 'discount_type' => 'fixed', 'discount_value' => 10000,
            'min_order_amount' => 0, 'usage_limit' => 1, 'used_count' => 1, 'expires_at' => now()->addDay(),
        ]);
        $session = ['cart' => [$variant->id => ['quantity' => 1]]];

        $this->withSession($session)->from(route('cart.index'))
            ->post(route('cart.voucher.apply'), ['code' => $expired->code])
            ->assertRedirect(route('cart.index'))->assertSessionHasErrors('code');
        $this->withSession($session)->from(route('cart.index'))
            ->post(route('cart.voucher.apply'), ['code' => $exhausted->code])
            ->assertRedirect(route('cart.index'))->assertSessionHasErrors('code');
    }

    public function test_last_stock_cannot_be_sold_twice(): void
    {
        [, , $variant] = $this->catalog(stock: 1);
        $checkout = [
            'receiver_name' => 'Khách hàng',
            'receiver_phone' => '0900000000',
            'shipping_address' => 'TP.HCM',
            'payment_method' => 'cod',
        ];
        $first = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $second = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($first)->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $checkout)->assertRedirect();
        $this->actingAs($second)->withSession(['cart' => [$variant->id => ['quantity' => 1]]])
            ->post(route('checkout.store'), $checkout)->assertRedirect(route('cart.index'));

        $this->assertSame(0, $variant->fresh()->stock_quantity);
        $this->assertSame(1, Order::count());
    }

    public function test_repeated_order_cancellation_does_not_restore_inventory_twice(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, , $variant] = $this->catalog(stock: 0);
        $order = $this->order($customer, ['payment_method' => 'cod']);
        $order->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price' => 100000]);

        $this->actingAs($customer)->patch(route('my-orders.cancel', $order->order_code))->assertRedirect();
        $this->actingAs($customer)->patch(route('my-orders.cancel', $order->order_code))->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(2, $variant->fresh()->stock_quantity);
    }

    public function test_product_with_order_history_is_archived_instead_of_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        [, $product, $variant] = $this->catalog();
        $order = $this->order($admin);
        $order->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 100000]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertSessionHas('warning');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'is_active' => false]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_variant_id' => $variant->id]);
    }

    public function test_sku_is_normalized_before_unique_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Thức ăn', 'slug' => 'thuc-an', 'is_active' => true]);
        ProductVariant::create([
            'product_id' => Product::create([
                'category_id' => $category->id, 'name' => 'Cũ', 'slug' => 'cu',
                'target_species' => 'all', 'target_age' => 'all', 'is_active' => true,
            ])->id,
            'sku' => 'ABC-01', 'variant_name' => 'Cũ', 'price' => 10000, 'stock_quantity' => 1, 'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id, 'name' => 'Mới', 'target_species' => 'all', 'target_age' => 'all',
            'is_active' => 1, 'variants' => [[
                'variant_name' => 'Mới', 'sku' => '  abc-01  ', 'price' => 20000, 'stock_quantity' => 2,
            ]],
        ]);

        $response->assertSessionHasErrors('variants.0.sku');
        $this->assertDatabaseMissing('products', ['slug' => 'moi']);
    }

    public function test_omitted_variant_with_order_history_is_archived(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        [$category, $product, $historical] = $this->catalog();
        $kept = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'KEEP-'.uniqid(), 'variant_name' => 'Giữ lại',
            'price' => 120000, 'stock_quantity' => 5, 'is_active' => true,
        ]);
        $order = $this->order($admin);
        $order->items()->create(['product_variant_id' => $historical->id, 'quantity' => 1, 'unit_price' => 100000]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id, 'name' => $product->name, 'target_species' => 'all',
            'target_age' => 'all', 'is_active' => 1, 'variants' => [[
                'id' => $kept->id, 'variant_name' => $kept->variant_name, 'sku' => $kept->sku,
                'price' => $kept->price, 'stock_quantity' => $kept->stock_quantity,
            ]],
        ])->assertSessionHas('warning');

        $this->assertDatabaseHas('product_variants', ['id' => $historical->id, 'is_active' => false]);
        $this->assertDatabaseHas('order_items', ['product_variant_id' => $historical->id]);
    }

    public function test_spa_vietqr_booking_stays_unpaid_until_staff_reconciles(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        User::factory()->spaStaff()->create(['is_active' => true]);
        $pet = Pet::create([
            'user_id' => $customer->id, 'name' => 'Mochi', 'species' => 'dog', 'breed' => 'Corgi',
            'age_months' => 12, 'weight_kg' => 8, 'virtual_pet_type' => 'corgi_dog', 'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Tắm', 'slug' => 'tam', 'duration_minutes' => 60, 'is_active' => true]);
        SpaServicePrice::create(['spa_service_id' => $service->id, 'min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]);

        $this->actingAs($customer)->post(route('spa.store'), [
            'pet_id' => $pet->id, 'spa_service_id' => $service->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'), 'time_slot' => '10:00', 'payment_method' => 'vietqr',
        ])->assertRedirect();

        $appointment = Appointment::firstOrFail();
        $this->assertSame('unpaid', $appointment->payment_status);
        $this->assertSame('vietqr', $appointment->payment_method);

        $this->actingAs($customer)->post(route('spa.vietqr.confirm', $appointment->booking_code))->assertRedirect();
        $this->assertSame('unpaid', $appointment->fresh()->payment_status);
        $this->assertNotNull($appointment->fresh()->payment_claimed_at);
    }

    public function test_order_vietqr_customer_claim_does_not_mark_order_paid(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($customer, ['payment_method' => 'vietqr']);

        $this->actingAs($customer)
            ->post(route('checkout.vietqr.confirm', $order->order_code))
            ->assertRedirect(route('checkout.complete', $order->order_code));

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNotNull($order->payment_claimed_at);
    }

    public function test_vnpay_ipn_is_session_independent_and_expiration_is_idempotent(): void
    {
        config(['services.vnpay.hash_secret' => 'test-secret']);
        $customer = User::factory()->create();
        [, , $variant] = $this->catalog(stock: 2);
        $voucher = Voucher::create([
            'code' => 'SAVE10', 'discount_type' => 'fixed', 'discount_value' => 10000,
            'min_order_amount' => 0, 'usage_limit' => 10, 'used_count' => 1, 'expires_at' => now()->addDay(),
        ]);
        $expired = $this->order($customer, [
            'voucher_id' => $voucher->id, 'payment_method' => 'vnpay', 'payment_expires_at' => now()->subMinute(),
        ]);
        $expired->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price' => 100000]);
        $lifecycle = app(OrderLifecycleService::class);

        $this->assertTrue($lifecycle->expireVnpay($expired));
        $this->assertFalse($lifecycle->expireVnpay($expired));
        $this->assertSame(4, $variant->fresh()->stock_quantity);
        $this->assertSame(0, $voucher->fresh()->used_count);

        $payable = $this->order($customer, ['order_code' => 'PS-IPN-1', 'payment_method' => 'vnpay']);
        $params = [
            'vnp_Amount' => (int) $payable->total_amount * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionNo' => 'TXN-100',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $payable->order_code,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', app(VnpayPaymentService::class)->buildQuery($params), 'test-secret');

        $this->getJson(route('payments.vnpay.ipn', $params))
            ->assertOk()->assertJson(['RspCode' => '00']);
        $this->assertDatabaseHas('orders', [
            'id' => $payable->id, 'payment_status' => 'paid', 'order_status' => 'confirmed',
            'payment_transaction_ref' => 'TXN-100',
        ]);
    }

    public function test_vnpay_rejects_bad_signature_wrong_amount_and_transaction_replay(): void
    {
        config(['services.vnpay.hash_secret' => 'test-secret']);
        $customer = User::factory()->create();
        $first = $this->order($customer, ['order_code' => 'PS-IPN-A', 'payment_method' => 'vnpay']);
        $second = $this->order($customer, ['order_code' => 'PS-IPN-B', 'payment_method' => 'vnpay']);

        $this->getJson(route('payments.vnpay.ipn', [
            'vnp_TxnRef' => $first->order_code,
            'vnp_Amount' => (int) $first->total_amount * 100,
            'vnp_SecureHash' => 'invalid',
        ]))->assertOk()->assertJson(['RspCode' => '97']);
        $this->assertSame('unpaid', $first->fresh()->payment_status);

        $this->getJson(route('payments.vnpay.ipn', $this->signedVnpayParams($first, 'TXN-WRONG', (int) $first->total_amount * 100 + 100)))
            ->assertOk()->assertJson(['RspCode' => '04']);
        $this->assertSame('unpaid', $first->fresh()->payment_status);

        $this->getJson(route('payments.vnpay.ipn', $this->signedVnpayParams($first, 'TXN-REPLAY')))
            ->assertOk()->assertJson(['RspCode' => '00']);
        $this->getJson(route('payments.vnpay.ipn', $this->signedVnpayParams($second, 'TXN-REPLAY')))
            ->assertOk()->assertJson(['RspCode' => '02']);
        $this->assertSame('unpaid', $second->fresh()->payment_status);
    }

    public function test_customers_cannot_read_each_others_orders_or_appointments(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($owner);
        $pet = Pet::create([
            'user_id' => $owner->id, 'name' => 'Bé', 'species' => 'dog', 'breed' => 'Corgi',
            'age_months' => 12, 'weight_kg' => 8, 'virtual_pet_type' => 'corgi_dog', 'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Tắm', 'slug' => 'auth-tam', 'duration_minutes' => 60, 'is_active' => true]);
        $appointment = $this->appointment($owner, $pet, $service);

        $this->actingAs($other)->get(route('my-orders.show', $order->order_code))->assertNotFound();
        $this->actingAs($other)->get(route('spa.confirmation', $appointment->booking_code))->assertNotFound();
    }

    public function test_staff_cannot_access_admin_only_product_routes_and_inactive_accounts_are_logged_out(): void
    {
        $spaStaff = User::factory()->spaStaff()->create(['is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $this->actingAs($spaStaff)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.products.index'))->assertForbidden();

        $inactive = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        $this->actingAs($inactive)->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_assignment_rejects_overlapping_service_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->spaStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = Pet::create([
            'user_id' => $customer->id, 'name' => 'Bé', 'species' => 'cat', 'breed' => 'Mèo',
            'age_months' => 12, 'weight_kg' => 4, 'virtual_pet_type' => 'british_shorthair_cat', 'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Grooming', 'slug' => 'grooming', 'duration_minutes' => 90, 'is_active' => true]);
        $date = today()->addDay()->format('Y-m-d');
        $first = $this->appointment($customer, $pet, $service, ['booking_code' => 'SPA-FIRST', 'appointment_date' => $date, 'time_slot' => '10:00', 'staff_id' => $staff->id]);
        $second = $this->appointment($customer, $pet, $service, ['booking_code' => 'SPA-SECOND', 'appointment_date' => $date, 'time_slot' => '11:00']);

        $this->actingAs($admin)
            ->patch(route('admin.appointments.assign', $second), ['staff_id' => $staff->id])
            ->assertSessionHasErrors('staff_id');

        $this->assertNull($second->fresh()->staff_id);
        $this->assertSame($staff->id, $first->fresh()->staff_id);
    }

    public function test_cancelling_reconciled_spa_deposit_creates_refund_audit(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = Pet::create([
            'user_id' => $customer->id, 'name' => 'Bé', 'species' => 'dog', 'breed' => 'Corgi',
            'age_months' => 12, 'weight_kg' => 8, 'virtual_pet_type' => 'corgi_dog', 'is_active_pet' => true,
        ]);
        $service = SpaService::create(['name' => 'Tắm', 'slug' => 'tam-huy', 'duration_minutes' => 60, 'is_active' => true]);
        $appointment = $this->appointment($customer, $pet, $service, [
            'payment_method' => 'vietqr', 'payment_status' => 'deposited', 'deposit_amount' => 60000,
        ]);

        $this->actingAs($customer)->patch(route('my-appointments.cancel', $appointment->booking_code))->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id, 'status' => 'cancelled', 'payment_status' => 'deposited', 'refund_status' => 'pending',
        ]);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $appointment->id, 'event_type' => 'refund_requested_on_cancel', 'to_status' => 'refund_pending',
        ]);
    }

    public function test_database_rejects_duplicate_review_per_user_and_product(): void
    {
        $user = User::factory()->create();
        [, $product] = $this->catalog();
        Review::create(['user_id' => $user->id, 'product_id' => $product->id, 'rating' => 5, 'is_approved' => true]);

        $this->expectException(QueryException::class);
        Review::create(['user_id' => $user->id, 'product_id' => $product->id, 'rating' => 4, 'is_approved' => true]);
    }

    private function catalog(int $stock = 10): array
    {
        $category = Category::create(['name' => 'Danh mục', 'slug' => 'danh-muc-'.uniqid(), 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Sản phẩm', 'slug' => 'san-pham-'.uniqid(),
            'target_species' => 'all', 'target_age' => 'all', 'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'SKU-'.uniqid(), 'variant_name' => 'Mặc định',
            'price' => 100000, 'stock_quantity' => $stock, 'is_active' => true,
        ]);

        return [$category, $product, $variant];
    }

    private function order(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'PS-'.uniqid(), 'user_id' => $user->id, 'receiver_name' => $user->name,
            'receiver_phone' => '0900000000', 'shipping_address' => 'TP.HCM', 'subtotal' => 200000,
            'discount_amount' => 0, 'total_amount' => 200000, 'payment_method' => 'vnpay',
            'payment_status' => 'unpaid', 'order_status' => 'pending',
        ], $overrides));
    }

    private function appointment(User $user, Pet $pet, SpaService $service, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'booking_code' => 'SPA-'.uniqid(), 'user_id' => $user->id, 'pet_id' => $pet->id,
            'spa_service_id' => $service->id, 'staff_id' => null,
            'appointment_date' => today()->addDay()->format('Y-m-d'), 'time_slot' => '10:00',
            'total_price' => 200000, 'deposit_amount' => 0, 'payment_method' => 'counter',
            'payment_status' => 'unpaid', 'status' => 'pending',
        ], $overrides));
    }

    private function signedVnpayParams(Order $order, string $transactionRef, ?int $amount = null): array
    {
        $params = [
            'vnp_Amount' => $amount ?? (int) $order->total_amount * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionNo' => $transactionRef,
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $order->order_code,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', app(VnpayPaymentService::class)->buildQuery($params), 'test-secret');

        return $params;
    }
}
