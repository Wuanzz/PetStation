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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PetAndReviewComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // NHÓM 1: QUẢN LÝ HỒ SƠ THÚ CƯNG (OWNERSHIP, ACTIVE SYNC, APPOINTMENTS, VALIDATION)
    // =========================================================================

    public function test_pet_ownership_blocks_idor_on_edit_update_delete_and_activate(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $attacker = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $pet = $this->createPet($owner, ['name' => 'Milo', 'is_active_pet' => true]);

        $this->actingAs($attacker)->get(route('my-pets.edit', $pet))->assertNotFound();
        $this->actingAs($attacker)->put(route('my-pets.update', $pet), [
            'name' => 'Hacked',
            'species' => 'dog',
            'breed' => 'Chó Corgi',
            'age_months' => 12,
            'weight_kg' => 8,
            'virtual_pet_type' => 'corgi',
        ])->assertNotFound();
        $this->actingAs($attacker)->patch(route('my-pets.activate', $pet))->assertNotFound();
        $this->actingAs($attacker)->delete(route('my-pets.destroy', $pet))->assertNotFound();

        $this->assertDatabaseHas('pets', ['id' => $pet->id, 'user_id' => $owner->id, 'name' => 'Milo', 'is_active_pet' => true]);
    }

    public function test_first_pet_auto_activates_switching_active_pet_is_exclusive_and_deleting_active_promotes_another(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Tạo bé đầu tiên -> tự động is_active_pet = true
        $this->actingAs($customer)->post(route('my-pets.store'), [
            'name' => 'Vàng',
            'species' => 'dog',
            'breed' => 'Chó Cỏ Vàng (Chó Ta)',
            'age_months' => 15,
            'weight_kg' => 10.5,
            'virtual_pet_type' => 'cho_co_vang',
        ])->assertRedirect(route('my-pets.index'));

        $first = Pet::where('user_id', $customer->id)->where('name', 'Vàng')->firstOrFail();
        $this->assertTrue($first->is_active_pet);

        // Tạo bé thứ hai -> is_active_pet = false
        $this->actingAs($customer)->post(route('my-pets.store'), [
            'name' => 'Miu',
            'species' => 'cat',
            'breed' => 'Mèo Mướp Ta',
            'age_months' => 8,
            'weight_kg' => 3.2,
            'virtual_pet_type' => 'meo_muop',
        ])->assertRedirect(route('my-pets.index'));

        $second = Pet::where('user_id', $customer->id)->where('name', 'Miu')->firstOrFail();
        $this->assertFalse($second->is_active_pet);
        $this->assertTrue($first->fresh()->is_active_pet);

        // Chuyển bé đại diện sang bé thứ hai -> bé đầu về false
        $this->actingAs($customer)->patch(route('my-pets.activate', $second))
            ->assertRedirect(route('my-pets.index'));

        $this->assertFalse($first->fresh()->is_active_pet);
        $this->assertTrue($second->fresh()->is_active_pet);

        // Xóa bé đang active (bé thứ hai) -> tự động kích hoạt lại bé còn lại
        $this->actingAs($customer)->delete(route('my-pets.destroy', $second))
            ->assertRedirect(route('my-pets.index'));

        $this->assertDatabaseMissing('pets', ['id' => $second->id]);
        $this->assertTrue($first->fresh()->is_active_pet);
    }

    public function test_deleting_pet_with_spa_appointments_preserves_history_and_views_do_not_crash(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $petWithCompletedSpa = $this->createPet($customer, [
            'name' => 'Bông',
            'species' => 'cat',
            'breed' => 'Mèo Anh Lông Ngắn',
            'virtual_pet_type' => 'anh_long_ngan',
            'is_active_pet' => true,
        ]);
        $fallbackPet = $this->createPet($customer, [
            'name' => 'Lu',
            'species' => 'dog',
            'breed' => 'Chó Corgi',
            'virtual_pet_type' => 'corgi',
            'is_active_pet' => false,
        ]);

        $service = SpaService::create([
            'name' => 'Tắm Spa Thư Giãn',
            'slug' => 'tam-spa-thu-gian',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        // Lịch hẹn đã hoàn thành -> có thể ẩn/xóa hồ sơ nhưng PHẢI bảo toàn lịch sử Spa
        $completedAppointment = Appointment::create([
            'booking_code' => 'SPA-HIST-001',
            'user_id' => $customer->id,
            'pet_id' => $petWithCompletedSpa->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->subDays(2)->format('Y-m-d'),
            'time_slot' => '10:00',
            'total_price' => 250000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        $this->actingAs($customer)->delete(route('my-pets.destroy', $petWithCompletedSpa))
            ->assertRedirect(route('my-pets.index'));

        // Lịch sử Spa vẫn còn nguyên vẹn và bé còn lại được kích hoạt đại diện
        $this->assertDatabaseHas('appointments', ['id' => $completedAppointment->id, 'booking_code' => 'SPA-HIST-001']);
        $this->assertTrue($fallbackPet->fresh()->is_active_pet);

        // Trang lịch hẹn khách hàng, trang chi tiết xác nhận & trang admin không lỗi 500
        $this->actingAs($customer)->get(route('my-appointments.index'))->assertOk()->assertSee('SPA-HIST-001')->assertSee('Bông');
        $this->actingAs($customer)->get(route('spa.confirmation', $completedAppointment->booking_code))->assertOk()->assertSee('Bông');
        $this->actingAs($admin)->get(route('admin.appointments.index', ['date' => $completedAppointment->appointment_date->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('SPA-HIST-001')
            ->assertSee('Bông');

        // Nếu bé đang có lịch hẹn Spa chưa hoàn tất (pending/confirmed/in_progress) -> chặn xóa để bảo vệ vận hành
        $activeAppointment = Appointment::create([
            'booking_code' => 'SPA-ACTIVE-002',
            'user_id' => $customer->id,
            'pet_id' => $fallbackPet->id,
            'spa_service_id' => $service->id,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '13:30',
            'total_price' => 250000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);

        $this->actingAs($customer)->delete(route('my-pets.destroy', $fallbackPet))
            ->assertRedirect(route('my-pets.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('pets', ['id' => $fallbackPet->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('appointments', ['id' => $activeAppointment->id, 'status' => 'confirmed']);
    }

    public function test_pet_validation_enforces_species_12_sprite_types_weight_and_age_bounds(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Kiểm tra config có đúng 12 giống (6 chó, 6 mèo) và đủ 48 file GIF trên đĩa
        $types = config('pets.types');
        $this->assertCount(12, $types);
        $this->assertCount(6, array_filter($types, fn (array $type) => $type['species'] === 'dog'));
        $this->assertCount(6, array_filter($types, fn (array $type) => $type['species'] === 'cat'));

        foreach (array_keys($types) as $key) {
            foreach (['walking', 'idle', 'happy', 'sleeping'] as $state) {
                $this->assertTrue(
                    File::exists(public_path("images/pets/{$key}/{$state}.gif")),
                    "Thiếu sprite GIF: images/pets/{$key}/{$state}.gif"
                );
            }
        }

        // Sai species
        $this->actingAs($customer)->post(route('my-pets.store'), [
            'name' => 'Test',
            'species' => 'rabbit',
            'weight_kg' => 2,
            'virtual_pet_type' => 'corgi',
        ])->assertSessionHasErrors('species');

        // Sai virtual_pet_type (không thuộc 12 giống hỗ trợ GIF)
        $this->actingAs($customer)->post(route('my-pets.store'), [
            'name' => 'Test',
            'species' => 'dog',
            'weight_kg' => 5,
            'virtual_pet_type' => 'unknown_dragon',
        ])->assertSessionHasErrors('virtual_pet_type');

        // Lệch loài giữa species và virtual_pet_type (chọn dog nhưng sprite mèo)
        $this->actingAs($customer)->post(route('my-pets.store'), [
            'name' => 'Test',
            'species' => 'dog',
            'weight_kg' => 5,
            'virtual_pet_type' => 'meo_muop',
        ])->assertSessionHasErrors('virtual_pet_type');

        // Cân nặng <= 0 hoặc quá nhỏ thành 0.00 hoặc vượt quá 999.99
        foreach ([0, -2.5, 0.001, 1000] as $invalidWeight) {
            $this->actingAs($customer)->post(route('my-pets.store'), [
                'name' => 'Test',
                'species' => 'dog',
                'weight_kg' => $invalidWeight,
                'virtual_pet_type' => 'corgi',
            ])->assertSessionHasErrors('weight_kg');
        }

        // Tuổi âm hoặc vượt ngưỡng
        foreach ([-1, 601] as $invalidAge) {
            $this->actingAs($customer)->post(route('my-pets.store'), [
                'name' => 'Test',
                'species' => 'dog',
                'age_months' => $invalidAge,
                'weight_kg' => 5,
                'virtual_pet_type' => 'corgi',
            ])->assertSessionHasErrors('age_months');
        }
    }

    // =========================================================================
    // NHÓM 2: ĐỒNG BỘ VIRTUAL PET & GỢI Ý SẢN PHẨM THEO THÚ CƯNG ĐẠI DIỆN
    // =========================================================================

    public function test_active_pet_syncs_with_virtual_pet_component_and_shop_recommendations_even_without_age(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $cat = $this->createPet($customer, [
            'name' => 'Cam',
            'species' => 'cat',
            'breed' => 'Mèo Vàng / Mèo Cam Ta',
            'age_months' => null,
            'weight_kg' => 4.0,
            'health_note' => 'Da nhạy cảm, hay rụng lông',
            'virtual_pet_type' => 'meo_vang',
            'is_active_pet' => true,
        ]);

        $category = Category::create(['name' => 'Chăm sóc mèo', 'slug' => 'cham-soc-meo', 'is_active' => true]);
        $hairCareCat = Product::create([
            'category_id' => $category->id,
            'name' => 'Sữa tắm dưỡng lông cho mèo',
            'slug' => 'sua-tam-duong-long-cho-meo',
            'target_species' => 'cat',
            'target_age' => 'adult',
            'care_tag' => 'hair_care',
            'is_active' => true,
        ]);
        $nutritionCat = Product::create([
            'category_id' => $category->id,
            'name' => 'Hạt dinh dưỡng cho mèo',
            'slug' => 'hat-dinh-duong-cho-meo',
            'target_species' => 'cat',
            'target_age' => 'senior',
            'care_tag' => 'nutrition',
            'is_active' => true,
        ]);
        $dogProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Xương gặm cho chó',
            'slug' => 'xuong-gam-cho-cho',
            'target_species' => 'dog',
            'target_age' => 'adult',
            'care_tag' => 'nutrition',
            'is_active' => true,
        ]);

        foreach ([$hairCareCat, $nutritionCat, $dogProduct] as $idx => $p) {
            ProductVariant::create([
                'product_id' => $p->id,
                'sku' => 'REC-'.$idx,
                'variant_name' => 'Mặc định',
                'price' => 100000,
                'stock_quantity' => 10,
                'is_active' => true,
            ]);
        }

        // Render trang chủ có Virtual Pet với đúng 4 trạng thái & giống meo_vang
        $homeResponse = $this->actingAs($customer)->get(route('home'))->assertOk();
        $homeResponse->assertSee('\u0022type\u0022:\u0022meo_vang\u0022', false)
            ->assertSee('\u0022name\u0022:\u0022Cam\u0022', false)
            ->assertSee("['walking', 'idle', 'happy', 'sleeping']", false);

        // Chế độ gợi ý sản phẩm theo bé đại diện (kể cả khi age_months = null -> không được crash 500)
        $shopResponse = $this->actingAs($customer)->get(route('shop.index', ['recommended' => 1]))->assertOk();
        $shopResponse->assertSee('Sữa tắm dưỡng lông cho mèo')
            ->assertSee('Hạt dinh dưỡng cho mèo')
            ->assertDontSee('Xương gặm cho chó')
            ->assertSee('Đang ưu tiên thêm sản phẩm chăm sóc da và lông');

        // Kiểm tra fallback an toàn nếu DB còn dữ liệu cũ (vd: corgi_dog) -> không vỡ ảnh trên /my-pets
        $legacyPet = $this->createPet($customer, [
            'name' => 'Legacy',
            'species' => 'dog',
            'virtual_pet_type' => 'corgi_dog',
            'is_active_pet' => false,
        ]);
        $this->actingAs($customer)->get(route('my-pets.index'))
            ->assertOk()
            ->assertSee('images/pets/corgi/', false)
            ->assertDontSee('images/pets/corgi_dog/', false);

        $virtualHtml = $this->actingAs($customer)->blade('<x-virtual-pet :pet="$pet" />', ['pet' => $legacyPet]);
        $this->assertStringContainsString('\u0022type\u0022:\u0022corgi\u0022', $virtualHtml);
    }

    // =========================================================================
    // NHÓM 3: GỬI ĐÁNH GIÁ SẢN PHẨM PHÍA KHÁCH HÀNG (VERIFIED PURCHASE & GUARDS)
    // =========================================================================

    public function test_review_requires_completed_owned_order_containing_product(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        [, $purchasedProduct, $purchasedVariant] = $this->createCatalog('Sản phẩm đã mua');
        [, $otherProduct] = $this->createCatalog('Sản phẩm không mua');

        foreach (['pending', 'confirmed', 'shipping', 'cancelled'] as $status) {
            $order = $this->createOrder($owner, ['order_status' => $status]);
            $order->items()->create(['product_variant_id' => $purchasedVariant->id, 'quantity' => 1, 'unit_price' => 100000]);

            $this->actingAs($owner)->post(route('my-orders.reviews.store', $order->order_code), [
                'product_id' => $purchasedProduct->id,
                'rating' => 5,
                'comment' => 'Sản phẩm tốt nhưng đơn chưa hoàn thành.',
            ])->assertSessionHasErrors('review');
        }

        $completedOrder = $this->createOrder($owner, ['order_status' => 'completed']);
        $completedOrder->items()->create(['product_variant_id' => $purchasedVariant->id, 'quantity' => 1, 'unit_price' => 100000]);

        // Khách B đánh giá dựa trên đơn của Khách A -> 404
        $this->actingAs($other)->post(route('my-orders.reviews.store', $completedOrder->order_code), [
            'product_id' => $purchasedProduct->id,
            'rating' => 5,
        ])->assertNotFound();

        // Sản phẩm không có trong order_items -> chặn
        $this->actingAs($owner)->post(route('my-orders.reviews.store', $completedOrder->order_code), [
            'product_id' => $otherProduct->id,
            'rating' => 5,
        ])->assertSessionHasErrors('review');

        $this->assertSame(0, Review::count());
    }

    public function test_review_prevents_duplicate_across_different_orders_validates_rating_and_cleans_xss_whitespace(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        [, $product, $variant] = $this->createCatalog('Hạt mèo');

        $order1 = $this->createOrder($customer, ['order_status' => 'completed']);
        $order1->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 100000]);

        $order2 = $this->createOrder($customer, ['order_status' => 'completed']);
        $order2->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 100000]);

        // Rating ngoài 1..5 hoặc không phải số nguyên
        foreach ([0, 6, 4.5, 'abc'] as $badRating) {
            $this->actingAs($customer)->post(route('my-orders.reviews.store', $order1->order_code), [
                'product_id' => $product->id,
                'rating' => $badRating,
            ])->assertSessionHasErrors('rating');
        }

        // Comment toàn khoảng trắng thừa giữa các ký tự khiến độ dài thật < 10 -> bị từ chối
        $this->actingAs($customer)->post(route('my-orders.reviews.store', $order1->order_code), [
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'a         b',
        ])->assertSessionHasErrors('comment');

        // Comment hợp lệ kèm payload XSS -> được lưu sạch khoảng trắng và escape hoàn toàn khi render
        $this->actingAs($customer)->post(route('my-orders.reviews.store', $order1->order_code), [
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => "   Bé    rất   thích   <script>alert('xss')</script>   này!   ",
        ])->assertRedirect()->assertSessionHas('success');

        $review = Review::firstOrFail();
        $this->assertSame("Bé rất thích <script>alert('xss')</script> này!", $review->comment);

        // Mua lại cùng sản phẩm ở đơn hàng thứ 2 -> vẫn bị chặn đánh giá trùng lặp (không văng 500)
        $this->actingAs($customer)->post(route('my-orders.reviews.store', $order2->order_code), [
            'product_id' => $product->id,
            'rating' => 4,
            'comment' => 'Đánh giá lần hai từ đơn hàng khác.',
        ])->assertSessionHasErrors('review');
        $this->assertSame(1, Review::count());

        // Render trên trang chi tiết sản phẩm -> không thực thi thẻ script raw
        $this->get(route('shop.show', $product->slug))
            ->assertOk()
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
    }

    // =========================================================================
    // NHÓM 4: KIỂM DUYỆT ĐÁNH GIÁ PHÍA ADMIN & CẬP NHẬT ĐIỂM TRUNG BÌNH
    // =========================================================================

    public function test_admin_review_moderation_rbac_filtering_and_realtime_rating_recalculation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->spaStaff()->create(['is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customer2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        [, $product] = $this->createCatalog('Pate Cá Hồi');

        $review5 = Review::create([
            'user_id' => $customer1->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Tuyệt vời lắm luôn bé ăn hết sạch.',
            'is_approved' => true,
        ]);
        $review1 = Review::create([
            'user_id' => $customer2->id,
            'product_id' => $product->id,
            'rating' => 1,
            'comment' => 'Bình luận spam cần kiểm duyệt ẩn.',
            'is_approved' => true,
        ]);

        // Customer và Staff không thể truy cập quản trị đánh giá (403)
        $this->actingAs($customer1)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($customer1)->patch(route('admin.reviews.toggle', $review1))->assertForbidden();
        $this->actingAs($customer1)->delete(route('admin.reviews.destroy', $review1))->assertForbidden();

        $this->actingAs($staff)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($staff)->patch(route('admin.reviews.toggle', $review1))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.reviews.destroy', $review1))->assertForbidden();
        $this->actingAs($warehouseStaff)->get(route('admin.reviews.index'))->assertForbidden();

        // Trước khi ẩn: trung bình (5+1)/2 = 3.0 từ 2 đánh giá
        $this->get(route('home'))->assertOk()->assertSee('aria-label="3,0 trên 5 sao từ 2 đánh giá"', false);
        $this->get(route('shop.index'))->assertOk()->assertSee('aria-label="3,0 trên 5 sao từ 2 đánh giá"', false);
        $this->get(route('shop.show', $product->slug))->assertOk()
            ->assertSee('aria-label="3,0 trên 5 sao từ 2 đánh giá"', false)
            ->assertSee('Bình luận spam cần kiểm duyệt ẩn.');

        // Lọc với q + approved='' (Tất cả trạng thái) vẫn phải trả về kết quả thay vì 0 bản ghi
        $this->actingAs($admin)->get(route('admin.reviews.index', ['q' => 'Tuyệt vời', 'approved' => '']))
            ->assertOk()
            ->assertSee('Tuyệt vời lắm luôn bé ăn hết sạch.');

        // Admin ẩn đánh giá 1 sao -> ngay lập tức Trang chủ, Cửa hàng, Chi tiết SP cập nhật thành 5,0 từ 1 đánh giá
        $this->actingAs($admin)->patch(route('admin.reviews.toggle', $review1))->assertRedirect();
        $this->assertFalse($review1->fresh()->is_approved);

        $this->get(route('home'))->assertOk()
            ->assertSee('aria-label="5,0 trên 5 sao từ 1 đánh giá"', false)
            ->assertDontSee('aria-label="3,0 trên 5 sao từ 2 đánh giá"', false);
        $this->get(route('shop.index'))->assertOk()
            ->assertSee('aria-label="5,0 trên 5 sao từ 1 đánh giá"', false);
        $this->get(route('shop.show', $product->slug))->assertOk()
            ->assertSee('aria-label="5,0 trên 5 sao từ 1 đánh giá"', false)
            ->assertDontSee('Bình luận spam cần kiểm duyệt ẩn.');

        // Admin xóa luôn đánh giá còn lại -> quay về "Chưa có đánh giá"
        $this->actingAs($admin)->delete(route('admin.reviews.destroy', $review5))->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review5->id]);

        $this->get(route('shop.show', $product->slug))->assertOk()
            ->assertSee('aria-label="Chưa có đánh giá"', false)
            ->assertDontSee('Tuyệt vời lắm luôn bé ăn hết sạch.');
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function createPet(User $user, array $overrides = []): Pet
    {
        return Pet::create(array_merge([
            'user_id' => $user->id,
            'name' => 'Bé Cưng',
            'species' => 'dog',
            'breed' => 'Chó Corgi',
            'age_months' => 12,
            'weight_kg' => 8.0,
            'virtual_pet_type' => 'corgi',
            'is_active_pet' => true,
        ], $overrides));
    }

    private function createCatalog(string $name = 'Sản phẩm Test'): array
    {
        $category = Category::create([
            'name' => 'Danh mục Test',
            'slug' => 'danh-muc-'.uniqid(),
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => 'san-pham-'.uniqid(),
            'target_species' => 'all',
            'target_age' => 'all',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.uniqid(),
            'variant_name' => 'Mặc định',
            'price' => 100000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        return [$category, $product, $variant];
    }

    private function createOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'PS-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'receiver_phone' => '0900000000',
            'shipping_address' => 'TP.HCM',
            'subtotal' => 100000,
            'discount_amount' => 0,
            'total_amount' => 100000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'order_status' => 'pending',
        ], $overrides));
    }
}
