<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\Order;
use App\Models\Pet;
use App\Models\Product;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_logs_page_and_see_sidebar_link(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Nhật ký Logs')
            ->assertSee('Nhật ký kiểm toán (Audit Logs)')
            ->assertSee(route('admin.logs.index'), false);

        foreach ([$spaStaff, $warehouseStaff] as $staffUser) {
            $this->actingAs($staffUser)
                ->get(route('admin.logs.index'))
                ->assertForbidden();

            $this->actingAs($staffUser)
                ->get(route('admin.dashboard'))
                ->assertOk()
                ->assertDontSee('Nhật ký Logs')
                ->assertDontSee(route('admin.logs.index'), false);
        }

        $this->actingAs($customer)
            ->get(route('admin.logs.index'))
            ->assertForbidden();
    }

    public function test_user_role_and_status_updates_create_activity_logs(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Boss', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $target = User::factory()->create(['name' => 'Nguyễn Văn A', 'role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $target), ['role' => 'staff_spa'])
            ->assertRedirect();

        $roleLog = ActivityLog::where('action', 'user.role_updated')->first();
        $this->assertNotNull($roleLog);
        $this->assertSame($admin->id, $roleLog->user_id);
        $this->assertSame('Admin Boss', $roleLog->actor_name);
        $this->assertSame('admin', $roleLog->actor_role);
        $this->assertSame(User::class, $roleLog->subject_type);
        $this->assertSame($target->id, $roleLog->subject_id);
        $this->assertStringContainsString('Nguyễn Văn A', $roleLog->description);
        $this->assertSame('customer', $roleLog->properties['old']['role'] ?? null);
        $this->assertSame('staff', $roleLog->properties['new']['role'] ?? null);
        $this->assertSame('spa', $roleLog->properties['new']['staff_department'] ?? null);

        $this->actingAs($admin)
            ->patch(route('admin.users.active', $target))
            ->assertRedirect();

        $toggleLog = ActivityLog::where('action', 'user.status_toggled')->first();
        $this->assertNotNull($toggleLog);
        $this->assertSame($admin->id, $toggleLog->user_id);
        $this->assertTrue($toggleLog->properties['old']['is_active'] ?? false);
        $this->assertFalse($toggleLog->properties['new']['is_active'] ?? true);
    }

    public function test_appointment_staff_assignment_and_status_update_create_activity_logs(): void
    {
        $admin = User::factory()->create(['name' => 'Quản trị Spa', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['name' => 'Lan Anh Spa', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $appointment = Appointment::create([
            'booking_code' => 'SPA-20261221-0001',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => null,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '09:00',
            'total_price' => 250000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.appointments.assign', $appointment), ['staff_id' => $spaStaff->id])
            ->assertRedirect();

        $assignLog = ActivityLog::where('action', 'appointment.staff_assigned')->first();
        $this->assertNotNull($assignLog);
        $this->assertSame($admin->id, $assignLog->user_id);
        $this->assertSame(Appointment::class, $assignLog->subject_type);
        $this->assertSame($appointment->id, $assignLog->subject_id);
        $this->assertStringContainsString('Lan Anh Spa', $assignLog->description);
        $this->assertStringContainsString('SPA-20261221-0001', $assignLog->description);
        $this->assertSame($spaStaff->id, $assignLog->properties['new']['staff_id'] ?? null);

        $this->actingAs($spaStaff)
            ->patch(route('admin.appointments.status', $appointment), ['status' => 'confirmed'])
            ->assertRedirect();

        $statusLog = ActivityLog::where('action', 'appointment.status_updated')->first();
        $this->assertNotNull($statusLog);
        $this->assertSame($spaStaff->id, $statusLog->user_id);
        $this->assertSame('Lan Anh Spa', $statusLog->actor_name);
        $this->assertSame('staff_spa', $statusLog->actor_role);
        $this->assertSame('pending', $statusLog->properties['old']['status'] ?? null);
        $this->assertSame('confirmed', $statusLog->properties['new']['status'] ?? null);
    }

    public function test_order_status_update_manual_reconcile_and_sepay_webhook_create_activity_logs(): void
    {
        $warehouseStaff = User::factory()->warehouseStaff()->create(['name' => 'Minh Tuấn Kho', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $order = Order::create([
            'order_code' => 'PS-20261221-1001',
            'user_id' => $customer->id,
            'receiver_name' => $customer->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 300000,
            'discount_amount' => 0,
            'total_amount' => 300000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.status', $order), ['order_status' => 'confirmed'])
            ->assertRedirect();

        $orderLog = ActivityLog::where('action', 'order.status_updated')->first();
        $this->assertNotNull($orderLog);
        $this->assertSame($warehouseStaff->id, $orderLog->user_id);
        $this->assertSame('Minh Tuấn Kho', $orderLog->actor_name);
        $this->assertSame('staff_warehouse', $orderLog->actor_role);
        $this->assertSame(Order::class, $orderLog->subject_type);
        $this->assertSame($order->id, $orderLog->subject_id);
        $this->assertSame('pending', $orderLog->properties['old']['order_status'] ?? null);
        $this->assertSame('confirmed', $orderLog->properties['new']['order_status'] ?? null);

        $vietqrOrder = Order::create([
            'order_code' => 'PS-20261221-1002',
            'user_id' => $customer->id,
            'receiver_name' => $customer->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 150000,
            'discount_amount' => 0,
            'total_amount' => 150000,
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.reconcile-vietqr', $vietqrOrder))
            ->assertRedirect();

        $manualReconcileLog = ActivityLog::where('action', 'payment.vietqr_reconciled')->first();
        $this->assertNotNull($manualReconcileLog);
        $this->assertSame($warehouseStaff->id, $manualReconcileLog->user_id);
        $this->assertSame('paid', $manualReconcileLog->properties['new']['payment_status'] ?? null);

        config([
            'services.vietqr.webhook_secret' => 'test-webhook-secret',
            'services.vietqr.webhook_provider' => 'sepay',
        ]);

        $webhookOrder = Order::create([
            'order_code' => 'PS-20261221-1003',
            'user_id' => $customer->id,
            'receiver_name' => $customer->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 220000,
            'discount_amount' => 0,
            'total_amount' => 220000,
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->postJson(route('webhooks.vietqr'), [
            'id' => 55501,
            'transferType' => 'in',
            'transferAmount' => 220000,
            'content' => 'Thanh toan PS-20261221-1003',
            'referenceCode' => 'SEPAY-55501',
        ], ['Authorization' => 'Apikey test-webhook-secret'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $webhookLog = ActivityLog::where('action', 'payment.vietqr_webhook_reconciled')->first();
        $this->assertNotNull($webhookLog);
        $this->assertNull($webhookLog->user_id);
        $this->assertSame('Hệ thống (SePay Webhook)', $webhookLog->actor_name);
        $this->assertSame('system', $webhookLog->actor_role);
        $this->assertSame($webhookOrder->id, $webhookLog->subject_id);
        $this->assertStringContainsString('PS-20261221-1003', $webhookLog->description);
    }

    public function test_catalog_and_spa_service_crud_create_activity_logs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Thức ăn cho mèo',
            'is_active' => '1',
        ])->assertRedirect();

        $category = Category::where('name', 'Thức ăn cho mèo')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'category.created',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Hạt Royal Canin',
            'target_species' => 'cat',
            'target_age' => 'adult',
            'is_active' => '1',
            'variants' => [
                [
                    'variant_name' => 'Gói 2kg',
                    'sku' => 'RC-CAT-2KG',
                    'price' => 350000,
                    'stock_quantity' => 10,
                ],
            ],
        ])->assertRedirect();

        $product = Product::where('name', 'Hạt Royal Canin')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'product.created',
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);

        $this->actingAs($admin)->post(route('admin.spa-services.store'), [
            'name' => 'Cắt tỉa tạo kiểu',
            'duration_minutes' => 90,
            'is_active' => '1',
            'prices' => [
                ['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 300000],
            ],
        ])->assertRedirect();

        $spaService = SpaService::where('name', 'Cắt tỉa tạo kiểu')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'spa_service.created',
            'subject_type' => SpaService::class,
            'subject_id' => $spaService->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.spa-services.destroy', $spaService))->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'product.deleted', 'subject_id' => $product->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'category.deleted', 'subject_id' => $category->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'spa_service.deleted', 'subject_id' => $spaService->id]);
    }

    public function test_logs_page_filters_by_keyword_action_group_and_date_and_is_read_only(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Audit', 'role' => User::ROLE_ADMIN, 'is_active' => true]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'actor_name' => 'Admin Audit',
            'actor_role' => 'admin',
            'action' => 'order.status_updated',
            'subject_type' => Order::class,
            'subject_id' => 101,
            'description' => 'Cập nhật trạng thái đơn hàng PS-FILTER-01',
            'properties' => ['old' => ['order_status' => 'pending'], 'new' => ['order_status' => 'confirmed']],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'actor_name' => 'Nhân viên cũ',
            'actor_role' => 'staff_spa',
            'action' => 'appointment.staff_assigned',
            'subject_type' => Appointment::class,
            'subject_id' => 202,
            'description' => 'Phân công lịch hẹn SPA-OLD-99',
            'properties' => null,
            'ip_address' => '127.0.0.2',
            'created_at' => now()->subDays(5),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.logs.index', [
                'q' => 'PS-FILTER-01',
                'action_group' => 'order',
                'date_from' => today()->format('Y-m-d'),
                'date_to' => today()->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('PS-FILTER-01')
            ->assertSee('Xem thay đổi')
            ->assertDontSee('SPA-OLD-99')
            ->assertDontSee('Xóa log');
    }

    public function test_activity_logger_strips_sensitive_keys_from_properties(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $log = ActivityLogger::log(
            action: 'user.role_updated',
            description: 'Kiểm tra lọc dữ liệu nhạy cảm',
            subject: $admin,
            properties: [
                'password' => 'SuperSecretPass123!',
                'webhook_secret' => 'sepay-secret-xyz',
                'api_token' => 'tok_live_987654',
                'authorization' => 'Bearer abc.def.ghi',
                'old' => [
                    'role' => 'customer',
                    'password' => 'OldPass!@#',
                    'remember_token' => 'rem-tok-111',
                ],
                'new' => [
                    'role' => 'staff',
                    'access_token' => 'acc-tok-222',
                ],
            ],
            actor: $admin,
        );

        $this->assertNotNull($log);

        $rawJson = (string) DB::table('activity_logs')->where('id', $log->id)->value('properties');

        foreach (['password', 'secret', 'token', 'authorization', 'SuperSecretPass123', 'sepay-secret-xyz', 'tok_live_987654', 'OldPass', 'rem-tok-111', 'acc-tok-222'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, strtolower($rawJson));
            $this->assertStringNotContainsString($forbidden, $rawJson);
        }

        $this->assertSame('customer', $log->properties['old']['role'] ?? null);
        $this->assertSame('staff', $log->properties['new']['role'] ?? null);
    }

    private function createPet(User $owner): Pet
    {
        return Pet::create([
            'user_id' => $owner->id,
            'name' => 'Bông',
            'species' => 'dog',
            'breed' => 'Poodle',
            'age_months' => 18,
            'weight_kg' => 5.5,
            'virtual_pet_type' => 'poodle',
            'is_active_pet' => true,
        ]);
    }

    private function createSpaService(): SpaService
    {
        $service = SpaService::create([
            'name' => 'Tắm gội cơ bản '.uniqid(),
            'slug' => 'tam-goi-co-ban-'.uniqid(),
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        SpaServicePrice::create([
            'spa_service_id' => $service->id,
            'min_weight_kg' => 0,
            'max_weight_kg' => 25,
            'price' => 250000,
        ]);

        return $service;
    }
}
