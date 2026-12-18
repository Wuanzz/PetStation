<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Category;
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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CatalogExpansionSeeder extends Seeder
{
    public function run(): void
    {
        $this->prepareImageDirectories();

        DB::transaction(function (): void {
            $categories = $this->seedCategories();
            $products = $this->seedProducts($categories);
            $services = $this->seedSpaServices();
            $vouchers = $this->seedVouchers();
            [$customers, $pets, $staff] = $this->seedPeople();

            $this->seedReviews($customers, $products);
            $this->seedOrders($customers, $products, $vouchers);
            $this->seedAppointments($customers, $pets, $staff, $services);
            $this->normalizeImagePaths();
        });

        if (! app()->runningUnitTests()) {
            $this->writeImageManifest();
        }
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $groups = [
            ['Thức ăn & Dinh dưỡng', 'thuc-an-dinh-duong', null],
            ['Hạt khô cho Chó', 'hat-kho-cho-cho', 'thuc-an-dinh-duong'],
            ['Hạt khô cho Mèo', 'hat-kho-cho-meo', 'thuc-an-dinh-duong'],
            ['Pate & Súp thưởng', 'pate-sup-thuong', 'thuc-an-dinh-duong'],
            ['Phụ kiện & Đồ chơi', 'phu-kien-do-choi', null],
            ['Vòng cổ & Dây dắt', 'vong-co-day-dat', 'phu-kien-do-choi'],
            ['Đồ chơi & Trụ cào móng', 'do-choi-tru-cao-mong', 'phu-kien-do-choi'],
            ['Chăm sóc & Vệ sinh', 'cham-soc-ve-sinh', null],
            ['Sữa tắm & Dưỡng lông', 'sua-tam-duong-long', 'cham-soc-ve-sinh'],
            ['Cát vệ sinh & Khay', 'cat-ve-sinh-khay', 'cham-soc-ve-sinh'],
            ['Y tế & Vitamin', 'y-te-vitamin', null],
        ];

        $categories = [];
        foreach ($groups as [$name, $slug, $parentSlug]) {
            $category = Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'parent_id' => $parentSlug ? $categories[$parentSlug]->id : null,
                    'image' => "categories/{$slug}.png",
                    'is_active' => true,
                ]
            );
            $categories[$slug] = $category;
        }

        return $categories;
    }

    /** @param array<string, Category> $categories
     *  @return array<int, Product>
     */
    private function seedProducts(array $categories): array
    {
        $definitions = [
            ['Hạt Royal Canin Mini Adult cho chó trưởng thành', 'hat-kho-cho-cho', 'dog', 'adult', 'nutrition'],
            ['Hạt Ganador vị bò và sữa cho chó con', 'hat-kho-cho-cho', 'dog', 'junior', 'nutrition'],
            ['Hạt SmartHeart Gold cá hồi cho chó lớn tuổi', 'hat-kho-cho-cho', 'dog', 'senior', 'nutrition'],
            ['Hạt Taste of the Wild vị bò rừng cho chó', 'hat-kho-cho-cho', 'dog', 'adult', 'nutrition'],
            ['Hạt Zenith mềm vị cừu cho chó', 'hat-kho-cho-cho', 'dog', 'all', 'nutrition'],
            ['Hạt Natural Core hữu cơ cho chó da nhạy cảm', 'hat-kho-cho-cho', 'dog', 'adult', 'hair_care'],

            ['Hạt Royal Canin Indoor cho mèo nuôi trong nhà', 'hat-kho-cho-meo', 'cat', 'adult', 'nutrition'],
            ['Hạt Me-O Kitten vị cá biển cho mèo con', 'hat-kho-cho-meo', 'cat', 'junior', 'nutrition'],
            ['Hạt Catsrang hỗ trợ tiêu hóa cho mèo', 'hat-kho-cho-meo', 'cat', 'adult', 'nutrition'],
            ['Hạt Nutrience Infusion cho mèo lớn tuổi', 'hat-kho-cho-meo', 'cat', 'senior', 'nutrition'],
            ['Hạt Reflex Plus vị cá hồi cho mèo', 'hat-kho-cho-meo', 'cat', 'all', 'hair_care'],
            ['Hạt ANF Six Free kiểm soát búi lông', 'hat-kho-cho-meo', 'cat', 'adult', 'hair_care'],

            ['Pate cá ngừ và gà xé cho mèo', 'pate-sup-thuong', 'cat', 'all', 'nutrition'],
            ['Pate bò rau củ cho chó trưởng thành', 'pate-sup-thuong', 'dog', 'adult', 'nutrition'],
            ['Súp thưởng cá hồi bổ sung taurine cho mèo', 'pate-sup-thuong', 'cat', 'all', 'nutrition'],
            ['Súp thưởng gà bí đỏ cho chó', 'pate-sup-thuong', 'dog', 'all', 'nutrition'],
            ['Pate Recovery giàu năng lượng dùng chung', 'pate-sup-thuong', 'all', 'senior', 'nutrition'],
            ['Bánh thưởng sấy lạnh ức gà nguyên chất', 'pate-sup-thuong', 'all', 'all', 'nutrition'],

            ['Vòng cổ phản quang Air Mesh', 'vong-co-day-dat', 'all', 'all', 'toy_accessory'],
            ['Dây dắt trợ lực chống giật', 'vong-co-day-dat', 'dog', 'adult', 'toy_accessory'],
            ['Đai yếm chữ H thoáng khí cho mèo', 'vong-co-day-dat', 'cat', 'all', 'toy_accessory'],
            ['Vòng cổ định vị có chuông an toàn', 'vong-co-day-dat', 'cat', 'all', 'toy_accessory'],
            ['Dây dắt cuộn tự động 5 mét', 'vong-co-day-dat', 'dog', 'all', 'toy_accessory'],
            ['Bộ vòng cổ và dây dắt họa tiết cam', 'vong-co-day-dat', 'all', 'all', 'toy_accessory'],

            ['Bóng cao su phát tiếng bền chắc', 'do-choi-tru-cao-mong', 'dog', 'all', 'toy_accessory'],
            ['Đĩa bay silicone mềm huấn luyện chó', 'do-choi-tru-cao-mong', 'dog', 'adult', 'toy_accessory'],
            ['Cần câu lông vũ tương tác cho mèo', 'do-choi-tru-cao-mong', 'cat', 'all', 'toy_accessory'],
            ['Trụ cào móng sisal hình xương rồng', 'do-choi-tru-cao-mong', 'cat', 'all', 'toy_accessory'],
            ['Đồ chơi ngửi tìm thức ăn thông minh', 'do-choi-tru-cao-mong', 'all', 'adult', 'toy_accessory'],
            ['Hầm vải ba nhánh cho mèo vận động', 'do-choi-tru-cao-mong', 'cat', 'junior', 'toy_accessory'],

            ['Sữa tắm thảo mộc khử mùi dưỡng lông', 'sua-tam-duong-long', 'all', 'all', 'hair_care'],
            ['Sữa tắm yến mạch cho da nhạy cảm', 'sua-tam-duong-long', 'dog', 'all', 'hair_care'],
            ['Sữa tắm mèo dịu nhẹ không cay mắt', 'sua-tam-duong-long', 'cat', 'all', 'hair_care'],
            ['Xịt dưỡng lông tinh dầu bưởi', 'sua-tam-duong-long', 'all', 'adult', 'hair_care'],
            ['Dung dịch tắm khô khử mùi nhanh', 'sua-tam-duong-long', 'all', 'senior', 'hair_care'],
            ['Lược chải lông rụng nút bấm', 'sua-tam-duong-long', 'all', 'all', 'hair_care'],

            ['Cát đậu nành vón nhanh hương sữa', 'cat-ve-sinh-khay', 'cat', 'all', 'flea_control'],
            ['Cát bentonite than hoạt tính khử mùi', 'cat-ve-sinh-khay', 'cat', 'all', 'flea_control'],
            ['Cát hữu cơ giấy tái chế ít bụi', 'cat-ve-sinh-khay', 'cat', 'all', 'flea_control'],
            ['Khay vệ sinh thành cao chống văng', 'cat-ve-sinh-khay', 'cat', 'all', 'toy_accessory'],
            ['Nhà vệ sinh mèo cửa lật khử mùi', 'cat-ve-sinh-khay', 'cat', 'adult', 'toy_accessory'],
            ['Xẻng xúc cát cán dài tiện lợi', 'cat-ve-sinh-khay', 'cat', 'all', 'toy_accessory'],

            ['Vitamin tổng hợp Pet Multi Daily', 'y-te-vitamin', 'all', 'all', 'nutrition'],
            ['Dầu cá Omega 3 hỗ trợ da lông', 'y-te-vitamin', 'all', 'adult', 'hair_care'],
            ['Viên nhai phòng ve rận thảo mộc', 'y-te-vitamin', 'dog', 'adult', 'flea_control'],
            ['Nhỏ gáy kiểm soát bọ chét cho mèo', 'y-te-vitamin', 'cat', 'adult', 'flea_control'],
            ['Men vi sinh hỗ trợ tiêu hóa', 'y-te-vitamin', 'all', 'junior', 'nutrition'],
            ['Canxi nano hỗ trợ xương khớp', 'y-te-vitamin', 'all', 'senior', 'nutrition'],
        ];

        $variantLabels = [
            'hat-kho-cho-cho' => ['Túi 500g', 'Túi 1.5kg', 'Túi 5kg'],
            'hat-kho-cho-meo' => ['Túi 500g', 'Túi 1.5kg', 'Túi 5kg'],
            'pate-sup-thuong' => ['Gói lẻ', 'Combo 6 gói', 'Combo 12 gói'],
            'vong-co-day-dat' => ['Kích cỡ S', 'Kích cỡ M', 'Kích cỡ L'],
            'do-choi-tru-cao-mong' => ['Kích cỡ S', 'Kích cỡ M', 'Kích cỡ L'],
            'sua-tam-duong-long' => ['Dung tích nhỏ', 'Dung tích vừa', 'Dung tích lớn'],
            'cat-ve-sinh-khay' => ['Gói nhỏ', 'Gói tiêu chuẩn', 'Gói tiết kiệm'],
            'y-te-vitamin' => ['Hộp 30 viên', 'Hộp 60 viên', 'Hộp 90 viên'],
        ];

        $products = [];
        foreach ($definitions as $index => [$name, $categorySlug, $species, $age, $careTag]) {
            $number = $index + 1;
            $slug = Str::slug($name);
            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categories[$categorySlug]->id,
                    'name' => $name,
                    'description' => "{$name} được PetStation tuyển chọn, nguồn gốc rõ ràng và phù hợp nhu cầu chăm sóc thú cưng hằng ngày.",
                    'thumbnail' => "products/{$slug}.png",
                    'target_species' => $species,
                    'target_age' => $age,
                    'care_tag' => $careTag,
                    'is_featured' => $number % 7 === 0 || $number <= 4,
                    'is_active' => true,
                ]
            );

            $basePrice = 49000 + (($number * 23000) % 430000);
            foreach ($variantLabels[$categorySlug] as $variantIndex => $variantName) {
                $price = (int) (round(($basePrice * (1 + $variantIndex * 0.72)) / 1000) * 1000);
                ProductVariant::updateOrCreate(
                    ['sku' => sprintf('PS2-%03d-%s', $number, chr(65 + $variantIndex))],
                    [
                        'product_id' => $product->id,
                        'variant_name' => $variantName,
                        'price' => $price,
                        'sale_price' => ($number + $variantIndex) % 3 === 0 ? (int) (floor($price * 0.88 / 1000) * 1000) : null,
                        'stock_quantity' => 18 + (($number * 11 + $variantIndex * 17) % 103),
                    ]
                );
            }

            $products[] = $product;
        }

        $baseCategoryAssignments = [
            'hat-dinh-duong-royal-canin-cho-cho' => 'hat-kho-cho-cho',
            'pate-ca-ngu-ga-xe-cho-meo' => 'pate-sup-thuong',
            'sua-tam-thao-moc-duong-long' => 'sua-tam-duong-long',
        ];

        foreach ($baseCategoryAssignments as $productSlug => $targetCategorySlug) {
            if (isset($categories[$targetCategorySlug])) {
                Product::where('slug', $productSlug)
                    ->update(['category_id' => $categories[$targetCategorySlug]->id]);
            }
        }

        return $products;
    }

    /** @return array<int, SpaService> */
    private function seedSpaServices(): array
    {
        $definitions = [
            ['Tắm vệ sinh cơ bản', 'tam-ve-sinh-co-ban', 'Làm sạch dịu nhẹ, vệ sinh tai và sấy khô đúng kỹ thuật.', 45, 'hair_care', [120000, 160000, 220000, 300000]],
            ['Tắm khử mùi & Dưỡng lông mượt', 'tam-khu-mui-duong-long-muot', 'Khử mùi chuyên sâu kết hợp dầu xả dưỡng lông mềm mượt.', 60, 'hair_care', [170000, 230000, 310000, 410000]],
            ['Cắt tỉa tạo kiểu thẩm mỹ', 'cat-tia-tao-kieu-tham-my', 'Tạo kiểu theo giống và tình trạng bộ lông bởi groomer chuyên nghiệp.', 90, 'hair_care', [280000, 380000, 520000, 690000]],
            ['Combo Spa toàn diện 7 bước', 'combo-spa-toan-dien-7-buoc', 'Quy trình 7 bước từ làm sạch, chăm sóc da lông đến vệ sinh hoàn thiện.', 105, 'hair_care', [350000, 470000, 620000, 820000]],
            ['Vệ sinh tai – Cắt mài móng', 've-sinh-tai-cat-mai-mong', 'Vệ sinh tai và cắt mài móng an toàn, hạn chế căng thẳng cho bé.', 30, 'toy_accessory', [90000, 110000, 140000, 180000]],
            ['Gói trị ve rận & Phục hồi da', 'tri-ve-ran-phuc-hoi-da', 'Làm sạch ve rận, làm dịu da và hướng dẫn chăm sóc tại nhà.', 75, 'flea_control', [240000, 320000, 430000, 560000]],
        ];
        $ranges = [[0, 4.99], [5, 10], [10.01, 20], [20.01, 99.99]];

        $services = [];
        foreach ($definitions as [$name, $slug, $description, $duration, $careTag, $prices]) {
            $service = SpaService::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'duration_minutes' => $duration,
                    'related_care_tag' => $careTag,
                    'image' => "spa-services/{$slug}.png",
                    'is_active' => true,
                ]
            );

            foreach ($ranges as $index => [$min, $max]) {
                SpaServicePrice::updateOrCreate(
                    ['spa_service_id' => $service->id, 'min_weight_kg' => $min, 'max_weight_kg' => $max],
                    ['price' => $prices[$index]]
                );
            }
            $services[] = $service;
        }

        SpaService::where('slug', 'combo-tam-goi-ve-sinh-8-buoc')->update(['is_active' => false]);
        SpaService::where('slug', 'cat-tia-tao-kieu-grooming')->update(['is_active' => false]);

        return $services;
    }

    /** @return array<int, Voucher> */
    private function seedVouchers(): array
    {
        $definitions = [
            ['PETSTATION10', 'percent', 10, 100000, 50000, 300],
            ['WELCOME50K', 'fixed', 50000, 399000, null, 200],
            ['SPA15', 'percent', 15, 300000, 120000, 150],
            ['FREESHIP30', 'fixed', 30000, 249000, null, 500],
            ['VIP20', 'percent', 20, 1000000, 250000, 100],
        ];

        $vouchers = [];
        foreach ($definitions as [$code, $type, $value, $minimum, $maximum, $limit]) {
            $vouchers[] = Voucher::updateOrCreate(
                ['code' => $code],
                [
                    'discount_type' => $type,
                    'discount_value' => $value,
                    'min_order_amount' => $minimum,
                    'max_discount' => $maximum,
                    'usage_limit' => $limit,
                    'expires_at' => today()->addYear()->endOfDay(),
                ]
            );
        }

        return $vouchers;
    }

    /** @return array{0: array<int, User>, 1: array<int, Pet>, 2: array<int, User>} */
    private function seedPeople(): array
    {
        $staff = User::spaStaff()->where('is_active', true)->orderBy('id')->get()->all();
        if ($staff === []) {
            $staff[] = User::updateOrCreate(
                ['email' => 'spa.staff@petstation.vn'],
                [
                    'name' => 'Chuyên viên Spa PetStation',
                    'password' => Hash::make('12345678'),
                    'phone' => '0901000099',
                    'role' => User::ROLE_STAFF,
                    'staff_department' => User::DEPARTMENT_SPA,
                    'is_active' => true,
                ]
            );
        }

        $names = ['Nguyễn An Nhiên', 'Trần Gia Hân', 'Lê Nhật Minh', 'Phạm Tú Anh', 'Võ Hoàng Nam', 'Đỗ Khánh Linh'];
        $breeds = [['dog', 'Poodle'], ['cat', 'Mèo Anh lông ngắn'], ['dog', 'Corgi'], ['cat', 'Mèo Xiêm'], ['dog', 'Golden Retriever'], ['cat', 'Mèo mướp']];
        $virtualTypes = ['poodle', 'anh_long_ngan', 'corgi', 'tai_cup', 'cho_co_vang', 'meo_muop'];
        $customers = [];
        $pets = [];

        foreach ($names as $index => $name) {
            $number = $index + 1;
            $customer = User::updateOrCreate(
                ['email' => "phase2.customer{$number}@petstation.vn"],
                [
                    'name' => $name,
                    'password' => Hash::make('12345678'),
                    'phone' => '09120000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                    'address' => (20 + $number)." Đường Hoa Sứ, TP.HCM",
                    'role' => 'customer',
                    'is_active' => true,
                ]
            );
            [$species, $breed] = $breeds[$index];
            $pet = Pet::updateOrCreate(
                ['user_id' => $customer->id, 'name' => ['Bơ', 'Mây', 'Đậu', 'Miu', 'Nâu', 'Bánh Bao'][$index]],
                [
                    'species' => $species,
                    'breed' => $breed,
                    'age_months' => 10 + $index * 7,
                    'weight_kg' => [4.2, 5.8, 11.4, 3.9, 22.5, 6.1][$index],
                    'health_note' => 'Theo dõi sức khỏe định kỳ tại PetStation.',
                    'virtual_pet_type' => $virtualTypes[$index],
                    'is_active_pet' => true,
                ]
            );
            $customers[] = $customer;
            $pets[] = $pet;
        }

        return [$customers, $pets, $staff];
    }

    /** @param array<int, User> $customers
     *  @param array<int, Product> $products
     */
    private function seedReviews(array $customers, array $products): void
    {
        $comments = [
            'Sản phẩm đúng mô tả, đóng gói kỹ và bé nhà mình rất thích.',
            'Chất lượng tốt, tư vấn phù hợp với độ tuổi và thể trạng của bé.',
            'Giao hàng nhanh, bao bì nguyên vẹn, mình sẽ tiếp tục ủng hộ.',
            'Bé hợp sản phẩm, dùng đều đặn thấy sức khỏe và bộ lông cải thiện.',
            'Giá hợp lý, hướng dẫn sử dụng rõ ràng và đội ngũ hỗ trợ nhiệt tình.',
        ];

        foreach (range(0, 29) as $index) {
            $customer = $customers[$index % count($customers)];
            $product = $products[$index];
            $review = Review::updateOrCreate(
                ['user_id' => $customer->id, 'product_id' => $product->id],
                ['rating' => [5, 4, 5, 4, 5][$index % 5], 'comment' => $comments[$index % count($comments)], 'is_approved' => true]
            );
            $date = today()->subDays($index % 14)->setTime(9 + ($index % 8), 10);
            $review->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
        }
    }

    /** @param array<int, User> $customers
     *  @param array<int, Product> $products
     *  @param array<int, Voucher> $vouchers
     */
    private function seedOrders(array $customers, array $products, array $vouchers): void
    {
        $variants = ProductVariant::whereIn('product_id', collect($products)->pluck('id'))->orderBy('sku')->get();

        foreach (range(1, 22) as $number) {
            $customer = $customers[($number - 1) % count($customers)];
            $date = today()->subDays(($number - 1) % 14)->setTime(8 + ($number % 10), ($number % 2) * 30);
            $selected = collect([$variants[($number * 3) % $variants->count()], $variants[($number * 3 + 11) % $variants->count()]])->unique('id');
            $subtotal = $selected->values()
                ->map(fn (ProductVariant $variant, int $index) => (float) ($variant->sale_price ?? $variant->price) * (1 + (($number + $index) % 2)))
                ->sum();
            $voucher = $number % 4 === 0 ? $vouchers[0] : null;
            $discount = $voucher ? min(50000, round($subtotal * 0.1)) : 0;
            $status = ['completed', 'completed', 'shipping', 'confirmed', 'pending'][$number % 5];

            $order = Order::updateOrCreate(
                ['order_code' => sprintf('EXP-PH2-%03d', $number)],
                [
                    'user_id' => $customer->id,
                    'voucher_id' => $voucher?->id,
                    'receiver_name' => $customer->name,
                    'receiver_phone' => $customer->phone,
                    'shipping_address' => $customer->address,
                    'note' => 'Dữ liệu lịch sử 14 ngày phục vụ báo cáo vận hành.',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'total_amount' => $subtotal - $discount,
                    'payment_method' => ['cod', 'vietqr', 'vnpay'][$number % 3],
                    'payment_status' => $status === 'pending' ? 'unpaid' : 'paid',
                    'order_status' => $status,
                ]
            );
            $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save();

            foreach ($selected->values() as $index => $variant) {
                $item = OrderItem::updateOrCreate(
                    ['order_id' => $order->id, 'product_variant_id' => $variant->id],
                    ['quantity' => 1 + (($number + $index) % 2), 'unit_price' => $variant->sale_price ?? $variant->price]
                );
                $item->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
            }
        }
    }

    /** @param array<int, User> $customers
     *  @param array<int, Pet> $pets
     *  @param array<int, User> $staff
     *  @param array<int, SpaService> $services
     */
    private function seedAppointments(array $customers, array $pets, array $staff, array $services): void
    {
        $slots = ['08:00', '09:30', '11:00', '13:30', '15:00', '16:30'];
        foreach (range(1, 16) as $number) {
            $index = ($number - 1) % count($customers);
            $customer = $customers[$index];
            $pet = $pets[$index];
            $service = $services[($number - 1) % count($services)];
            $date = today()->subDays(($number - 1) % 14);
            $price = $service->prices()->where('min_weight_kg', '<=', $pet->weight_kg)->where('max_weight_kg', '>=', $pet->weight_kg)->value('price');
            $status = ['completed', 'completed', 'confirmed', 'pending'][$number % 4];

            $appointment = Appointment::updateOrCreate(
                ['booking_code' => sprintf('EXP-SPA-%03d', $number)],
                [
                    'user_id' => $customer->id,
                    'pet_id' => $pet->id,
                    'spa_service_id' => $service->id,
                    'staff_id' => $staff[($number - 1) % count($staff)]->id,
                    'appointment_date' => $date->toDateString(),
                    'time_slot' => $slots[($number - 1) % count($slots)],
                    'total_price' => $price,
                    'deposit_amount' => $number % 3 === 0 ? round((float) $price * 0.3) : 0,
                    'payment_status' => $status === 'pending' ? 'deposited' : 'paid',
                    'status' => $status,
                ]
            );
            $createdAt = $date->copy()->setTime(7, 30);
            $appointment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }
    }

    private function prepareImageDirectories(): void
    {
        foreach (['categories', 'products', 'spa-services'] as $directory) {
            $path = storage_path("app/public/{$directory}");
            File::ensureDirectoryExists($path);
            File::put("{$path}/.gitkeep", '');
        }
    }

    private function normalizeImagePaths(): void
    {
        Category::query()->each(fn (Category $category) => $category->update(['image' => "categories/{$category->slug}.png"]));
        Product::query()->each(fn (Product $product) => $product->update(['thumbnail' => "products/{$product->slug}.png"]));
        SpaService::query()->each(fn (SpaService $service) => $service->update(['image' => "spa-services/{$service->slug}.png"]));
    }

    private function writeImageManifest(): void
    {
        $lines = [
            '# IMAGE MANIFEST — PetStation',
            '',
            '> File này được tạo tự động bởi `CatalogExpansionSeeder`. Đặt ảnh PNG đúng đường dẫn bên dưới rồi chạy `php artisan storage:link` nếu chưa tạo symbolic link.',
            '',
            '## Danh mục',
            '',
            '| Tên mục | Mã slug | Đường dẫn file `.png` cần đặt |',
            '|---|---|---|',
        ];
        Category::orderBy('name')->get()->each(function (Category $category) use (&$lines): void {
            $lines[] = "| {$category->name} | `{$category->slug}` | `storage/app/public/{$category->image}` |";
        });

        array_push($lines, '', '## Sản phẩm', '', '| Tên mục | Mã slug | Đường dẫn file `.png` cần đặt |', '|---|---|---|');
        Product::orderBy('name')->get()->each(function (Product $product) use (&$lines): void {
            $lines[] = "| {$product->name} | `{$product->slug}` | `storage/app/public/{$product->thumbnail}` |";
        });

        array_push($lines, '', '## Dịch vụ Spa', '', '| Tên mục | Mã slug | Đường dẫn file `.png` cần đặt |', '|---|---|---|');
        SpaService::orderBy('name')->get()->each(function (SpaService $service) use (&$lines): void {
            $lines[] = "| {$service->name} | `{$service->slug}` | `storage/app/public/{$service->image}` |";
        });

        File::put(base_path('IMAGE_MANIFEST.md'), implode(PHP_EOL, $lines).PHP_EOL);
    }
}
