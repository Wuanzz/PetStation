<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SpaService;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\OrderLifecycleService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BackendRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(): ProductVariant
    {
        $c = Category::create(['name' => 'Food', 'slug' => 'food', 'is_active' => true]);
        $p = Product::create(['category_id' => $c->id, 'name' => 'Food', 'slug' => 'food-item', 'is_active' => true]);

        return $p->variants()->create(['sku' => 'FOOD', 'variant_name' => 'Bag', 'price' => 400000, 'stock_quantity' => 10]);
    }

    private function form(string $method = 'cod'): array
    {
        return ['receiver_name' => 'Customer', 'receiver_phone' => '0901234567',
            'shipping_address' => 'Local address', 'payment_method' => $method];
    }

    private function quote(ProductVariant $v, int $quantity = 1): void
    {
        $this->withSession(['cart' => [$v->id => ['quantity' => $quantity]]])->get(route('checkout.index'))->assertOk();
    }

    private function order(User $u, array $values = []): Order
    {
        return Order::create($values + ['order_code' => uniqid('PS'), 'user_id' => $u->id,
            'receiver_name' => 'Customer', 'receiver_phone' => '0901234567', 'shipping_address' => 'Address',
            'subtotal' => 400000, 'total_amount' => 400000, 'payment_method' => 'vietqr',
            'payment_status' => 'unpaid', 'order_status' => 'pending']);
    }

    private function spa(User $u): array
    {
        $pet = $u->pets()->create(['name' => 'Kit', 'species' => 'cat', 'weight_kg' => 5]);
        $service = SpaService::create(['name' => 'Groom', 'slug' => uniqid('groom'), 'duration_minutes' => 120, 'is_active' => true]);
        $service->prices()->create(['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 200000]);
        $data = ['pet_id' => $pet->id, 'spa_service_id' => $service->id, 'appointment_date' => today()->addDay()->toDateString(),
            'time_slot' => '08:30', 'payment_method' => 'vietqr'];

        return [$pet, $service, $data];
    }

    public function test_online_unpaid_order_cannot_ship_or_become_paid_by_completion(): void
    {
        $u = User::factory()->create();
        foreach (['vietqr', 'vnpay'] as $method) {
            $o = $this->order($u, ['payment_method' => $method, 'order_status' => 'confirmed']);
            try {
                app(OrderLifecycleService::class)->transition($o, 'shipping');
                $this->fail('Shipping accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('payment_status', $e->errors());
            }
            $this->assertSame('unpaid', $o->fresh()->payment_status);
        }
        $cod = $this->order($u, ['payment_method' => 'cod', 'order_status' => 'shipping']);
        $this->assertSame('paid', app(OrderLifecycleService::class)->transition($cod, 'completed')->payment_status);
    }

    public function test_expired_voucher_stops_checkout_without_consuming_inventory(): void
    {
        $u = User::factory()->create();
        $v = $this->catalog();
        $voucher = Voucher::create(['code' => 'FREE', 'discount_type' => 'fixed', 'discount_value' => 400000,
            'usage_limit' => 10, 'expires_at' => now()->addDay()]);
        $this->actingAs($u)->withSession(['applied_voucher' => ['id' => $voucher->id]]);
        $this->quote($v);
        $voucher->update(['expires_at' => now()->subMinute()]);
        $this->post(route('checkout.store'), $this->form())->assertRedirect(route('checkout.index'))->assertSessionHasErrors('voucher');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $v->fresh()->stock_quantity);
    }

    public function test_quantity_price_and_shipping_changes_require_reconfirmation(): void
    {
        $u = User::factory()->create();
        $v = $this->catalog();
        $this->actingAs($u);
        $this->quote($v, 2);
        $v->update(['stock_quantity' => 1]);
        $this->post(route('checkout.store'), $this->form())->assertRedirect(route('checkout.index'))->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->quote($v);
        $v->update(['price' => 150000]);
        $this->post(route('checkout.store'), $this->form())->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->quote($v);
        $this->post(route('checkout.store'), $this->form())->assertSessionHasNoErrors();
        $this->assertSame(180000, (int) Order::firstOrFail()->total_amount);
    }

    public function test_free_orders_skip_gateway_configuration_for_all_methods(): void
    {
        $u = User::factory()->create();
        $v = $this->catalog();
        $this->actingAs($u);
        $voucher = Voucher::create(['code' => 'FREE', 'discount_type' => 'fixed', 'discount_value' => 400000,
            'usage_limit' => 10, 'expires_at' => now()->addDay()]);
        config(['services.vnpay.hash_secret' => '', 'services.vnpay.tmn_code' => '']);
        foreach (['vietqr', 'vnpay', 'cod'] as $method) {
            $this->withSession(['applied_voucher' => ['id' => $voucher->id]]);
            $this->quote($v);
            $this->post(route('checkout.store'), $this->form($method))->assertSessionHasNoErrors();
            $o = Order::latest('id')->firstOrFail();
            $this->assertSame('paid', $o->payment_status);
            $this->assertFalse($o->can_confirm_vietqr);
        }
    }

    public function test_account_delete_preserves_transactions_and_blocks_live_work(): void
    {
        $u = User::factory()->create();
        $o = $this->order($u);
        $this->actingAs($u)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'account');
        $this->assertNotSoftDeleted($u);
        $o->update(['order_status' => 'completed', 'payment_status' => 'paid']);
        $this->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSoftDeleted($u);
        $this->assertNotNull($o->fresh()->user);
    }

    public function test_pet_delete_blocks_live_booking_and_preserves_past_booking(): void
    {
        $u = User::factory()->create();
        [$pet, $s, $data] = $this->spa($u);
        $a = Appointment::create($data + ['booking_code' => 'SPA1', 'user_id' => $u->id,
            'total_price' => 200000, 'status' => 'pending']);
        $this->actingAs($u)->delete(route('my-pets.destroy', $pet))->assertSessionHasErrors('pet');
        $a->update(['status' => 'cancelled']);
        $this->delete(route('my-pets.destroy', $pet))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($pet);
        $this->assertNotNull($a->fresh()->pet);
    }

    public function test_paid_cancellation_requires_explicit_admin_refund_confirmation(): void
    {
        $u = User::factory()->create();
        $o = $this->order($u, ['payment_status' => 'paid']);
        app(OrderLifecycleService::class)->transition($o, 'cancelled');
        $this->assertSame('pending', $o->fresh()->refund_status);
        $this->assertSame('paid', $o->fresh()->payment_status);
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->patch(route('admin.orders.confirm-refund', $o))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.orders.confirm-refund', $o))->assertSessionHasNoErrors();
        $this->assertSame('refunded', $o->fresh()->payment_status);
        $this->assertSame($admin->id, $o->fresh()->refund_confirmed_by);
        $this->patch(route('admin.orders.confirm-refund', $o))->assertSessionHasErrors('refund_status');
    }

    public function test_spa_capacity_uses_duration_pet_conflicts_and_real_staff(): void
    {
        $u = User::factory()->create();
        [$pet, $s, $data] = $this->spa($u);
        $this->actingAs($u)->post(route('spa.store'), $data)->assertSessionHasErrors('time_slot');
        User::factory()->create(['role' => 'staff']);
        $this->post(route('spa.store'), $data)->assertSessionHasNoErrors();
        $s->update(['duration_minutes' => 30]);
        $a = Appointment::firstOrFail();
        $this->assertSame(120, $a->duration_minutes);
        $this->getJson(route('spa.availability', $data))->assertOk()->assertJsonPath('slots.1.full', true);
        $this->post(route('spa.store'), array_replace($data, ['time_slot' => '10:00']))->assertSessionHasErrors('time_slot');
        $this->post(route('spa.store'), array_replace($data, ['time_slot' => '11:30']))->assertSessionHasNoErrors();
    }

    public function test_vietqr_claims_reject_terminal_or_already_paid_records(): void
    {
        $u = User::factory()->create();
        $o = $this->order($u, ['order_status' => 'cancelled']);
        $this->actingAs($u)->post(route('checkout.vietqr.confirm', $o->order_code))->assertSessionHasErrors('payment_status');
        $this->assertNull($o->fresh()->payment_claimed_at);
        [$pet, $s, $data] = $this->spa($u);
        $a = Appointment::create($data + ['booking_code' => 'CLAIM', 'user_id' => $u->id,
            'deposit_amount' => 60000, 'total_price' => 200000, 'status' => 'cancelled']);
        $this->post(route('spa.vietqr.confirm', $a->booking_code))->assertSessionHasErrors('payment_status');
        $this->assertNull($a->fresh()->payment_claimed_at);
    }

    public function test_stale_order_cancellation_checks_locked_state(): void
    {
        $u = User::factory()->create();
        $o = $this->order($u);
        Order::whereKey($o->id)->update(['order_status' => 'confirmed']);
        $this->expectException(ValidationException::class);
        app(OrderLifecycleService::class)->transition($o, 'cancelled', true);
    }

    public function test_recommendations_allow_unknown_age_and_price_filter_allows_only_max(): void
    {
        $u = User::factory()->create();
        $this->spa($u);
        $this->actingAs($u)->get('/shop?recommended=1')->assertOk();
        $this->get('/shop?max_price=500000')->assertOk();
        $this->get('/shop?min_price=&max_price=500000')->assertOk();
    }

    public function test_sitemap_urls_and_legacy_category_ids_open_successfully(): void
    {
        $v = $this->catalog();
        $this->get('/shop?category='.$v->product->category_id)->assertOk()->assertViewHas('currentCategory');
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        foreach ($xml->url as $url) {
            $this->get((string) $url->loc)->assertOk();
        }
    }

    public function test_inventory_edit_preserves_sales_and_archived_variant_state(): void
    {
        $v = $this->catalog();
        $p = $v->product;
        $v->update(['is_active' => false]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.products.edit', $p))->assertOk();
        $v->decrement('stock_quantity', 2);
        $payload = ['category_id' => $p->category_id, 'name' => 'Renamed', 'target_species' => 'all', 'target_age' => 'all',
            'is_active' => 1, 'variants' => [['id' => $v->id, 'sku' => $v->sku, 'variant_name' => 'Bag', 'price' => 400000, 'stock_quantity' => 10]]];
        $this->put(route('admin.products.update', $p), $payload)->assertSessionHasNoErrors();
        $this->assertSame(8, $v->fresh()->stock_quantity);
        $this->assertFalse($v->fresh()->is_active);
        $payload['variants'][0]['stock_quantity'] = 11;
        $this->put(route('admin.products.update', $p), $payload)->assertSessionHasErrors('stock_quantity');
    }

    public function test_invalid_phone_is_rejected_and_profile_accepts_contacts(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('checkout.store'), array_replace($this->form(), ['receiver_phone' => '........']))->assertSessionHasErrors('receiver_phone');
        $this->patch('/profile', ['name' => $u->name, 'email' => $u->email, 'phone' => '0901234567', 'address' => 'Address'])->assertSessionHasNoErrors();
        $this->assertSame('0901234567', $u->fresh()->phone);
    }

    public function test_transaction_reference_is_unique_at_database_level(): void
    {
        $u = User::factory()->create();
        $this->order($u, ['payment_transaction_ref' => 'TX-ONE']);
        $this->expectException(QueryException::class);
        $this->order($u, ['payment_transaction_ref' => 'TX-ONE']);
    }

    public function test_spa_completion_and_cash_reconciliation_are_separate_actions(): void
    {
        $u = User::factory()->create();
        [$pet, $s, $data] = $this->spa($u);
        $staff = User::factory()->create(['role' => 'staff']);
        $a = Appointment::create($data + ['booking_code' => 'BALANCE', 'user_id' => $u->id,
            'staff_id' => $staff->id, 'total_price' => 200000, 'status' => 'in_progress']);
        $this->actingAs($staff)->patch(route('admin.appointments.assign', $a), ['staff_id' => null])->assertSessionHasErrors('staff_id');
        $this->assertSame($staff->id, $a->fresh()->staff_id);
        $this->patch(route('admin.appointments.status', $a), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $a->fresh()->payment_status);
        $this->patch(route('admin.appointments.confirm-payment', $a))->assertSessionHasNoErrors();
        $this->assertSame('paid', $a->fresh()->payment_status);
        $this->assertSame(1, $a->paymentEvents()->where('event_type', 'balance_reconciled')->count());
        $this->patch(route('admin.appointments.confirm-payment', $a))->assertSessionHasErrors('payment_status');
    }

    public function test_staff_cannot_be_disabled_or_demoted_while_assigned(): void
    {
        $u = User::factory()->create();
        [$pet, $s, $data] = $this->spa($u);
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        Appointment::create($data + ['booking_code' => 'ASSIGNED', 'user_id' => $u->id,
            'staff_id' => $staff->id, 'total_price' => 200000, 'status' => 'confirmed']);
        $this->actingAs($admin)->patch(route('admin.users.role', $staff), ['role' => 'customer'])->assertSessionHasErrors('staff_id');
        $this->patch(route('admin.users.active', $staff))->assertSessionHasErrors('staff_id');
        $this->assertSame('staff', $staff->fresh()->role);
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_cart_limit_and_free_shipping_message_are_consistent(): void
    {
        $v = $this->catalog();
        $v->update(['stock_quantity' => 2000]);
        $this->withSession(['cart' => [$v->id => ['quantity' => 999]]])
            ->post(route('cart.add'), ['product_variant_id' => $v->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertSame(999, session('cart.'.$v->id.'.quantity'));
        $v->update(['price' => 0]);
        $this->withSession(['cart' => [$v->id => ['quantity' => 1]]]);
        $details = app(CartService::class)->details();
        $this->assertSame(0, $details['shipping_fee']);
        $this->assertSame(0, $details['remaining_for_free_shipping']);
    }

    public function test_sorting_ignores_archived_prices(): void
    {
        $v = $this->catalog();
        $p = Product::create(['category_id' => $v->product->category_id, 'name' => 'Second', 'slug' => 'second', 'is_active' => true]);
        $p->variants()->create(['sku' => 'ACTIVE', 'variant_name' => 'Bag', 'price' => 500000, 'stock_quantity' => 5]);
        $p->variants()->create(['sku' => 'HIDDEN', 'variant_name' => 'Old', 'price' => 1, 'stock_quantity' => 5, 'is_active' => false]);
        $this->get('/shop?sort=price_asc')->assertOk()->assertViewHas('products', fn ($products) => $products->first()->id === $v->product_id);
    }
}
