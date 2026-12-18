<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\Pet;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffDepartmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_staff_is_forbidden_from_spa_routes_and_cannot_be_assigned_to_spa(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['name' => 'Lan Anh Spa', 'is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['name' => 'Minh Tuấn Kho', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $appointment = $this->createAppointment($customer, $pet, $service, [
            'payment_method' => 'vietqr',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);
        $order = $this->createOrder($customer);

        // 1. Nhân viên Kho bị chặn 403 ở toàn bộ route Spa, Hồ sơ thú cưng và route chỉ dành cho Admin
        $this->actingAs($warehouseStaff)->get(route('admin.appointments.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->patch(route('admin.appointments.assign', $appointment), ['staff_id' => $spaStaff->id])->assertForbidden();
        $this->actingAs($warehouseStaff)->patch(route('admin.appointments.status', $appointment), ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($warehouseStaff)->patch(route('admin.appointments.reconcile-deposit', $appointment))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.pets.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.spa-services.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.vouchers.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.users.index'))->assertForbidden();

        // 2. Nhân viên Kho truy cập & thao tác được Đơn hàng + Dashboard chỉ hiển thị Đơn hàng
        $this->actingAs($warehouseStaff)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Nhân viên Kho')
            ->assertSee('Đơn hàng')
            ->assertSee($order->order_code)
            ->assertDontSee('Lịch hẹn Spa')
            ->assertDontSee('Hồ sơ thú cưng')
            ->assertDontSee(route('admin.appointments.index'), false);

        $this->actingAs($warehouseStaff)->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_code);
        $this->actingAs($warehouseStaff)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($warehouseStaff)->patch(route('admin.orders.status', $order), ['order_status' => 'confirmed'])->assertRedirect();
        $this->assertSame('confirmed', $order->fresh()->order_status);

        // 3. Nhân viên Kho không xuất hiện trong danh sách phân công Spa và bị chặn khi submit trực tiếp
        $this->actingAs($admin)->get(route('admin.appointments.index', ['date' => $appointment->appointment_date->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Lan Anh Spa')
            ->assertDontSee('Minh Tuấn Kho');

        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appointment), ['staff_id' => $warehouseStaff->id])
            ->assertSessionHasErrors('staff_id');
        $this->assertNull($appointment->fresh()->staff_id);
    }

    public function test_spa_staff_is_forbidden_from_order_routes_and_only_sees_spa_workspace(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['name' => 'Lan Anh Spa', 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $appointment = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => today()->format('Y-m-d'),
            'staff_id' => $spaStaff->id,
            'status' => 'confirmed',
        ]);
        $order = $this->createOrder($customer, ['payment_method' => 'vietqr']);

        // 1. Nhân viên Spa bị chặn 403 ở toàn bộ route Đơn hàng và route chỉ dành cho Admin
        $this->actingAs($spaStaff)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($spaStaff)->get(route('admin.orders.show', $order))->assertForbidden();
        $this->actingAs($spaStaff)->patch(route('admin.orders.status', $order), ['order_status' => 'confirmed'])->assertForbidden();
        $this->actingAs($spaStaff)->patch(route('admin.orders.reconcile-vietqr', $order))->assertForbidden();
        $this->actingAs($spaStaff)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($spaStaff)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($spaStaff)->get(route('admin.spa-services.index'))->assertForbidden();
        $this->actingAs($spaStaff)->get(route('admin.users.index'))->assertForbidden();

        // 2. Nhân viên Spa truy cập được Lịch hẹn Spa, Hồ sơ thú cưng và Dashboard chỉ hiển thị Spa
        $this->actingAs($spaStaff)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Nhân viên Spa')
            ->assertSee('Lịch hẹn Spa')
            ->assertSee($appointment->booking_code)
            ->assertDontSee('Đơn hàng mới chờ xử lý')
            ->assertDontSee(route('admin.orders.index'), false);

        $this->actingAs($spaStaff)->get(route('admin.appointments.index', ['date' => today()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee($appointment->booking_code);
        $this->actingAs($spaStaff)->get(route('admin.pets.index'))->assertOk()->assertSee($pet->name);
        $this->actingAs($spaStaff)->patch(route('admin.appointments.status', $appointment), ['status' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $appointment->fresh()->status);

        // 3. Admin vẫn giữ toàn quyền ở cả Đơn hàng, Lịch hẹn Spa và phân công Nhân viên Spa
        $unassignedAppointment = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '14:00',
        ]);
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.appointments.index'))->assertOk();
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $unassignedAppointment), ['staff_id' => $spaStaff->id])
            ->assertRedirect();
        $this->assertSame($spaStaff->id, $unassignedAppointment->fresh()->staff_id);
    }

    public function test_unassigned_staff_without_department_is_blocked_and_admin_can_assign_departments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $unassignedStaff = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'staff_department' => null,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $appointment = $this->createAppointment($customer, $pet, $service);
        $order = $this->createOrder($customer);

        $this->actingAs($unassignedStaff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($unassignedStaff)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($unassignedStaff)->get(route('admin.appointments.index'))->assertForbidden();
        $this->actingAs($unassignedStaff)->get(route('admin.pets.index'))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appointment), ['staff_id' => $unassignedStaff->id])
            ->assertSessionHasErrors('staff_id');

        // Admin gán bộ phận Kho -> vào được Đơn hàng, vẫn bị chặn ở Spa
        $this->actingAs($admin)->patch(route('admin.users.role', $unassignedStaff), ['role' => 'staff_warehouse'])->assertRedirect();
        $this->assertSame(User::ROLE_STAFF, $unassignedStaff->fresh()->role);
        $this->assertSame(User::DEPARTMENT_WAREHOUSE, $unassignedStaff->fresh()->staff_department);
        $this->actingAs($unassignedStaff->fresh())->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_code);
        $this->actingAs($unassignedStaff->fresh())->get(route('admin.appointments.index'))->assertForbidden();

        // Admin chuyển sang bộ phận Spa -> vào được Spa, bị chặn ở Đơn hàng
        $this->actingAs($admin)->patch(route('admin.users.role', $unassignedStaff), ['role' => 'staff_spa'])->assertRedirect();
        $this->assertSame(User::DEPARTMENT_SPA, $unassignedStaff->fresh()->staff_department);
        $this->actingAs($unassignedStaff->fresh())->get(route('admin.appointments.index'))->assertOk();
        $this->actingAs($unassignedStaff->fresh())->get(route('admin.orders.index'))->assertForbidden();

        // Gửi role=staff nhưng thiếu staff_department -> bị từ chối
        $this->actingAs($admin)->patch(route('admin.users.role', $unassignedStaff), ['role' => 'staff'])
            ->assertSessionHasErrors('staff_department');

        // Chuyển về customer -> xóa staff_department
        $this->actingAs($admin)->patch(route('admin.users.role', $unassignedStaff), ['role' => 'customer'])->assertRedirect();
        $this->assertSame(User::ROLE_CUSTOMER, $unassignedStaff->fresh()->role);
        $this->assertNull($unassignedStaff->fresh()->staff_department);
    }

    public function test_warehouse_staff_does_not_increase_spa_slot_capacity(): void
    {
        User::factory()->spaStaff()->create(['is_active' => true]);
        User::factory()->warehouseStaff()->create(['is_active' => true]);
        User::factory()->warehouseStaff()->create(['is_active' => true]);

        $c1 = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $c2 = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet1 = $this->createPet($c1, ['name' => 'Pet1']);
        $pet2 = $this->createPet($c2, ['name' => 'Pet2']);
        $service = $this->createSpaService();
        $date = today()->addDay()->format('Y-m-d');

        // Chỉ có 1 nhân viên Spa nên sức chứa mỗi khung giờ = 1
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id,
            'spa_service_id' => $service->id,
            'appointment_date' => $date,
            'time_slot' => '10:00',
            'payment_method' => 'counter',
        ])->assertRedirect();

        $this->actingAs($c2)->post(route('spa.store'), [
            'pet_id' => $pet2->id,
            'spa_service_id' => $service->id,
            'appointment_date' => $date,
            'time_slot' => '10:00',
            'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');
    }

    public function test_database_seeder_and_migration_assign_departments_and_never_assign_warehouse_staff_to_spa(): void
    {
        $this->seed(DatabaseSeeder::class);

        $spaAccount = User::where('email', 'staff1@petstation.vn')->firstOrFail();
        $warehouseAccount = User::where('email', 'staff2@petstation.vn')->firstOrFail();

        $this->assertSame(User::ROLE_STAFF, $spaAccount->role);
        $this->assertSame(User::DEPARTMENT_SPA, $spaAccount->staff_department);
        $this->assertSame(User::ROLE_STAFF, $warehouseAccount->role);
        $this->assertSame(User::DEPARTMENT_WAREHOUSE, $warehouseAccount->staff_department);

        // Không có bất kỳ lịch hẹn Spa nào được phân cho Nhân viên Kho
        $this->assertSame(0, Appointment::where('staff_id', $warehouseAccount->id)->count());
        $this->assertGreaterThan(0, Appointment::where('staff_id', $spaAccount->id)->count());

        // Mô phỏng dữ liệu cũ trên Render (staff_department = null và lịch pending gán nhầm cho nhân viên kho) rồi chạy lại migration
        DB::table('users')->whereIn('id', [$spaAccount->id, $warehouseAccount->id])->update(['staff_department' => null]);
        $pet = Pet::firstOrFail();
        $service = SpaService::firstOrFail();
        $misassignedPending = $this->createAppointment($spaAccount, $pet, $service, [
            'staff_id' => $warehouseAccount->id,
            'status' => 'pending',
        ]);

        $migration = require database_path('migrations/2026_12_18_000001_add_staff_department_to_users_table.php');
        $migration->up();

        $this->assertSame(User::DEPARTMENT_SPA, $spaAccount->fresh()->staff_department);
        $this->assertSame(User::DEPARTMENT_WAREHOUSE, $warehouseAccount->fresh()->staff_department);
        $this->assertNull($misassignedPending->fresh()->staff_id);
    }

    private function createPet(User $owner, array $overrides = []): Pet
    {
        return Pet::create(array_merge([
            'user_id' => $owner->id,
            'name' => 'Mochi',
            'species' => 'dog',
            'breed' => 'Corgi',
            'age_months' => 12,
            'weight_kg' => 8.0,
            'virtual_pet_type' => 'corgi',
            'is_active_pet' => true,
        ], $overrides));
    }

    private function createSpaService(): SpaService
    {
        $service = SpaService::create([
            'name' => 'Tắm Spa '.uniqid(),
            'slug' => 'tam-spa-'.uniqid(),
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        SpaServicePrice::create([
            'spa_service_id' => $service->id,
            'min_weight_kg' => 0,
            'max_weight_kg' => 30,
            'price' => 200000,
        ]);

        return $service;
    }

    private function createAppointment(User $customer, Pet $pet, SpaService $service, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'booking_code' => 'SPA-'.strtoupper(uniqid()),
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => null,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '10:00',
            'total_price' => 200000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ], $overrides));
    }

    private function createOrder(User $customer, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'PS-'.strtoupper(uniqid()),
            'user_id' => $customer->id,
            'receiver_name' => $customer->name,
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
}
