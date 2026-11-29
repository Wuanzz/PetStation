# PROJECT SPECIFICATION: PETSTATION — E-COMMERCE & SPA BOOKING PLATFORM

## 1. TỔNG QUAN ĐỀ TÀI & MỤC TIÊU

* **Tên hệ thống:** PetStation — Website thương mại điện tử kinh doanh đồ dùng, phụ kiện và đặt lịch dịch vụ chăm sóc thú cưng trực tuyến.

* **Mô hình kinh doanh:** B2C (Business-to-Consumer) kết hợp bán lẻ sản phẩm vật lý (đa biến thể SKU) và đặt lịch dịch vụ Spa/Grooming theo thời gian thực.

* **Đối tượng người dùng & Phân quyền (RBAC 3 cấp):**

  * **Khách vãng lai (Guest):** Xem sản phẩm, dịch vụ Spa, thêm sản phẩm vào giỏ hàng tạm (Session). Bắt buộc đăng nhập khi thanh toán, tạo hồ sơ thú cưng hoặc đặt lịch Spa.

  * **Khách hàng (`customer`):** Quản lý hồ sơ cá nhân & thú cưng, tương tác thú cưng ảo trên màn hình, mua sắm & thanh toán trực tuyến, theo dõi đơn hàng, đánh giá sản phẩm đã mua, đặt & quản lý lịch hẹn Spa.

  * **Nhân viên (`staff`):** Vận hành đơn hàng (xác nhận, cập nhật giao hàng, đối soát chuyển khoản), điều phối lịch hẹn Spa (check-in, cập nhật trạng thái chăm sóc), tra cứu hồ sơ thú cưng của khách. Bị khóa quyền truy cập doanh thu, cấu hình giá, voucher, quản lý tài khoản.

  * **Quản trị viên (`admin`):** Toàn quyền vận hành của `staff`, kèm quản lý CRUD Danh mục, Sản phẩm & Biến thể, Dịch vụ Spa & Bảng giá cân nặng, Mã giảm giá (Voucher), Kiểm duyệt đánh giá, Phân quyền tài khoản và Xem Dashboard thống kê doanh thu.

## 2. TECH STACK & TRẠNG THÁI CODEBASE HIỆN TẠI (AGENT CONTEXT)

### 2.1. Công nghệ sử dụng

* **Backend:** PHP 8.2+, Laravel 11 (MVC, Eloquent ORM, Blade Template, Custom Middleware), chạy trên XAMPP (Apache + MySQL).

* **Frontend:** HTML5, TailwindCSS (Responsive), Alpine.js (tương tác giỏ hàng, lọc sản phẩm, chọn biến thể, chọn time-slot Spa, điều khiển Screen Pet), Chart.js (biểu đồ thống kê Admin).

* **Tích hợp thanh toán:** Thanh toán khi nhận hàng (`COD`), Chuyển khoản tự động (`VietQR API`), Cổng thanh toán trực tuyến (`VNPay Sandbox API`).

### 2.2. Những thành phần ĐÃ HOÀN THÀNH (KHÔNG được tạo lại hay ghi đè)

1. **Project & Auth:** Đã khởi tạo Laravel 11 + Laravel Breeze (Blade + Alpine + Tailwind), đã chạy `npm run build`.

2. **Database & Models:** Toàn bộ **11 bảng Migrations** và **12 Eloquent Models** (`User`, `Pet`, `Category`, `Product`, `ProductVariant`, `Review`, `Order`, `OrderItem`, `Voucher`, `SpaService`, `SpaServicePrice`, `Appointment`) đã hoàn thiện đầy đủ `$fillable`, `$casts` và Relationships.

3. **Middleware Phân quyền:** `RoleMiddleware` (alias `'role'`) đã đăng ký và hoạt động với cột `users.role` (`customer`, `staff`, `admin`).

4. **Seeder Dữ liệu khởi tạo:** Đã có tài khoản mẫu (`admin@petstation.vn`, `staff1@petstation.vn`, `customer@petstation.vn` — mật khẩu `12345678`) và dữ liệu sản phẩm/dịch vụ mẫu.

5. **Layout gốc:** Đã có `resources/views/layouts/client.blade.php` (Storefront) và `resources/views/layouts/admin.blade.php` (Dashboard).

### 2.3. Lược đồ Cơ sở dữ liệu (Database Schema — Tên bảng & cột chính xác)

AI Agent **BẮT BUỘC** sử dụng đúng tên bảng và tên cột dưới đây:

* `users`: `id, name, email, password, phone, address, role (customer|staff|admin), is_active`

* `pets`: `id, user_id, name, species (dog|cat|other), breed, age_months, weight_kg, health_note, virtual_pet_type, is_active_pet`

* `categories`: `id, parent_id, name, slug, image, is_active`

* `products`: `id, category_id, name, slug, description, thumbnail, target_species (dog|cat|all), target_age (junior|adult|senior|all), care_tag, is_featured, is_active`

* `product_variants`: `id, product_id, sku, variant_name, price, sale_price, stock_quantity`

* `reviews`: `id, user_id, product_id, rating, comment, is_approved`

* `vouchers`: `id, code, discount_type (percent|fixed), discount_value, min_order_amount, max_discount, usage_limit, used_count, expires_at`

* `orders`: `id, user_id, voucher_id, order_code, receiver_name, receiver_phone, shipping_address, note, subtotal, discount_amount, total_amount, payment_method (cod|vietqr|vnpay), payment_status (unpaid|paid|refunded), order_status (pending|confirmed|shipping|completed|cancelled)`

* `order_items`: `id, order_id, product_variant_id, quantity, unit_price`

* `spa_services`: `id, name, slug, description, duration_minutes, related_care_tag, image, is_active`

* `spa_service_prices`: `id, spa_service_id, min_weight_kg, max_weight_kg, price`

* `appointments`: `id, user_id, pet_id, spa_service_id, staff_id, appointment_code, appointment_date, time_slot, total_price, payment_status (unpaid|deposited|paid), status (pending|confirmed|in_progress|completed|cancelled), note`

### 2.4. Biến môi trường cấu hình thanh toán (`.env` & `config/services.php`)

* **VietQR:** `VIETQR_BANK_ID`, `VIETQR_ACCOUNT_NO`, `VIETQR_ACCOUNT_NAME`

* **VNPay Sandbox:** `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_URL`, `VNPAY_RETURN_URL`

### 2.5. Quy tắc Ràng buộc Coding (Agent Guardrails)

1. **Ngôn ngữ hiển thị:** 100% tiếng Việt có dấu trên toàn bộ giao diện (View), thông báo lỗi (Validation) và thông báo trạng thái (Flash Message).

2. **Tổ chức Controller:**

   * Phân hệ khách hàng đặt tại `App\Http\Controllers\Client\...`

   * Phân hệ quản trị/nhân viên đặt tại `App\Http\Controllers\Admin\...`

3. **Bảo mật & Toàn vẹn dữ liệu:**

   * Mọi thao tác xem/sửa/xóa tài nguyên cá nhân của khách (`pets`, `orders`, `appointments`) bắt buộc ràng buộc `user_id === Auth::id()` (chống IDOR).

   * Các thao tác thay đổi tồn kho, kích hoạt `is_active_pet`, tạo đơn hàng, hủy đơn hoàn kho và đặt lịch Spa chống trùng giờ bắt buộc bọc trong `DB::transaction(...)`.

   * Nhóm route `/admin/*` bắt buộc đi qua `middleware(['auth', 'role:admin,staff'])`; các route chỉ dành cho Admin gắn thêm `middleware('role:admin')`.

4. **Lưu trữ File Upload:** Dùng `Storage::disk('public')` (lưu ảnh vào `products/`, `categories/`, `spa-services/`).

5. **Quy trình triển khai:** Thực hiện tuần tự từ **Module 1** $\rightarrow$ **Module 6**. Sau mỗi module phải kiểm tra `php artisan route:list` và đảm bảo không lỗi cú pháp trước khi chuyển sang module tiếp theo.

6. **Xử lý Tài nguyên Ảnh & GIF chưa có sẵn (Placeholder & Fallback Rules):**

   * Hiện tại các thư mục chứa ảnh sản phẩm, danh mục, dịch vụ Spa (`storage/app/public/products/`, `categories/`, `spa-services/`) và 48 file GIF thú cưng ảo (`public/images/pets/<virtual_pet_type>/*.gif`) **chưa có file ảnh thực tế** (chỉ tạo sẵn cấu trúc thư mục trống + file `.gitkeep`).

   * AI Agent **KHÔNG được tự ý tải ảnh từ Internet** hay thay đổi quy chuẩn đặt tên file/thư mục đã chốt. Thay vào đó, hãy code đầy đủ logic đọc đường dẫn file chuẩn như bình thường, đồng thời bắt buộc tích hợp **cơ chế Fallback an toàn** trên giao diện:

     * **Đối với Screen Pet GIF (`virtual-pet.blade.php` & Form chọn Pet):** Luôn trỏ `src` tới `/images/pets/{virtual_pet_type}/{state}.gif`. Sử dụng sự kiện `@error` (Alpine.js) hoặc `onerror` để tự động ẩn thẻ `<img>` bị thiếu file và hiển thị khối **Placeholder CSS/SVG hoặc Emoji đại diện kèm nhãn trạng thái** (VD: `[corgi - walking]`) để giao diện chạy mượt, test được đầy đủ 4 trạng thái mà không báo lỗi 404 vỡ khung. Khi người dùng chép file `.gif` thật vào đúng thư mục, hệ thống tự động nhận diện mà không cần sửa code.

     * **Đối với Ảnh Sản phẩm / Danh mục / Dịch vụ Spa:** Nếu cột ảnh trong DB bị `null` hoặc file không tồn tại trên ổ đĩa (`!Storage::disk('public')->exists(...)`), tự động hiển thị khung **Placeholder SVG/Tailwind** sạch đẹp mang màu sắc PetStation (tuyệt đối không để ảnh vỡ).

## 3. ĐẶC TẢ CHI TIẾT 6 MODULE TRIỂN KHAI

### MODULE 1: QUẢN LÝ TÀI KHOẢN, HỒ SƠ THÚ CƯNG & THÚ CƯNG ẢO TƯƠNG TÁC (SCREEN PET)

#### 3.1.1. Danh mục 12 Nhân vật & Quy chuẩn thư mục GIF Animation

* Khai báo tập trung tại `config/pets.php` gồm **6 giống Chó** và **6 giống Mèo** (ưu tiên giống bản địa Việt Nam trước, giống ngoại nhập sau):

  * **Nhóm Chó (`species = 'dog'`):**

    1. `cho_co_vang` — Chó Cỏ Vàng (Chó Ta) *(Việt Nam)*

    2. `phu_quoc` — Chó Phú Quốc *(Việt Nam)*

    3. `bac_ha` — Chó Bắc Hà *(Việt Nam)*

    4. `corgi` — Chó Corgi *(Ngoại nhập)*

    5. `poodle` — Chó Poodle *(Ngoại nhập)*

    6. `husky` — Chó Husky *(Ngoại nhập)*

  * **Nhóm Mèo (`species = 'cat'`):**

    1. `meo_muop` — Mèo Mướp Ta *(Việt Nam)*

    2. `meo_tam_the` — Mèo Tam Thể *(Việt Nam)*

    3. `meo_vang` — Mèo Vàng / Mèo Cam Ta *(Việt Nam)*

    4. `anh_long_ngan` — Mèo Anh Lông Ngắn *(Ngoại nhập)*

    5. `tai_cup` — Mèo Tai Cụp *(Ngoại nhập)*

    6. `ba_tu` — Mèo Ba Tư *(Ngoại nhập)*

* **Cấu trúc lưu trữ 48 file GIF trong `public/images/pets/<virtual_pet_type>/`:**
  Mỗi nhân vật gồm đúng 4 file GIF tương ứng 4 trạng thái hành động (thư mục ban đầu để trống chờ bổ sung ảnh thật):

  * `walking.gif`: Đi ngang qua lại

  * `idle.gif`: Đứng nghỉ, nhún nhẹ

  * `happy.gif`: Vui vẻ và vẩy đuôi khi được click

  * `sleeping.gif`: Ngủ zzz
    *(Tích hợp cơ chế Fallback theo Quy tắc 2.5.6: tự động hiển thị Placeholder đại diện kèm nhãn trạng thái nếu chưa có file `.gif` thực tế trong thư mục để không bao giờ lỗi vỡ ảnh).*

#### 3.1.2. Chi tiết chức năng Module 1

* **Phân hệ Khách hàng (`Client\PetController`):**

  * `/my-pets`: Cập nhật nhanh SĐT (`phone`) và địa chỉ giao hàng mặc định (`address`); hiển thị danh sách thẻ thú cưng của tài khoản đang đăng nhập.

  * Thêm / Sửa / Xóa hồ sơ thú cưng (`name`, `species`, `breed`, `age_months`, `weight_kg`, `health_note`, `virtual_pet_type` kèm khung xem trước GIF/Placeholder trực tiếp trên form).

  * Kích hoạt thú cưng đại diện (`is_active_pet`): Dùng `DB::transaction` đặt `false` cho tất cả bé khác của user và `true` cho bé được chọn.

* **Widget Thú cưng ảo tương tác (`resources/views/components/virtual-pet.blade.php`):**

  * Nhúng vào `layouts/client.blade.php`, tự động nạp bé có `is_active_pet = true` của khách hàng (hoặc linh vật mặc định cho khách vãng lai).

  * **State Machine (Alpine.js):** Tự động chuyển đổi qua lại giữa `walking` (di chuyển ngang `posX`, tự lật chiều `scaleX(-1)` ở 2 biên màn hình) và `idle` (đứng nghỉ 3–5 giây); chuyển sang `happy` trong 3 giây khi người dùng click vào bé hoặc bấm nút *"Vuốt ve"*; chuyển sang `sleeping` sau 45 giây không tương tác hoặc khi bấm *"Cho bé ngủ"*.

  * **Bong bóng thoại thông minh:** Đọc dữ liệu thật từ DB để nhắc lịch Spa sắp tới của bé (nếu có), nhắc nhở theo `health_note` hoặc gợi ý chăm sóc theo độ tuổi/cân nặng.

* **Phân hệ Quản trị (`Admin\PetManagementController` & `Admin\UserController`):**

  * `/admin/pets` (`Admin` & `Staff`): Tra cứu toàn bộ hồ sơ thú cưng của khách (tìm kiếm theo tên bé, tên/SĐT chủ), highlight đỏ cột `health_note` nếu có lưu ý sức khỏe/dị ứng.

  * `/admin/users` (Chỉ `Admin`): Quản lý danh sách tài khoản, lọc theo vai trò, đổi `role` (`customer` $\leftrightarrow$ `staff`) và khóa/mở khóa `is_active` (chặn tự khóa chính mình).

### MODULE 2: CỬA HÀNG PHỤ KIỆN, BỘ LỌC THÔNG MINH & QUẢN LÝ SẢN PHẨM

* **Phân hệ Khách hàng (`Client\ShopController`):**

  * **Trang Cửa hàng (`/shop`):**

    * Nút gạt **"✨ Gợi ý riêng cho bé \[Tên\]"** (khi khách có `activePet`): tự động lọc `target_species` khớp loài (`dog`/`cat`/`all`), quy đổi `age_months` sang `target_age` (`<12` $\rightarrow$ `junior`, `12–84` $\rightarrow$ `adult`, `>84` $\rightarrow$ `senior`), và ưu tiên đẩy sản phẩm có `care_tag = 'hair_care'` lên đầu nếu `health_note` nhắc tới da/lông.

    * Sidebar lọc đa tiêu chí: Danh mục cha – con, Loài (`dog`/`cat`/`all`), Độ tuổi (`junior`/`adult`/`senior`), Nhu cầu chăm sóc (`nutrition`, `hair_care`, `flea_control`, `toy_accessory`), Khoảng giá.

    * Tìm kiếm từ khóa theo tên/mô tả, sắp xếp (*Mới nhất*, *Giá tăng/giảm*, *Đánh giá cao nhất*) và phân trang 12 sản phẩm/trang.

  * **Trang Chi tiết Sản phẩm (`/shop/{slug}`):**

    * Truy vấn chuẩn SEO bằng `slug`, xuất thẻ `<title>` và `<meta name="description">` động.

    * Chọn biến thể SKU bằng Alpine.js: click vào từng biến thể (`product_variants`) cập nhật tức thì **Giá bán (`sale_price ?? price`)**, **Giá gốc**, **Mã SKU** và **Tồn kho (`stock_quantity`)**; khóa nút mua nếu `stock_quantity == 0`.

    * Hiển thị mô tả chi tiết, danh sách đánh giá sao (`reviews` có `is_approved = true`) và 4 sản phẩm liên quan.

* **Phân hệ Quản trị (Chỉ `Admin` — `Admin\CategoryController` & `Admin\ProductController`):**

  * `/admin/categories`: CRUD Danh mục cha – con, tự động sinh `slug` tiếng Việt chuẩn SEO, chặn xóa nếu đang chứa sản phẩm hoặc danh mục con.

  * `/admin/products`: CRUD Sản phẩm kèm **bảng quản lý nhiều Biến thể SKU động (Alpine.js)** ngay trên form (thêm/xóa dòng biến thể: `variant_name`, `sku`, `price`, `sale_price`, `stock_quantity`), lưu đồng bộ 2 bảng trong `DB::transaction`, upload ảnh đại diện (kèm hiển thị Placeholder an toàn nếu chưa có ảnh).

### MODULE 3: GIỎ HÀNG, MÃ GIẢM GIÁ & THANH TOÁN TRỰC TUYẾN

* **Giỏ hàng (`Client\CartController` — `/cart`):**

  * Lưu giỏ hàng trong `session('cart')` theo khóa `product_variant_id`.

  * Thêm vào giỏ (`POST /cart/add`), cập nhật số lượng (`PATCH /cart/update`), xóa dòng (`DELETE /cart/remove`), kiểm tra giới hạn `stock_quantity` thực tế từ DB.

  * Áp dụng / gỡ **Mã giảm giá (`Voucher`)**: Kiểm tra 4 điều kiện (tồn tại, `expires_at > now()`, `used_count < usage_limit`, `subtotal >= min_order_amount`), tính giảm giá theo `fixed` hoặc `percent` (có áp trần `max_discount`).

* **Thanh toán (`Client\CheckoutController` — `/checkout`, yêu cầu `auth`):**

  * Auto-fill thông tin nhận hàng (`receiver_name`, `receiver_phone`, `shipping_address`) từ hồ sơ `User`.

  * Hỗ trợ **3 phương thức thanh toán (`payment_method`)**:

    1. **`cod` (Thanh toán khi nhận hàng):** Tạo đơn `payment_status = 'unpaid'`, `order_status = 'pending'`.

    2. **`vietqr` (Chuyển khoản QR tự động):** Tạo đơn `unpaid`, chuyển sang trang hoàn tất hiển thị ảnh QR động từ `https://img.vietqr.io/image/{BANK_ID}-{ACCOUNT_NO}-compact2.png?amount={total_amount}&addInfo={order_code}` kèm nút xác nhận đã chuyển khoản.

    3. **`vnpay` (VNPay Sandbox):** Tạo đơn tạm `unpaid`, ký chuỗi `HMAC-SHA512` (`vnp_SecureHash`) chuyển hướng sang cổng VNPay Sandbox; xử lý callback `GET /checkout/vnpay-return` kiểm tra chữ ký và `vnp_ResponseCode == '00'` để cập nhật `payment_status = 'paid'`, `order_status = 'confirmed'`.

  * **Database Transaction chống âm kho:** Khóa dòng biến thể bằng `lockForUpdate()`, kiểm tra lại tồn kho, sinh mã đơn `PS-YYYYMMDD-XXXX`, lưu `orders` + `order_items`, trừ `stock_quantity`, tăng `used_count` của Voucher và xóa session giỏ hàng.

### MODULE 4: QUẢN LÝ ĐƠN HÀNG, MÃ GIẢM GIÁ & ĐÁNH GIÁ SẢN PHẨM

#### 3.4.1. Vòng đời Trạng thái Đơn hàng & Hoàn kho

* Luồng trạng thái `order_status`: `pending` $\rightarrow$ `confirmed` $\rightarrow$ `shipping` $\rightarrow$ `completed` (hoặc `cancelled`).

* Khi đơn chuyển sang `completed`: tự động đặt `payment_status = 'paid'` (nếu đang `unpaid`) và mở khóa quyền đánh giá sản phẩm cho khách.

* Khi đơn chuyển sang `cancelled`: chạy `DB::transaction` cộng hoàn lại `stock_quantity` cho từng biến thể trong `order_items`, giảm `used_count` của `Voucher` (nếu có), và đổi `payment_status` thành `'refunded'` nếu đơn đã thanh toán trước.

#### 3.4.2. Chi tiết chức năng Module 4

* **Phân hệ Khách hàng (`Client\OrderController`):**

  * `/my-orders` & `/my-orders/{order_code}`: Lọc đơn hàng theo trạng thái, xem timeline tiến trình đơn hàng, tự hủy đơn khi `order_status === 'pending'`.

  * **Verified Purchase Review:** Khi đơn đạt `completed`, cho phép khách gửi đánh giá 1–5 sao và nhận xét (`reviews`) cho từng sản phẩm trong đơn (mỗi khách chỉ đánh giá 1 lần/sản phẩm).

* **Phân hệ Vận hành & Quản trị:**

  * `/admin/orders` (`Admin\OrderManagementController` — `Staff` & `Admin`): Tìm kiếm/lọc đơn hàng, xem chi tiết hóa đơn, cập nhật từng bước trạng thái đơn hàng, nút xác nhận đối soát đã nhận tiền chuyển khoản `VietQR`, in hóa đơn.

  * `/admin/vouchers` (`Admin\VoucherController` — Chỉ `Admin`): CRUD Mã giảm giá (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `usage_limit`, `expires_at`).

  * `/admin/reviews` (`Admin\ReviewManagementController` — Chỉ `Admin`): Bật/tắt ẩn hiện (`is_approved`) và xóa bình luận vi phạm.

### MODULE 5: ĐẶT LỊCH SPA CHỐNG TRÙNG GIỜ & BÁN CHÉO (CROSS-SELLING)

#### 3.5.1. Thuật toán Nghiệp vụ Cốt lõi

1. **Tính giá theo cân nặng (`Weight-based Pricing`):** Dựa vào `pet_id` khách chọn, lấy `pets.weight_kg` đối chiếu khoảng `[min_weight_kg, max_weight_kg]` trong `spa_service_prices` của gói dịch vụ để trả về `total_price`.

2. **Khóa khung giờ chống trùng lịch (`Real-time Slot Availability`):**

   * Danh sách khung giờ cố định mỗi ngày: `['08:30', '10:00', '11:30', '13:30', '15:00', '16:30', '18:00']`.

   * Năng lực phục vụ tối đa mỗi khung giờ (`$maxCapacity`) = tổng số nhân viên có `role = 'staff'` và `is_active = true` (tối thiểu `1`).

   * Với ngày khách chọn (`appointment_date`): khóa các slot đã qua giờ (nếu là hôm nay), đếm số lịch hẹn đang giữ chỗ (`status` thuộc `['pending', 'confirmed', 'in_progress']`) trong cùng `(appointment_date, time_slot)`. Nếu `count >= $maxCapacity` hoặc chính `pet_id` đó đã có lịch ở giờ này $\rightarrow$ khóa slot (`full`). Dùng `DB::transaction` kiểm tra lại lần cuối khi lưu để chống Race Condition.

3. **Vòng đời Lịch hẹn (`appointments.status`):** `pending` $\rightarrow$ `confirmed` $\rightarrow$ `in_progress` $\rightarrow$ `completed` (tự động set `payment_status = 'paid'`) hoặc `cancelled` (giải phóng slot trống).

#### 3.5.2. Chi tiết chức năng Module 5

* **Phân hệ Khách hàng (`Client\SpaBookingController`):**

  * `/spa`: Giới thiệu các gói Spa & bảng giá theo cân nặng; Form đặt lịch tương tác (Chọn bé $\rightarrow$ Chọn gói Spa tự động hiện giá $\rightarrow$ Chọn ngày gọi AJAX `GET /spa/check-availability` hiển thị lưới khung giờ trống/đã kín $\rightarrow$ Chọn thanh toán tại quầy hoặc đặt cọc 30% qua **VietQR**).

  * **Gợi ý Bán chéo (Cross-selling):** Tự động hiển thị 3–4 sản phẩm có `care_tag === $service->related_care_tag` ngay tại giao diện đặt lịch/xác nhận Spa kèm nút thêm nhanh vào giỏ hàng.

  * `/my-appointments`: Xem danh sách lịch hẹn cá nhân (`SPA-YYYYMMDD-XXXX`) và hủy lịch trước giờ hẹn (`pending` hoặc `confirmed`).

* **Phân hệ Vận hành & Quản trị:**

  * `/admin/appointments` (`Admin\AppointmentManagementController` — `Staff` & `Admin`): Lọc lịch hẹn theo ngày (mặc định hôm nay), trạng thái, nhân viên; hiển thị cảnh báo đỏ `health_note` của thú cưng; phân công nhân viên (`staff_id`) và cập nhật trạng thái chăm sóc.

  * `/admin/spa-services` (`Admin\SpaServiceController` — Chỉ `Admin`): CRUD Gói dịch vụ Spa + quản lý nhiều khoảng giá theo cân nặng (`spa_service_prices`) động bằng Alpine.js.

### MODULE 6: DASHBOARD THỐNG KÊ, TỐI ƯU SEO & HOÀN THIỆN HỆ THỐNG

* **Dashboard Phân tách theo Vai trò (`Admin\DashboardController` — `/admin/dashboard`):**

  * **Khi `role === 'admin'`:** Bộ lọc thời gian (*7 ngày qua*, *Tháng này*, *Tùy chọn*); 4 thẻ KPI (Tổng doanh thu thực tế từ đơn hàng `completed/paid` + lịch Spa `completed`, Đơn hàng chờ xử lý, Lịch hẹn Spa hôm nay, Tổng khách hàng & thú cưng); 3 biểu đồ **Chart.js** (Doanh thu Bán lẻ vs Spa theo ngày, Tỷ lệ cơ cấu gói Spa, Top 5 sản phẩm bán chạy); Bảng cảnh báo sản phẩm sắp hết hàng (`stock_quantity <= 5`).

  * **Khi `role === 'staff'`:** Ẩn hoàn toàn số liệu doanh thu; hiển thị số lịch Spa được phân công trong ngày, số đơn hàng chờ xử lý và bảng lịch trình chăm sóc Spa trong ngày sắp xếp theo giờ kèm nút cập nhật trạng thái nhanh.

* **Tối ưu SEO & Trang lỗi tùy chỉnh:**

  * Meta tags (`@yield('title')`, `@yield('meta_description')`) động trên toàn bộ trang khách hàng; nhúng **Schema.org JSON-LD (`Product`)** vào trang Chi tiết Sản phẩm (`/shop/{slug}`).

  * Tạo 2 trang lỗi giao diện PetStation: `resources/views/errors/403.blade.php` và `resources/views/errors/404.blade.php`.

* **Hoàn thiện dữ liệu trình diễn (`DatabaseSeeder.php`):**

  * Bổ sung dữ liệu lịch sử đơn hàng và lịch hẹn Spa hoàn thành rải đều trong 7 ngày gần nhất kèm đánh giá sản phẩm để biểu đồ Dashboard hiển thị trực quan ngay khi khởi chạy.