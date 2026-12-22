<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tạo tài khoản Admin, 2 Staff (Spa & Kho) và 1 Customer
        User::updateOrCreate(['email' => 'admin@petstation.vn'], [
            'name' => 'Quản trị viên PetStation',
            'password' => Hash::make('12345678'),
            'phone' => '0901000001',
            'role' => User::ROLE_ADMIN,
            'staff_department' => null,
        ]);

        $staff1 = User::updateOrCreate(['email' => 'staff1@petstation.vn'], [
            'name' => 'Nhân viên Spa Lan Anh',
            'password' => Hash::make('12345678'),
            'phone' => '0901000002',
            'role' => User::ROLE_STAFF,
            'staff_department' => User::DEPARTMENT_SPA,
        ]);

        $staff2 = User::updateOrCreate(['email' => 'staff2@petstation.vn'], [
            'name' => 'Nhân viên Kho Minh Tuấn',
            'password' => Hash::make('12345678'),
            'phone' => '0901000003',
            'role' => User::ROLE_STAFF,
            'staff_department' => User::DEPARTMENT_WAREHOUSE,
        ]);

        $customer = User::updateOrCreate(['email' => 'customer@petstation.vn'], [
            'name' => 'Minh Quân',
            'password' => Hash::make('12345678'),
            'phone' => '0909888777',
            'address' => '280 An Dương Vương, Quận 5, TP.HCM',
            'role' => User::ROLE_CUSTOMER,
            'staff_department' => null,
        ]);

        // 2. Tạo sẵn 1 Hồ sơ thú cưng kèm Pet ảo cho Customer
        Pet::updateOrCreate(['user_id' => $customer->id, 'name' => 'Mochi'], [
            'species' => 'dog',
            'breed' => 'Corgi',
            'age_months' => 14,
            'weight_kg' => 11.5,
            'health_note' => 'Lông dày, hay rụng lông mùa hè',
            'virtual_pet_type' => 'corgi',
            'is_active_pet' => true,
        ]);

        // 3. Danh mục & Sản phẩm kèm biến thể
        $catFood = Category::updateOrCreate(['slug' => 'thuc-an-dinh-duong'], ['name' => 'Thức ăn & Dinh dưỡng']);
        $catGroom = Category::updateOrCreate(['slug' => 'cham-soc-ve-sinh'], ['name' => 'Chăm sóc & Vệ sinh']);
        $catToy = Category::updateOrCreate(['slug' => 'phu-kien-do-choi'], ['name' => 'Phụ kiện & Đồ chơi']);

        $p1 = Product::updateOrCreate(['slug' => 'hat-dinh-duong-royal-canin-cho-cho'], [
            'category_id' => $catFood->id,
            'name' => 'Hạt dinh dưỡng Royal Canin Cho Chó Trưởng Thành',
            'description' => 'Cung cấp đầy đủ đạm và Omega 3-6 giúp mượt lông, chắc khỏe xương khớp.',
            'target_species' => 'dog',
            'target_age' => 'adult',
            'care_tag' => 'nutrition',
            'is_featured' => true,
        ]);
        ProductVariant::updateOrCreate(['sku' => 'RC-DOG-1.5'], ['product_id' => $p1->id, 'variant_name' => 'Túi 1.5kg', 'price' => 320000, 'sale_price' => 289000, 'stock_quantity' => 50]);
        ProductVariant::updateOrCreate(['sku' => 'RC-DOG-4.0'], ['product_id' => $p1->id, 'variant_name' => 'Túi 4kg', 'price' => 750000, 'sale_price' => null, 'stock_quantity' => 25]);

        $p2 = Product::updateOrCreate(['slug' => 'pate-ca-ngu-ga-xe-cho-meo'], [
            'category_id' => $catFood->id,
            'name' => 'Pate Cá Ngừ & Gà Xé Cho Mèo Mọi Lứa Tuổi',
            'description' => 'Bổ sung nước và Taurine tốt cho thị lực và hệ tiêu hóa của mèo.',
            'target_species' => 'cat',
            'target_age' => 'all',
            'care_tag' => 'nutrition',
            'is_featured' => true,
        ]);
        ProductVariant::updateOrCreate(['sku' => 'PATE-CAT-80G'], ['product_id' => $p2->id, 'variant_name' => 'Lon 80g', 'price' => 25000, 'sale_price' => 20000, 'stock_quantity' => 120]);

        $p3 = Product::updateOrCreate(['slug' => 'sua-tam-thao-moc-duong-long'], [
            'category_id' => $catGroom->id,
            'name' => 'Sữa Tắm Thảo Mộc Khử Mùi & Dưỡng Lông Mềm Mượt',
            'description' => 'Chiết xuất nha đam và tinh dầu bưởi giảm rụng lông, an toàn cho da nhạy cảm.',
            'target_species' => 'all',
            'target_age' => 'all',
            'care_tag' => 'hair_care',
            'is_featured' => true,
        ]);
        ProductVariant::updateOrCreate(['sku' => 'SHAMPOO-500'], ['product_id' => $p3->id, 'variant_name' => 'Chai 500ml', 'price' => 185000, 'sale_price' => 155000, 'stock_quantity' => 40]);

        // 4. Mã giảm giá mẫu
        Voucher::updateOrCreate(['code' => 'PETSTATION10'], [
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 100000,
            'max_discount' => 50000,
            'usage_limit' => 100,
            'expires_at' => now()->addMonths(3),
        ]);

        // 5. Dịch vụ Spa & Bảng giá theo cân nặng
        $spa1 = SpaService::updateOrCreate(['slug' => 'combo-tam-goi-ve-sinh-8-buoc'], [
            'name' => 'Combo Tắm Gội & Vệ Sinh Toàn Diện (8 Bước)',
            'description' => 'Tắm sục ozone, vắt tuyến hôi, vệ sinh tai, cắt mài móng và sấy chải bông lông.',
            'duration_minutes' => 60,
            'related_care_tag' => 'hair_care',
        ]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa1->id, 'min_weight_kg' => 0, 'max_weight_kg' => 5], ['price' => 150000]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa1->id, 'min_weight_kg' => 5.01, 'max_weight_kg' => 15], ['price' => 250000]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa1->id, 'min_weight_kg' => 15.01, 'max_weight_kg' => 50], ['price' => 380000]);

        $spa2 = SpaService::updateOrCreate(['slug' => 'cat-tia-tao-kieu-grooming'], [
            'name' => 'Cắt Tỉa Tạo Kiểu Chuyên Nghiệp (Grooming)',
            'description' => 'Bao gồm tắm vệ sinh và cắt tỉa tạo kiểu theo giống (Poodle, Corgi, Phốc sóc, Mèo Anh...).',
            'duration_minutes' => 90,
            'related_care_tag' => 'hair_care',
        ]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa2->id, 'min_weight_kg' => 0, 'max_weight_kg' => 5], ['price' => 300000]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa2->id, 'min_weight_kg' => 5.01, 'max_weight_kg' => 15], ['price' => 450000]);
        SpaServicePrice::updateOrCreate(['spa_service_id' => $spa2->id, 'min_weight_kg' => 15.01, 'max_weight_kg' => 50], ['price' => 620000]);

        // 6. Dữ liệu lịch sử trình diễn cho Dashboard (chỉ gán nhân viên Spa cho lịch hẹn Spa)
        $this->seedDashboardHistory($customer, [$staff1], [$p1, $p2, $p3], [$spa1, $spa2]);
        $this->call([
            CatalogExpansionSeeder::class,
            DemoFeaturesSeeder::class,
        ]);
    }

    private function seedDashboardHistory(User $customer, array $staff, array $products, array $spaServices): void
    {
        DB::transaction(function () use ($customer, $staff, $products, $spaServices) {
            $variants = ProductVariant::whereIn('product_id', collect($products)->pluck('id'))->orderBy('id')->get();

            if (! Order::where(fn ($query) => $query->where('order_status', 'completed')->orWhere('payment_status', 'paid'))->exists()) {
                foreach (range(0, 11) as $index) {
                    $date = today()->subDays($index % 7)->setTime(9 + ($index % 8), ($index % 2) * 30);
                    $selected = collect([
                        $variants[$index % $variants->count()],
                        $variants[($index + 1) % $variants->count()],
                    ])->unique('id')->values();
                    $lines = $selected->map(function (ProductVariant $variant, int $lineIndex) use ($index) {
                        $quantity = 1 + (($index + $lineIndex) % 3);

                        return [
                            'variant' => $variant,
                            'quantity' => $quantity,
                            'unit_price' => (float) ($variant->sale_price ?? $variant->price),
                        ];
                    });
                    $subtotal = $lines->sum(fn ($line) => $line['quantity'] * $line['unit_price']);
                    $discount = $index % 4 === 0 ? min(50000, round($subtotal * 0.1)) : 0;

                    $order = Order::create([
                        'order_code' => 'DEMO-'.today()->format('Ymd').'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                        'user_id' => $customer->id,
                        'voucher_id' => null,
                        'receiver_name' => $customer->name,
                        'receiver_phone' => $customer->phone,
                        'shipping_address' => $customer->address,
                        'note' => 'Đơn hàng lịch sử phục vụ dữ liệu trình diễn Dashboard.',
                        'subtotal' => $subtotal,
                        'discount_amount' => $discount,
                        'total_amount' => $subtotal - $discount,
                        'payment_method' => ['cod', 'vietqr', 'vnpay'][$index % 3],
                        'payment_status' => 'paid',
                        'order_status' => 'completed',
                    ]);
                    $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save();

                    foreach ($lines as $line) {
                        $item = OrderItem::create([
                            'order_id' => $order->id,
                            'product_variant_id' => $line['variant']->id,
                            'quantity' => $line['quantity'],
                            'unit_price' => $line['unit_price'],
                        ]);
                        $item->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
                    }
                }
            }

            $pet = Pet::where('user_id', $customer->id)->first();
            if ($pet && ! Appointment::where('status', 'completed')->exists()) {
                $slots = ['08:30', '10:00', '11:30', '13:30', '15:00', '16:30'];
                foreach (range(0, 11) as $index) {
                    $date = today()->subDays($index % 7);
                    $service = $spaServices[$index % count($spaServices)];
                    $price = $service->prices()->where('min_weight_kg', '<=', $pet->weight_kg)->where('max_weight_kg', '>=', $pet->weight_kg)->value('price');
                    $createdAt = $date->copy()->setTime(8, 0);

                    $appointment = Appointment::create([
                        'booking_code' => 'DEMO-SPA-'.today()->format('Ymd').'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                        'user_id' => $customer->id,
                        'pet_id' => $pet->id,
                        'spa_service_id' => $service->id,
                        'staff_id' => $staff[$index % count($staff)]->id,
                        'appointment_date' => $date->toDateString(),
                        'time_slot' => $slots[$index % count($slots)],
                        'total_price' => $price,
                        'deposit_amount' => $index % 2 === 0 ? round((float) $price * 0.3) : 0,
                        'payment_status' => 'paid',
                        'status' => 'completed',
                    ]);
                    $appointment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
                }
            }

            if (! Review::where('user_id', $customer->id)->exists()) {
                $comments = [
                    'Sản phẩm chất lượng tốt, đóng gói cẩn thận và bé rất thích.',
                    'Giao hàng nhanh, tư vấn đúng nhu cầu chăm sóc của thú cưng.',
                    'Đã mua lại nhiều lần, chất lượng ổn định và giá hợp lý.',
                ];
                foreach ($products as $index => $product) {
                    Review::firstOrCreate(
                        ['user_id' => $customer->id, 'product_id' => $product->id],
                        ['rating' => [5, 4, 5][$index % 3], 'comment' => $comments[$index % 3], 'is_approved' => true]
                    );
                }
            }
        });
    }
}
