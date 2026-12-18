<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpaBookingComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // =========================================================================
    // NHÓM 1: TÍNH GIÁ TỰ ĐỘNG THEO CÂN NẶNG & ĐỒNG BỘ FRONTEND / BACKEND
    // =========================================================================

    public function test_weight_boundary_pricing_and_alpine_backend_parity(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        User::factory()->spaStaff()->create(['is_active' => true]);

        $service = $this->createSpaService([
            ['min_weight_kg' => 0, 'max_weight_kg' => 5.00, 'price' => 150000],
            ['min_weight_kg' => 5.01, 'max_weight_kg' => 15.00, 'price' => 255000],
            ['min_weight_kg' => 15.01, 'max_weight_kg' => 30.00, 'price' => 380000],
        ], ['duration_minutes' => 60]);

        $boundaryCases = [
            ['weight' => 0.00, 'expected_price' => 150000, 'formatted' => '150.000₫', 'slot' => '08:30'],
            ['weight' => 5.00, 'expected_price' => 150000, 'formatted' => '150.000₫', 'slot' => '10:00'],
            ['weight' => 5.01, 'expected_price' => 255000, 'formatted' => '255.000₫', 'slot' => '11:30'],
            ['weight' => 15.00, 'expected_price' => 255000, 'formatted' => '255.000₫', 'slot' => '13:30'],
            ['weight' => 30.00, 'expected_price' => 380000, 'formatted' => '380.000₫', 'slot' => '15:00'],
        ];

        $date = today()->addDay()->format('Y-m-d');

        // Kiểm tra cấu trúc Alpine.js trên /spa dùng đúng response availability
        $petForView = $this->createPet($customer, ['weight_kg' => 5.01, 'name' => 'ViewPet']);
        $this->actingAs($customer)
            ->get(route('spa.index'))
            ->assertOk()
            ->assertSee('data.formatted_price', false)
            ->assertSee("new Intl.NumberFormat('vi-VN').format(data.deposit_amount)", false)
            ->assertSee('Cọc 30%:', false);

        $petForView->delete();

        foreach ($boundaryCases as $index => $case) {
            $pet = $this->createPet($customer, [
                'name' => 'Pet-'.$index,
                'weight_kg' => $case['weight'],
            ]);

            $availability = $this->actingAs($customer)->getJson(route('spa.availability', [
                'pet_id' => $pet->id,
                'spa_service_id' => $service->id,
                'appointment_date' => $date,
            ]));

            $expectedDeposit = (float) round($case['expected_price'] * 0.3);

            $availability->assertOk()->assertJson([
                'price' => (float) $case['expected_price'],
                'formatted_price' => $case['formatted'],
                'deposit_amount' => $expectedDeposit,
            ]);

            $this->actingAs($customer)->post(route('spa.store'), [
                'pet_id' => $pet->id,
                'spa_service_id' => $service->id,
                'appointment_date' => $date,
                'time_slot' => $case['slot'],
                'payment_method' => 'vietqr',
            ])->assertRedirect();

            $appointment = Appointment::where('pet_id', $pet->id)->firstOrFail();
            $this->assertSame((float) $case['expected_price'], (float) $appointment->total_price);
            $this->assertSame($expectedDeposit, (float) $appointment->deposit_amount);
        }
    }

    public function test_weight_exceeding_max_or_falling_into_unconfigured_gap_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $service = $this->createSpaService([
            ['min_weight_kg' => 0, 'max_weight_kg' => 5.00, 'price' => 150000],
            ['min_weight_kg' => 10.00, 'max_weight_kg' => 25.00, 'price' => 300000],
        ]);
        $date = today()->addDay()->format('Y-m-d');

        $gapPet = $this->createPet($customer, ['name' => 'GapPet', 'weight_kg' => 7.50]);
        $heavyPet = $this->createPet($customer, ['name' => 'HeavyPet', 'weight_kg' => 32.00]);

        foreach ([$gapPet, $heavyPet] as $pet) {
            $this->actingAs($customer)->getJson(route('spa.availability', [
                'pet_id' => $pet->id,
                'spa_service_id' => $service->id,
                'appointment_date' => $date,
            ]))->assertStatus(422)->assertJsonValidationErrors('spa_service_id');

            $this->actingAs($customer)->post(route('spa.store'), [
                'pet_id' => $pet->id,
                'spa_service_id' => $service->id,
                'appointment_date' => $date,
                'time_slot' => '10:00',
                'payment_method' => 'counter',
            ])->assertSessionHasErrors('spa_service_id');
        }

        $this->assertDatabaseCount('appointments', 0);
    }

    // =========================================================================
    // NHÓM 2: SỨC CHỨA, KHUNG GIỜ, CHỒNG LẤN THỜI LƯỢNG & TRANH CHẤP ĐỒNG THỜI
    // =========================================================================

    public function test_slot_availability_marks_past_today_and_renders_status_badges(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 15, 0));

        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        User::factory()->spaStaff()->create(['is_active' => true]);
        $pet = $this->createPet($customer);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]]);

        $this->actingAs($customer)
            ->get(route('spa.index'))
            ->assertOk()
            ->assertSee('Còn trống')
            ->assertSee('Đang chọn')
            ->assertSee('Đã kín / Đã qua giờ');

        $response = $this->actingAs($customer)->getJson(route('spa.availability', [
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->format('Y-m-d'),
        ]))->assertOk();

        $slots = collect($response->json('slots'))->keyBy('time');
        $this->assertTrue($slots['08:30']['past']);
        $this->assertTrue($slots['08:30']['full']);
        $this->assertTrue($slots['10:00']['past']);
        $this->assertTrue($slots['10:00']['full']);
        $this->assertFalse($slots['11:30']['past']);
        $this->assertFalse($slots['11:30']['full']);

        // Cố tình gửi khung giờ đã qua trong hôm nay lên store() phải bị chặn
        $this->actingAs($customer)->post(route('spa.store'), [
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->format('Y-m-d'),
            'time_slot' => '10:00',
            'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');
    }

    public function test_last_slot_capacity_race_and_same_pet_duplicate_are_blocked(): void
    {
        // Không có staff Spa hoặc 1 staff Spa -> maxCapacity = 1 (khi tạo 2 staff Spa -> maxCapacity = 2; warehouse/inactive không được tính)
        User::factory()->spaStaff()->create(['is_active' => true]);
        User::factory()->spaStaff()->create(['is_active' => true]);
        User::factory()->spaStaff()->create(['is_active' => false]); // inactive không được tính vào sức chứa
        User::factory()->warehouseStaff()->create(['is_active' => true]); // nhân viên kho không được tính vào sức chứa Spa

        $c1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $c2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $c3 = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $pet1 = $this->createPet($c1, ['name' => 'Pet1']);
        $pet2 = $this->createPet($c2, ['name' => 'Pet2']);
        $pet3 = $this->createPet($c3, ['name' => 'Pet3']);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]], ['duration_minutes' => 60]);
        $date = today()->addDay()->format('Y-m-d');

        // Khách 1 đặt lúc 10:00 (còn 1 chỗ)
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertRedirect();

        // Khách 1 không thể đặt tiếp chính bé Pet1 vào cùng khung giờ dù salon còn 1 chỗ
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');

        // Khách 2 đặt chỗ cuối cùng lúc 10:00 thành công
        $this->actingAs($c2)->post(route('spa.store'), [
            'pet_id' => $pet2->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertRedirect();

        // Khách 3 cố đặt khung giờ cuối cùng vừa bị kín -> thất bại
        $this->actingAs($c3)->post(route('spa.store'), [
            'pet_id' => $pet3->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');

        $this->assertSame(2, Appointment::whereDate('appointment_date', $date)->where('time_slot', '10:00')->count());
    }

    public function test_long_duration_service_prevents_overlapping_adjacent_slots_and_same_pet(): void
    {
        // 1 staff Spa hoạt động -> maxCapacity = 1
        User::factory()->spaStaff()->create(['is_active' => true]);

        $c1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $c2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet1 = $this->createPet($c1, ['name' => 'LongPet1']);
        $pet2 = $this->createPet($c2, ['name' => 'LongPet2']);

        $longService = $this->createSpaService(
            [['min_weight_kg' => 0, 'max_weight_kg' => 30, 'price' => 400000]],
            ['name' => 'Combo 105 phút', 'duration_minutes' => 105]
        );
        $shortService = $this->createSpaService(
            [['min_weight_kg' => 0, 'max_weight_kg' => 30, 'price' => 150000]],
            ['name' => 'Tắm 45 phút', 'duration_minutes' => 45]
        );
        $veryLongService = $this->createSpaService(
            [['min_weight_kg' => 0, 'max_weight_kg' => 30, 'price' => 500000]],
            ['name' => 'Grooming 120 phút', 'duration_minutes' => 120]
        );

        $date = today()->addDay()->format('Y-m-d');

        // 1. Đặt dịch vụ 105 phút lúc 08:30 -> chiếm 08:30 đến 10:15
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id, 'spa_service_id' => $longService->id,
            'appointment_date' => $date, 'time_slot' => '08:30', 'payment_method' => 'counter',
        ])->assertRedirect();

        // Kiểm tra availability cho khách 2 với dịch vụ 45 phút: 10:00 phải ĐÃ KÍN vì 08:30-10:15 chồng lấn 10:00-10:45
        $slotsForShort = collect($this->actingAs($c2)->getJson(route('spa.availability', [
            'pet_id' => $pet2->id, 'spa_service_id' => $shortService->id, 'appointment_date' => $date,
        ]))->assertOk()->json('slots'))->keyBy('time');

        $this->assertTrue($slotsForShort['08:30']['full']);
        $this->assertTrue($slotsForShort['10:00']['full']);
        $this->assertSame(0, $slotsForShort['10:00']['remaining']);
        $this->assertFalse($slotsForShort['11:30']['full']);

        // Cố tình POST đặt 10:00 cho khách 2 -> phải bị chặn
        $this->actingAs($c2)->post(route('spa.store'), [
            'pet_id' => $pet2->id, 'spa_service_id' => $shortService->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');

        // 2. Khách 2 đặt dịch vụ 45 phút lúc 15:00 (15:00-15:45)
        $this->actingAs($c2)->post(route('spa.store'), [
            'pet_id' => $pet2->id, 'spa_service_id' => $shortService->id,
            'appointment_date' => $date, 'time_slot' => '15:00', 'payment_method' => 'counter',
        ])->assertRedirect();

        // Khách 1 định đặt gói 120 phút lúc 13:30 (13:30-15:30) -> chồng lấn lên 15:00-15:45 -> 13:30 phải bị đánh dấu full & bị chặn
        $slotsFor120 = collect($this->actingAs($c1)->getJson(route('spa.availability', [
            'pet_id' => $pet1->id, 'spa_service_id' => $veryLongService->id, 'appointment_date' => $date,
        ]))->assertOk()->json('slots'))->keyBy('time');

        $this->assertTrue($slotsFor120['13:30']['full']);
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id, 'spa_service_id' => $veryLongService->id,
            'appointment_date' => $date, 'time_slot' => '13:30', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');

        // 3. Kể cả khi có thêm staff Spa thứ 2, cùng 1 thú cưng (pet1) vẫn không thể đặt 10:00 vì đang làm 08:30-10:15
        User::factory()->spaStaff()->create(['is_active' => true]);
        $slotsSamePet = collect($this->actingAs($c1)->getJson(route('spa.availability', [
            'pet_id' => $pet1->id, 'spa_service_id' => $shortService->id, 'appointment_date' => $date,
        ]))->assertOk()->json('slots'))->keyBy('time');

        $this->assertTrue($slotsSamePet['10:00']['same_pet']);
        $this->assertTrue($slotsSamePet['10:00']['full']);
        $this->actingAs($c1)->post(route('spa.store'), [
            'pet_id' => $pet1->id, 'spa_service_id' => $shortService->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('time_slot');
    }

    // =========================================================================
    // NHÓM 3: QUYỀN SỞ HỮU THÚ CƯNG & TÀI KHOẢN
    // =========================================================================

    public function test_customer_without_pet_sees_onboarding_prompt_on_spa_page(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($customer)
            ->get(route('spa.index'))
            ->assertOk()
            ->assertSee('Tạo hồ sơ cho bé trước nhé')
            ->assertSee(route('my-pets.create'));
    }

    public function test_spa_hero_journey_renders_three_steps_without_mascot_gif(): void
    {
        $this->get(route('spa.index'))
            ->assertOk()
            ->assertSee('Đón bé &amp; Thăm khám', false)
            ->assertSee('Chăm sóc chuyên sâu', false)
            ->assertSee('Thơm sạch rạng rỡ', false)
            ->assertDontSee('images/pets/cho_co_vang/happy.gif', false)
            ->assertDontSee('care-scene-float', false)
            ->assertSee('virtualPetWidget', false);
    }

    public function test_customer_cannot_book_with_other_users_pet_or_inactive_service(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $attacker = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $ownersPet = $this->createPet($owner);
        $attackersPet = $this->createPet($attacker);

        $activeService = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]]);
        $inactiveService = $this->createSpaService(
            [['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]],
            ['is_active' => false]
        );
        $date = today()->addDay()->format('Y-m-d');

        // Attacker dùng pet_id của người khác
        $this->actingAs($attacker)->getJson(route('spa.availability', [
            'pet_id' => $ownersPet->id, 'spa_service_id' => $activeService->id, 'appointment_date' => $date,
        ]))->assertStatus(422)->assertJsonValidationErrors('pet_id');

        $this->actingAs($attacker)->post(route('spa.store'), [
            'pet_id' => $ownersPet->id, 'spa_service_id' => $activeService->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('pet_id');

        // Attacker gửi spa_service_id đã ngừng kinh doanh
        $this->actingAs($attacker)->getJson(route('spa.availability', [
            'pet_id' => $attackersPet->id, 'spa_service_id' => $inactiveService->id, 'appointment_date' => $date,
        ]))->assertStatus(422)->assertJsonValidationErrors('spa_service_id');

        $this->actingAs($attacker)->post(route('spa.store'), [
            'pet_id' => $attackersPet->id, 'spa_service_id' => $inactiveService->id,
            'appointment_date' => $date, 'time_slot' => '10:00', 'payment_method' => 'counter',
        ])->assertSessionHasErrors('spa_service_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_customer_cannot_view_claim_vietqr_or_cancel_another_users_appointment(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = $this->createPet($owner);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]]);

        $appointment = $this->createAppointment($owner, $pet, $service, [
            'payment_method' => 'vietqr',
            'deposit_amount' => 60000,
        ]);

        // Guest phải chuyển về login
        $this->get(route('spa.confirmation', $appointment->booking_code))->assertRedirect(route('login'));

        // User khác xem / claim VietQR / hủy lịch đều phải bị chặn 404
        $this->actingAs($other)->get(route('spa.confirmation', $appointment->booking_code))->assertNotFound();
        $this->actingAs($other)->post(route('spa.vietqr.confirm', $appointment->booking_code))->assertNotFound();
        $this->actingAs($other)->patch(route('my-appointments.cancel', $appointment->booking_code))->assertNotFound();

        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertNull($appointment->fresh()->payment_claimed_at);
    }

    public function test_confirmation_does_not_leak_products_when_related_care_tag_is_null(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = $this->createPet($customer);
        $service = $this->createSpaService(
            [['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]],
            ['related_care_tag' => null]
        );

        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-null-tag', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Sản phẩm không tag', 'slug' => 'sp-no-tag',
            'target_species' => 'all', 'target_age' => 'all', 'care_tag' => null, 'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'NULL-TAG-1', 'variant_name' => 'Mặc định',
            'price' => 100000, 'stock_quantity' => 5, 'is_active' => true,
        ]);

        $appointment = $this->createAppointment($customer, $pet, $service);

        $this->actingAs($customer)
            ->get(route('spa.confirmation', $appointment->booking_code))
            ->assertOk()
            ->assertDontSee('Sản phẩm không tag');
    }

    // =========================================================================
    // NHÓM 4: THANH TOÁN ĐẶT CỌC & HỦY LỊCH SPA
    // =========================================================================

    public function test_counter_vs_vietqr_deposit_claim_and_staff_reconciliation(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $staff = User::factory()->spaStaff()->create(['is_active' => true]);
        $pet = $this->createPet($customer, ['weight_kg' => 8]);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 333000]]);
        $date = today()->addDay()->format('Y-m-d');

        // 1. Đặt tại quầy -> cọc = 0
        $this->actingAs($customer)->post(route('spa.store'), [
            'pet_id' => $pet->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '08:30', 'payment_method' => 'counter',
        ])->assertRedirect();

        $counterAppt = Appointment::where('payment_method', 'counter')->firstOrFail();
        $this->assertSame(0, (int) $counterAppt->deposit_amount);
        $this->assertSame('unpaid', $counterAppt->payment_status);

        // 2. Đặt VietQR -> cọc = round(333000 * 0.3) = 99900
        $this->actingAs($customer)->post(route('spa.store'), [
            'pet_id' => $pet->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '11:30', 'payment_method' => 'vietqr',
        ])->assertRedirect();

        $qrAppt = Appointment::where('payment_method', 'vietqr')->firstOrFail();
        $this->assertSame(99900, (int) $qrAppt->deposit_amount);
        $this->assertSame('unpaid', $qrAppt->payment_status);

        // Khách báo đã chuyển khoản -> KHÔNG tự nhảy sang deposited
        $this->actingAs($customer)->post(route('spa.vietqr.confirm', $qrAppt->booking_code))->assertRedirect();
        $qrAppt->refresh();
        $this->assertSame('unpaid', $qrAppt->payment_status);
        $this->assertNotNull($qrAppt->payment_claimed_at);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $qrAppt->id,
            'event_type' => 'customer_claimed_transfer',
            'from_status' => 'unpaid',
            'to_status' => 'unpaid',
        ]);

        // Nhân viên đối soát -> chuyển sang deposited & ghi audit
        $this->actingAs($staff)->patch(route('admin.appointments.reconcile-deposit', $qrAppt))->assertRedirect();
        $this->assertSame('deposited', $qrAppt->fresh()->payment_status);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $qrAppt->id,
            'actor_id' => $staff->id,
            'event_type' => 'deposit_reconciled',
            'from_status' => 'unpaid',
            'to_status' => 'deposited',
        ]);

        // Đối soát lại lần 2 hoặc claim lại sau khi đã deposited đều bị chặn
        $this->actingAs($staff)->patch(route('admin.appointments.reconcile-deposit', $qrAppt))
            ->assertSessionHasErrors('payment_status');
        $this->actingAs($customer)->post(route('spa.vietqr.confirm', $qrAppt->booking_code))
            ->assertSessionHasErrors('appointment');
    }

    public function test_customer_cancel_pending_vs_deposited_and_restrictions(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $staff = User::factory()->spaStaff()->create(['is_active' => true]);
        $pet = $this->createPet($customer);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]]);
        $date = today()->addDay()->format('Y-m-d');

        // A. Hủy lịch pending chưa cọc -> không sinh refund_status, giải phóng slot
        $pending = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => $date, 'time_slot' => '08:30', 'status' => 'pending', 'payment_status' => 'unpaid',
        ]);
        $this->actingAs($customer)->patch(route('my-appointments.cancel', $pending->booking_code))->assertRedirect();
        $pending->refresh();
        $this->assertSame('cancelled', $pending->status);
        $this->assertNull($pending->refund_status);

        // Slot 08:30 đã được giải phóng, có thể đặt lại
        $this->actingAs($customer)->post(route('spa.store'), [
            'pet_id' => $pet->id, 'spa_service_id' => $service->id,
            'appointment_date' => $date, 'time_slot' => '08:30', 'payment_method' => 'vietqr',
        ])->assertRedirect();

        // B. Hủy lịch đã đối soát cọc (deposited) -> chờ xử lý hoàn cọc + audit trail
        $deposited = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => $date, 'time_slot' => '11:30',
            'payment_method' => 'vietqr', 'payment_status' => 'deposited', 'deposit_amount' => 60000, 'status' => 'confirmed',
        ]);
        $this->actingAs($customer)->patch(route('my-appointments.cancel', $deposited->booking_code))->assertRedirect();
        $deposited->refresh();
        $this->assertSame('cancelled', $deposited->status);
        $this->assertSame('deposited', $deposited->payment_status);
        $this->assertSame('pending', $deposited->refund_status);
        $this->assertNotNull($deposited->refund_note);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $deposited->id,
            'event_type' => 'refund_requested_on_cancel',
            'from_status' => 'deposited',
            'to_status' => 'refund_pending',
        ]);

        // Trang confirmation của lịch đã hủy không hiển thị nút báo chuyển khoản nữa và confirmVietQr bị chặn
        $this->actingAs($customer)->get(route('spa.confirmation', $deposited->booking_code))
            ->assertOk()
            ->assertSee('Lịch hẹn đã hủy')
            ->assertDontSee('Tôi đã chuyển khoản');
        $this->actingAs($customer)->post(route('spa.vietqr.confirm', $deposited->booking_code))
            ->assertSessionHasErrors('appointment');

        // C. Không thể tự hủy lịch đang chăm sóc hoặc lịch đã qua giờ
        $inProgress = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => $date, 'time_slot' => '15:00', 'staff_id' => $staff->id, 'status' => 'in_progress',
        ]);
        $this->actingAs($customer)->patch(route('my-appointments.cancel', $inProgress->booking_code))
            ->assertSessionHasErrors('appointment');

        $pastAppt = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => today()->subDay()->format('Y-m-d'), 'time_slot' => '10:00', 'status' => 'pending',
        ]);
        $this->actingAs($customer)->patch(route('my-appointments.cancel', $pastAppt->booking_code))
            ->assertSessionHasErrors('appointment');
    }

    // =========================================================================
    // NHÓM 5: PHÂN CÔNG NHÂN VIÊN & VẬN HÀNH ADMIN (/admin/appointments)
    // =========================================================================

    public function test_admin_staff_assignment_validates_role_active_status_and_shift_overlap(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staffActive = User::factory()->spaStaff()->create(['is_active' => true]);
        $staffInactive = User::factory()->spaStaff()->create(['is_active' => false]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $pet = $this->createPet($customer);
        $service90 = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 300000]], ['duration_minutes' => 90]);
        $service60 = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 200000]], ['duration_minutes' => 60]);
        $date = today()->addDay()->format('Y-m-d');

        $appt1 = $this->createAppointment($customer, $pet, $service90, ['appointment_date' => $date, 'time_slot' => '10:00']);
        $apptOverlap = $this->createAppointment($customer, $pet, $service60, ['appointment_date' => $date, 'time_slot' => '11:00']);
        $apptAdjacent = $this->createAppointment($customer, $pet, $service60, ['appointment_date' => $date, 'time_slot' => '11:30']);

        // Chặn gán tài khoản customer, admin, nhân viên kho hoặc staff Spa bị khóa
        foreach ([$customer->id, $admin->id, $warehouseStaff->id, $staffInactive->id] as $invalidStaffId) {
            $this->actingAs($admin)->patch(route('admin.appointments.assign', $appt1), ['staff_id' => $invalidStaffId])
                ->assertSessionHasErrors('staff_id');
            $this->assertNull($appt1->fresh()->staff_id);
        }

        // Gán thành công cho staff active
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appt1), ['staff_id' => $staffActive->id])
            ->assertRedirect();
        $this->assertSame($staffActive->id, $appt1->fresh()->staff_id);

        // Chặn trùng ca (10:00 + 90p = 11:30 chồng lên 11:00)
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $apptOverlap), ['staff_id' => $staffActive->id])
            ->assertSessionHasErrors('staff_id');
        $this->assertNull($apptOverlap->fresh()->staff_id);

        // Cho phép ca tiếp giáp không chồng lấn (11:30 >= 11:30)
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $apptAdjacent), ['staff_id' => $staffActive->id])
            ->assertRedirect();
        $this->assertSame($staffActive->id, $apptAdjacent->fresh()->staff_id);

        // Chặn bỏ phân công nhân viên khi lịch đang in_progress
        $appt1->update(['status' => 'in_progress']);
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appt1), ['staff_id' => null])
            ->assertSessionHasErrors('staff_id');
        $this->assertSame($staffActive->id, $appt1->fresh()->staff_id);
    }

    public function test_admin_status_transitions_rbac_and_deposit_refund_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->spaStaff()->create(['is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $pet = $this->createPet($customer);
        $service = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 20, 'price' => 250000]]);
        $date = today()->addDay()->format('Y-m-d');

        // RBAC: Customer & Nhân viên Kho bị 403 ở /admin/appointments, Nhân viên Spa truy cập được /admin/appointments nhưng bị 403 ở /admin/spa-services
        $this->actingAs($customer)->get(route('admin.appointments.index'))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.appointments.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.appointments.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.spa-services.index'))->assertForbidden();

        $appt = $this->createAppointment($customer, $pet, $service, ['appointment_date' => $date, 'time_slot' => '10:00']);

        // Chặn nhảy cóc pending -> in_progress hoặc completed
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'in_progress'])
            ->assertSessionHasErrors('status');
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        // pending -> confirmed
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame('confirmed', $appt->fresh()->status);

        // Chặn confirmed -> in_progress khi chưa phân công staff
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'in_progress'])
            ->assertSessionHasErrors('status');

        // Phân công staff rồi chuyển confirmed -> in_progress -> completed (tự mark paid)
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appt), ['staff_id' => $staff->id])->assertRedirect();
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'in_progress'])->assertRedirect();
        $this->actingAs($staff)->patch(route('admin.appointments.status', $appt), ['status' => 'completed'])->assertRedirect();

        $appt->refresh();
        $this->assertSame('completed', $appt->status);
        $this->assertSame('paid', $appt->payment_status);

        // Không thể chuyển trạng thái hoặc gán lại nhân viên sau khi completed
        $this->actingAs($admin)->patch(route('admin.appointments.status', $appt), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch(route('admin.appointments.assign', $appt), ['staff_id' => $staff->id])
            ->assertSessionHasErrors('staff_id');

        // Admin hủy lịch đã cọc -> refund_status = pending + audit event
        $deposited = $this->createAppointment($customer, $pet, $service, [
            'appointment_date' => $date, 'time_slot' => '15:00',
            'payment_method' => 'vietqr', 'payment_status' => 'deposited', 'deposit_amount' => 75000, 'status' => 'confirmed',
        ]);
        $this->actingAs($admin)->patch(route('admin.appointments.status', $deposited), ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame('cancelled', $deposited->fresh()->status);
        $this->assertSame('pending', $deposited->fresh()->refund_status);
        $this->assertDatabaseHas('appointment_payment_events', [
            'appointment_id' => $deposited->id,
            'actor_id' => $admin->id,
            'event_type' => 'refund_requested_on_cancel',
            'to_status' => 'refund_pending',
        ]);
    }

    // =========================================================================
    // NHÓM 6: QUẢN TRỊ CRUD GÓI DỊCH VỤ SPA (/admin/spa-services)
    // =========================================================================

    public function test_admin_spa_service_crud_and_weight_range_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // 1. Chặn khoảng cân nặng đảo ngược (min > max), kiểm tra báo đúng row index
        $this->actingAs($admin)->post(route('admin.spa-services.store'), [
            'name' => 'Gói lỗi mốc đảo',
            'duration_minutes' => 60,
            'is_active' => 1,
            'prices' => [
                ['min_weight_kg' => 0, 'max_weight_kg' => 5, 'price' => 100000],
                ['min_weight_kg' => 10, 'max_weight_kg' => 6, 'price' => 200000],
            ],
        ])->assertSessionHasErrors('prices.1.max_weight_kg');

        // 2. Chặn khoảng cân nặng chạm biên hoặc chồng lấn
        $this->actingAs($admin)->post(route('admin.spa-services.store'), [
            'name' => 'Gói lỗi chạm biên',
            'duration_minutes' => 60,
            'is_active' => 1,
            'prices' => [
                ['min_weight_kg' => 0, 'max_weight_kg' => 5, 'price' => 100000],
                ['min_weight_kg' => 5, 'max_weight_kg' => 15, 'price' => 200000],
            ],
        ])->assertSessionHasErrors('prices.1.min_weight_kg');

        $this->actingAs($admin)->post(route('admin.spa-services.store'), [
            'name' => 'Gói lỗi chồng lấn',
            'duration_minutes' => 60,
            'is_active' => 1,
            'prices' => [
                ['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 100000],
                ['min_weight_kg' => 8, 'max_weight_kg' => 15, 'price' => 200000],
            ],
        ])->assertSessionHasErrors('prices.1.min_weight_kg');

        $this->assertDatabaseCount('spa_services', 0);

        // 3. Tạo hợp lệ (gửi thứ tự khoảng giá đảo ngược, hệ thống tự sắp xếp & lưu)
        $this->actingAs($admin)->post(route('admin.spa-services.store'), [
            'name' => 'Tắm Thảo Dược Cao Cấp',
            'duration_minutes' => 75,
            'related_care_tag' => 'hair_care',
            'is_active' => 1,
            'prices' => [
                ['min_weight_kg' => 5.01, 'max_weight_kg' => 15, 'price' => 280000],
                ['min_weight_kg' => 0, 'max_weight_kg' => 5, 'price' => 180000],
            ],
        ])->assertRedirect(route('admin.spa-services.index'));

        $service = SpaService::where('slug', 'tam-thao-duoc-cao-cap')->firstOrFail();
        $this->assertCount(2, $service->prices);

        // 4. Cập nhật đồng bộ bảng giá
        $this->actingAs($admin)->put(route('admin.spa-services.update', $service), [
            'name' => 'Tắm Thảo Dược Cao Cấp V2',
            'duration_minutes' => 90,
            'related_care_tag' => 'hair_care',
            'is_active' => 1,
            'prices' => [
                ['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 210000],
                ['min_weight_kg' => 10.01, 'max_weight_kg' => 30, 'price' => 350000],
            ],
        ])->assertRedirect(route('admin.spa-services.index'));

        $service->refresh();
        $this->assertSame(90, $service->duration_minutes);
        $this->assertSame(210000, (int) $service->prices()->orderBy('min_weight_kg')->first()->price);
    }

    public function test_deleting_spa_service_with_appointments_archives_instead_of_physical_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $pet = $this->createPet($customer);

        $unusedService = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 120000]], ['name' => 'Gói chưa dùng']);
        $usedService = $this->createSpaService([['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 220000]], ['name' => 'Gói đã có lịch']);
        $appointment = $this->createAppointment($customer, $pet, $usedService);

        // Gói chưa có lịch hẹn -> xóa vật lý
        $this->actingAs($admin)->delete(route('admin.spa-services.destroy', $unusedService))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('spa_services', ['id' => $unusedService->id]);

        // Gói đã có lịch hẹn -> chặn xóa vật lý, chuyển sang ngừng kinh doanh (is_active = false)
        $this->actingAs($admin)->delete(route('admin.spa-services.destroy', $usedService))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('spa_services', ['id' => $usedService->id, 'is_active' => false]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'spa_service_id' => $usedService->id]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function createPet(User $owner, array $overrides = []): Pet
    {
        return Pet::create(array_merge([
            'user_id' => $owner->id,
            'name' => 'Mochi',
            'species' => 'dog',
            'breed' => 'Corgi',
            'age_months' => 18,
            'weight_kg' => 8.00,
            'virtual_pet_type' => 'corgi_dog',
            'is_active_pet' => true,
        ], $overrides));
    }

    private function createSpaService(array $prices, array $overrides = []): SpaService
    {
        $service = SpaService::create(array_merge([
            'name' => 'Gói Spa '.uniqid(),
            'slug' => 'goi-spa-'.uniqid(),
            'description' => 'Mô tả dịch vụ Spa',
            'duration_minutes' => 60,
            'related_care_tag' => 'hair_care',
            'is_active' => true,
        ], $overrides));

        foreach ($prices as $price) {
            SpaServicePrice::create(array_merge($price, ['spa_service_id' => $service->id]));
        }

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
}
