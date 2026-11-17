<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tạo tài khoản Admin, 2 Staff và 1 Customer
        User::create([
            'name' => 'Quản trị viên PetStation',
            'email' => 'admin@petstation.vn',
            'password' => Hash::make('12345678'),
            'phone' => '0901000001',
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Nhân viên Spa Lan Anh',
            'email' => 'staff1@petstation.vn',
            'password' => Hash::make('12345678'),
            'phone' => '0901000002',
            'role' => 'staff',
        ]);

        User::create([
            'name' => 'Nhân viên Kho Minh Tuấn',
            'email' => 'staff2@petstation.vn',
            'password' => Hash::make('12345678'),
            'phone' => '0901000003',
            'role' => 'staff',
        ]);

        $customer = User::create([
            'name' => 'Minh Quân',
            'email' => 'customer@petstation.vn',
            'password' => Hash::make('12345678'),
            'phone' => '0909888777',
            'address' => '280 An Dương Vương, Quận 5, TP.HCM',
            'role' => 'customer',
        ]);

        // 2. Tạo sẵn 1 Hồ sơ thú cưng kèm Pet ảo cho Customer
        Pet::create([
            'user_id' => $customer->id,
            'name' => 'Mochi',
            'species' => 'dog',
            'breed' => 'Corgi',
            'age_months' => 14,
            'weight_kg' => 11.5,
            'health_note' => 'Lông dày, hay rụng lông mùa hè',
            'virtual_pet_type' => 'corgi_dog',
            'is_active_pet' => true,
        ]);

        // 3. Danh mục & Sản phẩm kèm biến thể
        $catFood = Category::create(['name' => 'Thức ăn dinh dưỡng', 'slug' => 'thuc-an-dinh-duong']);
        $catGroom = Category::create(['name' => 'Chăm sóc & Vệ sinh', 'slug' => 'cham-soc-ve-sinh']);
        $catToy = Category::create(['name' => 'Phụ kiện & Đồ chơi', 'slug' => 'phu-kien-do-choi']);

        $p1 = Product::create([
            'category_id' => $catFood->id,
            'name' => 'Hạt dinh dưỡng Royal Canin Cho Chó Trưởng Thành',
            'slug' => 'hat-dinh-duong-royal-canin-cho-cho',
            'description' => 'Cung cấp đầy đủ đạm và Omega 3-6 giúp mượt lông, chắc khỏe xương khớp.',
            'target_species' => 'dog',
            'target_age' => 'adult',
            'care_tag' => 'nutrition',
            'is_featured' => true,
        ]);
        ProductVariant::create(['product_id' => $p1->id, 'sku' => 'RC-DOG-1.5', 'variant_name' => 'Túi 1.5kg', 'price' => 320000, 'sale_price' => 289000, 'stock_quantity' => 50]);
        ProductVariant::create(['product_id' => $p1->id, 'sku' => 'RC-DOG-4.0', 'variant_name' => 'Túi 4kg', 'price' => 750000, 'sale_price' => null, 'stock_quantity' => 25]);

        $p2 = Product::create([
            'category_id' => $catFood->id,
            'name' => 'Pate Cá Ngừ & Gà Xé Cho Mèo Mọi Lứa Tuổi',
            'slug' => 'pate-ca-ngu-ga-xe-cho-meo',
            'description' => 'Bổ sung nước và Taurine tốt cho thị lực và hệ tiêu hóa của mèo.',
            'target_species' => 'cat',
            'target_age' => 'all',
            'care_tag' => 'nutrition',
            'is_featured' => true,
        ]);
        ProductVariant::create(['product_id' => $p2->id, 'sku' => 'PATE-CAT-80G', 'variant_name' => 'Lon 80g', 'price' => 25000, 'sale_price' => 20000, 'stock_quantity' => 120]);

        $p3 = Product::create([
            'category_id' => $catGroom->id,
            'name' => 'Sữa Tắm Thảo Mộc Khử Mùi & Dưỡng Lông Mềm Mượt',
            'slug' => 'sua-tam-thao-moc-duong-long',
            'description' => 'Chiết xuất nha đam và tinh dầu bưởi giảm rụng lông, an toàn cho da nhạy cảm.',
            'target_species' => 'all',
            'target_age' => 'all',
            'care_tag' => 'hair_care',
            'is_featured' => true,
        ]);
        ProductVariant::create(['product_id' => $p3->id, 'sku' => 'SHAMPOO-500', 'variant_name' => 'Chai 500ml', 'price' => 185000, 'sale_price' => 155000, 'stock_quantity' => 40]);

        // 4. Mã giảm giá mẫu
        Voucher::create([
            'code' => 'PETSTATION10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 100000,
            'max_discount' => 50000,
            'usage_limit' => 100,
            'expires_at' => now()->addMonths(3),
        ]);

        // 5. Dịch vụ Spa & Bảng giá theo cân nặng
        $spa1 = SpaService::create([
            'name' => 'Combo Tắm Gội & Vệ Sinh Toàn Diện (8 Bước)',
            'slug' => 'combo-tam-goi-ve-sinh-8-buoc',
            'description' => 'Tắm sục ozone, vắt tuyến hôi, vệ sinh tai, cắt mài móng và sấy chải bông lông.',
            'duration_minutes' => 60,
            'related_care_tag' => 'hair_care',
        ]);
        SpaServicePrice::create(['spa_service_id' => $spa1->id, 'min_weight_kg' => 0, 'max_weight_kg' => 5, 'price' => 150000]);
        SpaServicePrice::create(['spa_service_id' => $spa1->id, 'min_weight_kg' => 5.01, 'max_weight_kg' => 15, 'price' => 250000]);
        SpaServicePrice::create(['spa_service_id' => $spa1->id, 'min_weight_kg' => 15.01, 'max_weight_kg' => 50, 'price' => 380000]);

        $spa2 = SpaService::create([
            'name' => 'Cắt Tỉa Tạo Kiểu Chuyên Nghiệp (Grooming)',
            'slug' => 'cat-tia-tao-kieu-grooming',
            'description' => 'Bao gồm tắm vệ sinh và cắt tỉa tạo kiểu theo giống (Poodle, Corgi, Phốc sóc, Mèo Anh...).',
            'duration_minutes' => 90,
            'related_care_tag' => 'hair_care',
        ]);
        SpaServicePrice::create(['spa_service_id' => $spa2->id, 'min_weight_kg' => 0, 'max_weight_kg' => 5, 'price' => 300000]);
        SpaServicePrice::create(['spa_service_id' => $spa2->id, 'min_weight_kg' => 5.01, 'max_weight_kg' => 15, 'price' => 450000]);
        SpaServicePrice::create(['spa_service_id' => $spa2->id, 'min_weight_kg' => 15.01, 'max_weight_kg' => 50, 'price' => 620000]);
    }
}