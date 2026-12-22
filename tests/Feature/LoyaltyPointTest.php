<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Pet;
use App\Models\PointTransaction;
use App\Models\SpaService;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyPointTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_order_awards_exact_loyalty_points_and_records_transaction(): void
    {
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $order = $this->createOrder($customer, [
            'order_code' => 'PS-LP-0001',
            'subtotal' => 289000,
            'discount_amount' => 30000,
            'total_amount' => 259000, // floor(259000 / 10000) = 25 điểm
            'order_status' => 'shipping',
        ]);

        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.status', $order), ['order_status' => 'completed'])
            ->assertRedirect();

        $customer->refresh();
        $this->assertSame(25, $customer->loyalty_points);

        $tx = PointTransaction::query()
            ->where('user_id', $customer->id)
            ->where('reference_type', PointTransaction::REF_ORDER)
            ->where('reference_id', $order->id)
            ->first();

        $this->assertNotNull($tx);
        $this->assertSame(PointTransaction::TYPE_EARN, $tx->type);
        $this->assertSame(25, $tx->points);
        $this->assertSame(25, $tx->balance_after);
        $this->assertStringContainsString('PS-LP-0001', $tx->description);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'loyalty.points_earned',
            'subject_type' => Order::class,
            'subject_id' => $order->id,
        ]);

        // Đơn hàng thứ hai cộng dồn chính xác
        $secondOrder = $this->createOrder($customer, [
            'order_code' => 'PS-LP-0002',
            'subtotal' => 155000,
            'discount_amount' => 0,
            'total_amount' => 155000, // +15 điểm -> 40 điểm
            'order_status' => 'shipping',
        ]);

        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.status', $secondOrder), ['order_status' => 'completed'])
            ->assertRedirect();

        $this->assertSame(40, $customer->fresh()->loyalty_points);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $customer->id,
            'reference_type' => PointTransaction::REF_ORDER,
            'reference_id' => $secondOrder->id,
            'points' => 15,
            'balance_after' => 40,
        ]);
    }

    public function test_completed_spa_appointment_awards_points_based_on_service_price(): void
    {
        $spaStaff = User::factory()->spaStaff()->create(['is_active' => true]);
        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'loyalty_points' => 12,
        ]);
        $pet = $this->createPet($customer);
        $service = $this->createSpaService();

        $appointment = Appointment::create([
            'booking_code' => 'SPA-LP-0001',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => $spaStaff->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '10:00',
            'total_price' => 385000, // floor(385000 / 10000) = 38 điểm
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'in_progress',
        ]);

        $this->actingAs($spaStaff)
            ->patch(route('admin.appointments.status', $appointment), ['status' => 'completed'])
            ->assertRedirect();

        $this->assertSame(50, $customer->fresh()->loyalty_points);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $customer->id,
            'type' => PointTransaction::TYPE_EARN,
            'points' => 38,
            'balance_after' => 50,
            'reference_type' => PointTransaction::REF_APPOINTMENT,
            'reference_id' => $appointment->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'loyalty.points_earned',
            'subject_type' => Appointment::class,
            'subject_id' => $appointment->id,
        ]);
    }

    public function test_duplicate_calls_or_reupdates_do_not_award_duplicate_points(): void
    {
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $loyaltyService = app(LoyaltyPointService::class);

        $order = $this->createOrder($customer, [
            'order_code' => 'PS-LP-DUP1',
            'total_amount' => 200000, // 20 điểm
            'order_status' => 'shipping',
        ]);

        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.status', $order), ['order_status' => 'completed'])
            ->assertRedirect();

        // Gọi lặp lại service hoặc gửi lại request completed
        $this->assertNull($loyaltyService->awardForOrder($order->fresh()));
        $this->actingAs($warehouseStaff)
            ->patch(route('admin.orders.status', $order), ['order_status' => 'completed'])
            ->assertSessionHasErrors('order_status');

        $this->assertSame(20, $customer->fresh()->loyalty_points);
        $this->assertSame(1, PointTransaction::where('reference_type', PointTransaction::REF_ORDER)->where('reference_id', $order->id)->count());

        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $appointment = Appointment::create([
            'booking_code' => 'SPA-LP-DUP1',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => $spaStaff->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '13:30',
            'total_price' => 150000, // 15 điểm
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'in_progress',
        ]);

        $this->actingAs($spaStaff)
            ->patch(route('admin.appointments.status', $appointment), ['status' => 'completed'])
            ->assertRedirect();

        $this->assertNull($loyaltyService->awardForAppointment($appointment->fresh()));
        $this->actingAs($spaStaff)
            ->patch(route('admin.appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(35, $customer->fresh()->loyalty_points);
        $this->assertSame(1, PointTransaction::where('reference_type', PointTransaction::REF_APPOINTMENT)->where('reference_id', $appointment->id)->count());

        // Ràng buộc unique ở tầng database cũng chặn ghi trùng
        $this->expectException(UniqueConstraintViolationException::class);
        PointTransaction::create([
            'user_id' => $customer->id,
            'type' => PointTransaction::TYPE_EARN,
            'points' => 20,
            'balance_after' => 55,
            'description' => 'Trùng lặp',
            'reference_type' => PointTransaction::REF_ORDER,
            'reference_id' => $order->id,
        ]);
    }

    public function test_non_completed_orders_and_appointments_do_not_award_points(): void
    {
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $loyaltyService = app(LoyaltyPointService::class);

        $shippingOrder = $this->createOrder($customer, [
            'order_code' => 'PS-LP-NC1',
            'total_amount' => 500000,
            'order_status' => 'pending',
        ]);
        $this->actingAs($warehouseStaff)->patch(route('admin.orders.status', $shippingOrder), ['order_status' => 'confirmed']);
        $this->actingAs($warehouseStaff)->patch(route('admin.orders.status', $shippingOrder), ['order_status' => 'shipping']);

        $cancelledOrder = $this->createOrder($customer, [
            'order_code' => 'PS-LP-NC2',
            'total_amount' => 400000,
            'order_status' => 'pending',
        ]);
        $this->actingAs($warehouseStaff)->patch(route('admin.orders.status', $cancelledOrder), ['order_status' => 'cancelled']);

        $this->assertNull($loyaltyService->awardForOrder($shippingOrder->fresh()));
        $this->assertNull($loyaltyService->awardForOrder($cancelledOrder->fresh()));

        $pet = $this->createPet($customer);
        $service = $this->createSpaService();
        $inProgressAppointment = Appointment::create([
            'booking_code' => 'SPA-LP-NC1',
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => $spaStaff->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '15:00',
            'total_price' => 300000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);
        $this->actingAs($spaStaff)->patch(route('admin.appointments.status', $inProgressAppointment), ['status' => 'in_progress']);
        $this->assertNull($loyaltyService->awardForAppointment($inProgressAppointment->fresh()));

        // Đơn hoàn thành nhưng dưới 10.000đ -> 0 điểm
        $tinyOrder = $this->createOrder($customer, [
            'order_code' => 'PS-LP-TINY',
            'total_amount' => 9000,
            'order_status' => 'shipping',
        ]);
        $this->actingAs($warehouseStaff)->patch(route('admin.orders.status', $tinyOrder), ['order_status' => 'completed']);

        $this->assertSame(0, $customer->fresh()->loyalty_points);
        $this->assertSame(0, PointTransaction::count());
    }

    public function test_membership_tier_thresholds_work_correctly(): void
    {
        $bronzeZero = User::factory()->make(['loyalty_points' => 0]);
        $bronzeTop = User::factory()->make(['loyalty_points' => 99]);
        $silverStart = User::factory()->make(['loyalty_points' => 100]);
        $silverTop = User::factory()->make(['loyalty_points' => 499]);
        $goldStart = User::factory()->make(['loyalty_points' => 500]);
        $goldHigh = User::factory()->make(['loyalty_points' => 1250]);

        $this->assertSame('Đồng', $bronzeZero->loyaltyTierLabel());
        $this->assertSame('Đồng', $bronzeTop->loyaltyTierLabel());
        $this->assertSame('Bạc', $silverStart->loyaltyTierLabel());
        $this->assertSame('Bạc', $silverTop->loyaltyTierLabel());
        $this->assertSame('Vàng', $goldStart->loyaltyTierLabel());
        $this->assertSame('Vàng', $goldHigh->loyaltyTierLabel());

        $progressBronze = $bronzeZero->loyaltyTierProgress();
        $this->assertSame('Bạc', $progressBronze['next_tier_label']);
        $this->assertSame(100, $progressBronze['points_to_next']);
        $this->assertSame(0, $progressBronze['progress_percent']);

        $progressSilver = $silverStart->loyaltyTierProgress();
        $this->assertSame('Vàng', $progressSilver['next_tier_label']);
        $this->assertSame(400, $progressSilver['points_to_next']);
        $this->assertSame(0, $progressSilver['progress_percent']);

        $progressGold = $goldStart->loyaltyTierProgress();
        $this->assertNull($progressGold['next_tier_label']);
        $this->assertSame(0, $progressGold['points_to_next']);
        $this->assertSame(100, $progressGold['progress_percent']);
    }

    public function test_customer_only_sees_own_points_and_history_with_pagination_and_admin_sees_column(): void
    {
        $this->get(route('my-points.index'))->assertRedirect(route('login'));

        $userA = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'loyalty_points' => 150,
        ]);
        $userB = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'loyalty_points' => 620,
        ]);

        // Tạo 12 giao dịch cho User A để kiểm tra phân trang (10/trang)
        for ($i = 1; $i <= 12; $i++) {
            $label = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            PointTransaction::create([
                'user_id' => $userA->id,
                'type' => PointTransaction::TYPE_EARN,
                'points' => 10,
                'balance_after' => $i * 10,
                'description' => "Giao dịch của User A #{$label}",
                'reference_type' => PointTransaction::REF_ORDER,
                'reference_id' => 1000 + $i,
                'created_at' => now()->subMinutes(20 - $i),
            ]);
        }

        PointTransaction::create([
            'user_id' => $userB->id,
            'type' => PointTransaction::TYPE_EARN,
            'points' => 620,
            'balance_after' => 620,
            'description' => 'Giao dịch bí mật của User B',
            'reference_type' => PointTransaction::REF_ORDER,
            'reference_id' => 9999,
            'created_at' => now(),
        ]);

        $this->actingAs($userA)
            ->get(route('my-points.index'))
            ->assertOk()
            ->assertSee('150')
            ->assertSee('Hạng Bạc')
            ->assertSee('Còn thiếu')
            ->assertSee('350 điểm')
            ->assertSee('Giao dịch của User A #12')
            ->assertDontSee('Giao dịch của User A #01')
            ->assertDontSee('Giao dịch bí mật của User B');

        $this->actingAs($userA)
            ->get(route('my-points.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Giao dịch của User A #01')
            ->assertDontSee('Giao dịch bí mật của User B');

        $this->actingAs($userA)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('150 điểm')
            ->assertSee('Hạng Bạc')
            ->assertSee(route('my-points.index'), false);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Điểm / Hạng')
            ->assertSee('150 điểm')
            ->assertSee('Bạc')
            ->assertSee('620 điểm')
            ->assertSee('Vàng');
    }

    private function createOrder(User $customer, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'PS-TEST-'.uniqid(),
            'user_id' => $customer->id,
            'receiver_name' => $customer->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_amount' => 200000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ], $overrides));
    }

    private function createPet(User $owner): Pet
    {
        return Pet::create([
            'user_id' => $owner->id,
            'name' => 'Mochi',
            'species' => 'dog',
            'breed' => 'Corgi',
            'age_months' => 14,
            'weight_kg' => 8.5,
            'is_active_pet' => true,
        ]);
    }

    private function createSpaService(): SpaService
    {
        return SpaService::create([
            'name' => 'Tắm gội & Sấy tạo kiểu',
            'slug' => 'tam-goi-say-tao-kieu-'.uniqid(),
            'duration_minutes' => 60,
            'description' => 'Dịch vụ Spa cơ bản',
            'is_active' => true,
        ]);
    }
}
