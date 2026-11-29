# PROJECT SPECIFICATION (GIAI ĐOẠN 2): PETSTATION — NÂNG CẤP UI/UX TOÀN DIỆN & MỞ RỘNG DỮ LIỆU QUY MÔ LỚN

## 1. MỤC TIÊU GIAI ĐOẠN 2 & NGUYÊN TẮC BẤT DI BẤT DỊCH

### 1.1. Mục tiêu cốt lõi
Giai đoạn 1 (Module 1 $\rightarrow$ Module 6) đã hoàn tất toàn bộ khung nghiệp vụ backend và cụm giao diện Xác thực (`Auth UI`). Giai đoạn 2 (Module 7 $\rightarrow$ Module 11) tập trung vào hai nhiệm vụ trọng tâm:
1. **Nâng cấp UI/UX đồng bộ & cao cấp:** Chuẩn hóa toàn bộ giao diện phân hệ Khách hàng (`Client`) và Quản trị (`Admin/Staff`) theo phong cách hiện đại, thân thiện thú cưng (đồng bộ bảng màu Cam ấm – Teal – Amber của cụm trang Auth vừa hoàn thiện), tối ưu khoảng trắng, thẻ sản phẩm, hiệu ứng chuyển cảnh mượt mà và khả năng hiển thị trên mọi kích thước màn hình.
2. **Mở rộng kho dữ liệu thực tế & Quy chuẩn thư mục ảnh `.png`:** Mở rộng danh mục sản phẩm lên **48+ sản phẩm đa biến thể (110+ SKU)**, bổ sung dịch vụ Spa, mã giảm giá, đánh giá và lịch sử giao dịch; đồng thời chuẩn hóa 100% đường dẫn ảnh theo quy ước `<slug>.png` với cơ chế Fallback thông minh để web chạy đẹp ngay cả khi chưa có file `.png` thực tế.

### 1.2. Nguyên tắc Ràng buộc Tuyệt đối (Agent Guardrails)
AI Coding Agent **BẮT BUỘC** tuân thủ nghiêm ngặt 6 nguyên tắc sau:
1. **GIỮ NGUYÊN 100% CÁC FILE SAU (CẤM SỬA ĐỔI):**
   * Toàn bộ cụm giao diện Xác thực đã hoàn thiện ở Giai đoạn 1 (`resources/views/layouts/guest.blade.php`, `resources/views/auth/*`, `lang/vi/*`).
   * Toàn bộ cấu trúc bảng Database Migrations, Eloquent Models (`app/Models/*`), Middleware phân quyền (`RoleMiddleware`) và bộ 48 file GIF thú cưng ảo (`public/images/pets/*`).
2. **KHÔNG LÀM HỎNG LOGIC & CONTRACT HIỆN CÓ:**
   * Giữ nguyên toàn bộ route names, tên các trường `name="..."` trong form, logic tính giá theo cân nặng Spa, chống trùng lịch, khóa tồn kho `lockForUpdate()`, VietQR và VNPay Sandbox.
3. **BẢNG MÀU & NGÔN NGỮ THIẾT KẾ THỐNG NHẤT:**
   * **Màu chủ đạo (Primary):** Cam ấm (`orange-500` / `orange-600`) — điểm nhấn nút hành động chính (CTA), giá khuyến mãi, badge nổi bật.
   * **Màu bổ trợ (Secondary):** Xanh ngọc lục bảo (`teal-600` / `teal-700`) — phân khu dịch vụ Spa, trạng thái hoàn thành, biểu đồ phụ.
   * **Màu nền & Điểm nhấn ấm (Surface & Accent):** Nền kem/xám ấm nhẹ (`stone-50` / `amber-50/40`), thẻ trắng (`bg-white`) viền mảnh (`border-stone-200/80`), bo góc mềm mại (`rounded-2xl` cho card, `rounded-xl` cho input/button), đổ bóng tinh tế (`shadow-sm hover:shadow-md transition-all`).
4. **QUY CHUẨN THƯ MỤC & TÊN FILE ẢNH `.png` (BẮT BUỘC):**
   * Toàn bộ ảnh sản phẩm, danh mục và dịch vụ Spa được quy chuẩn **100% đuôi `.png`** theo đúng `slug` của bản ghi:
     * **Ảnh Danh mục:** `storage/app/public/categories/<category-slug>.png` (DB lưu `categories/<category-slug>.png`).
     * **Ảnh Sản phẩm:** `storage/app/public/products/<product-slug>.png` (DB lưu `products/<product-slug>.png`).
     * **Ảnh Dịch vụ Spa:** `storage/app/public/spa-services/<service-slug>.png` (DB lưu `spa-services/<service-slug>.png`).
   * **Tạo sẵn thư mục & Xuất danh sách đối chiếu:** Khi chạy Seeder mở rộng dữ liệu, hệ thống tự động tạo sẵn 3 thư mục rỗng (`storage/app/public/categories`, `storage/app/public/products`, `storage/app/public/spa-services` kèm `.gitkeep`) và xuất ra file **`IMAGE_MANIFEST.md`** tại thư mục gốc liệt kê chính xác tên từng file `.png` tương ứng với tên Sản phẩm / Danh mục / Dịch vụ Spa để người dùng chép ảnh thật vào sau này.
   * **Cơ chế Fallback bắt buộc (Không có ảnh thật web vẫn đẹp):** Xây dựng Blade Component dùng chung `<x-pet-image :path="..." :alt="..." :type="product|category|spa" />`. Component kiểm tra `Storage::disk('public')->exists($path)` (kết hợp xử lý `@error` trên thẻ `<img>`): nếu file `.png` tồn tại thì hiển thị ảnh thật; nếu chưa có file trên ổ đĩa thì hiển thị khung **Illustration Card SVG/Tailwind** sắc nét theo đúng chủ đề (Chó/Mèo/Thức ăn/Phụ kiện/Spa) kèm tên sản phẩm/dịch vụ tinh tế — **tuyệt đối không tải ảnh ngoài Internet và không bao giờ báo lỗi 404 vỡ khung**.
5. **NGÔN NGỮ HIỂN THỊ:** 100% tiếng Việt có dấu tự nhiên, chuẩn xác trên mọi giao diện, nhãn nút, thông báo và dữ liệu Seeder.
6. **QUY TRÌNH KIỂM TRA SAU MỖI MODULE:** Sau mỗi module bắt buộc chạy `php artisan route:list`, `php -l`, `npm run build` và `php artisan view:clear` để đảm bảo không phát sinh lỗi trước khi chuyển sang module kế tiếp.

---

## 2. LỘ TRÌNH 5 MODULE TRIỂN KHAI GIAI ĐOẠN 2 (MODULE 7 $\rightarrow$ MODULE 11)

### MODULE 7: MỞ RỘNG DỮ LIỆU QUY MÔ LỚN (DATA SEEDER) & CHUẨN HÓA COMPONENT ẢNH `.png`
* **Mục tiêu:** Làm đầy hệ thống bằng dữ liệu thực tế phong phú và thiết lập cơ chế quản lý ảnh `.png` chuẩn hóa.
* **Chi tiết triển khai:**
  1. **Tạo Blade Component `<x-pet-image>` (`resources/views/components/pet-image.blade.php`):**
     * Nhận `path`, `alt`, `type` (`product`, `category`, `spa`), `class`.
     * Tự động kiểm tra tồn tại file trong `storage/app/public/`. Nếu có file `.png` thật $\rightarrow$ render `<img>` với `object-cover` mượt mà. Nếu chưa có $\rightarrow$ render khung nền gradient ấm áp + icon SVG vector chuyên biệt theo `type` và nhãn gợi ý gọn gàng.
  2. **Mở rộng Seeder Dữ liệu Lớn (`database/seeders/CatalogExpansionSeeder.php` tích hợp vào `DatabaseSeeder.php`):**
     * **8 Danh mục cha – con rõ ràng:** Thức ăn & Dinh dưỡng (Hạt khô cho Chó, Hạt khô cho Mèo, Pate & Súp thưởng), Phụ kiện & Đồ chơi (Vòng cổ & Dây dắt, Đồ chơi & Trụ cào móng), Chăm sóc & Vệ sinh (Sữa tắm & Dưỡng lông, Cát vệ sinh & Khay), Y tế & Vitamin — cột `image` lưu chuẩn `categories/<slug>.png`.
     * **48 Sản phẩm thực tế đa dạng (kèm 110+ Biến thể SKU):** Phân bổ đầy đủ cho cả Chó (`dog`), Mèo (`cat`) và Dùng chung (`all`), đủ 3 nhóm tuổi (`junior`, `adult`, `senior`) và đủ 4 nhóm `care_tag` (`nutrition`, `hair_care`, `flea_control`, `toy_accessory`). Mỗi sản phẩm có từ 2–3 biến thể SKU (trọng lượng `500g / 1.5kg / 5kg`, kích cỡ `S / M / L`, hoặc hương vị) với giá bán, giá khuyến mãi và tồn kho hợp lý. Toàn bộ cột `thumbnail` lưu chuẩn `products/<slug>.png`.
     * **6 Gói Dịch vụ Spa chuyên nghiệp:** Tắm vệ sinh cơ bản, Tắm khử mùi & Dưỡng lông mượt, Cắt tỉa tạo kiểu thẩm mỹ, Combo Spa toàn diện 7 bước, Vệ sinh tai – cắt mài móng, Gói trị ve rận & phục hồi da — đầy đủ bảng giá chia theo 4 mức cân nặng (`<5kg`, `5–10kg`, `10–20kg`, `>20kg`), cột `image` lưu chuẩn `spa-services/<slug>.png`.
     * **Mã giảm giá & Dữ liệu tương tác:** 5 mã Voucher đa dạng điều kiện, 25+ đánh giá sản phẩm (`is_approved = true`) chân thực, 20+ đơn hàng và 15+ lịch hẹn Spa rải đều 14 ngày gần nhất để phục vụ biểu đồ thống kê.
  3. **Tự động xuất file `IMAGE_MANIFEST.md`:**
     * Khi chạy `php artisan db:seed`, tự động ghi/cập nhật file `IMAGE_MANIFEST.md` tại thư mục gốc chia thành 3 bảng (*Danh mục*, *Sản phẩm*, *Dịch vụ Spa*), liệt kê rõ: Tên mục | Mã Slug | Đường dẫn file `.png` cần đặt (`storage/app/public/...`).

---

### MODULE 8: NÂNG CẤP LAYOUT CHỦ ĐẠO (CLIENT & ADMIN) VÀ TRANG CHỦ (LANDING PAGE)
* **Mục tiêu:** Tạo diện mạo chuyên nghiệp, ấn tượng ngay từ lần truy cập đầu tiên và điều hướng trực quan.
* **Chi tiết triển khai:**
  1. **Nâng cấp Layout Khách hàng (`resources/views/layouts/client.blade.php`):**
     * **Top Announcement Bar:** Thanh thông báo ưu đãi nhỏ gọn phía trên cùng (VD: *"Miễn phí vận chuyển cho đơn từ 399.000đ • Đặt lịch Spa trực tuyến không lo chờ đợi"*).
     * **Sticky Glassmorphism Header:** Thanh điều hướng cố định có hiệu ứng mờ nhẹ (`backdrop-blur`), logo PetStation sắc nét, thanh tìm kiếm nhanh sản phẩm ngay trên Header, menu điều hướng rõ ràng (*Trang chủ*, *Cửa hàng*, *Dịch vụ Spa*), nút **Giỏ hàng** kèm badge đếm số lượng nổi bật, và Dropdown tài khoản cá nhân (*Hồ sơ thú cưng*, *Đơn hàng của tôi*, *Lịch hẹn Spa*, *Trang quản trị* nếu là Admin/Staff).
     * **Footer đầy đủ 4 cột:** Thông tin thương hiệu PetStation, Liên kết nhanh, Chính sách hỗ trợ khách hàng và Thông tin liên hệ/Giờ mở cửa Spa.
     * Đảm bảo widget thú cưng ảo `<x-virtual-pet />` hiển thị hài hòa, không bị che khuất bởi nút nổi hay footer.
  2. **Thiết kế lại Trang chủ (`resources/views/client/home.blade.php` — cập nhật `HomeController` nếu cần):**
     * **Hero Banner hiện đại:** Bố cục 2 cột ấn tượng giới thiệu hệ sinh thái PetStation, kèm 2 nút CTA chính (*Khám phá Cửa hàng* & *Đặt lịch Spa ngay*) và thẻ thống kê nhanh (48+ Sản phẩm chính hãng, 12 Giống thú cưng đồng hành, Đặt lịch Spa 24/7).
     * **Khối Danh mục Nổi bật:** Lưới thẻ danh mục sử dụng `<x-pet-image type="category" />` với hiệu ứng hover nâng nhẹ.
     * **Khối Sản phẩm Nổi bật (`is_featured = true`) & Khuyến mãi:** Thẻ sản phẩm thiết kế đồng nhất (badge giảm giá `%`, tag loài/độ tuổi, đánh giá sao, giá bán nổi bật và nút xem chi tiết).
     * **Khối Giới thiệu Dịch vụ Spa & Quy trình 3 bước:** Trình bày trực quan các gói Spa tiêu biểu (`<x-pet-image type="spa" />`) kèm nút đặt lịch nhanh.
     * **Khối Cam kết Dịch vụ (Trust Badges):** 4 thẻ cam kết (Hàng chính hãng 100%, Chuyên viên Spa tận tâm, Gợi ý cá nhân hóa theo bé, Thanh toán linh hoạt COD/VietQR/VNPay).
  3. **Nâng cấp Layout Quản trị (`resources/views/layouts/admin.blade.php`):**
     * Sidebar cố định tông tối thanh lịch (`slate-900`) kết hợp điểm nhấn cam/teal, phân nhóm menu rõ ràng theo vai trò (`Vận hành hằng ngày` cho cả Staff & Admin; `Quản trị hệ thống` chỉ hiện với Admin), hiển thị badge đếm số đơn hàng `pending` và lịch hẹn Spa hôm nay ngay trên menu, kèm Topbar có nút *"Xem trang khách hàng"* và thông tin người dùng đăng nhập.

---

### MODULE 9: NÂNG CẤP GIAO DIỆN CỬA HÀNG (`/shop`) & CHI TIẾT SẢN PHẨM (`/shop/{slug}`)
* **Mục tiêu:** Nâng tầm trải nghiệm tìm kiếm, lọc thông minh theo thú cưng và chọn biến thể mua hàng.
* **Chi tiết triển khai:**
  1. **Trang Cửa hàng (`resources/views/client/shop/index.blade.php`):**
     * **Banner Cá nhân hóa theo Thú cưng (Smart Pet Bar):** Thiết kế nổi bật phía trên lưới sản phẩm — hiển thị avatar/tên bé đang kích hoạt (`activePet`), thông số tuổi/cân nặng và nút gạt **"✨ Gợi ý riêng cho bé [Tên]"** trực quan (hoặc lời mời tạo hồ sơ thú cưng nếu khách chưa có bé nào).
     * **Sidebar Bộ lọc Gọn gàng (hỗ trợ Drawer trên Mobile):** Nhóm theo từng accordion/card rõ ràng (Danh mục, Loài, Độ tuổi, Nhu cầu chăm sóc, Khoảng giá), hiển thị các thẻ **Active Filter Chips** đang chọn để khách bấm dấu `×` xóa nhanh từng điều kiện lọc.
     * **Card Sản phẩm chuẩn E-commerce:** Sử dụng `<x-pet-image type="product" />` tỷ lệ vuông `aspect-square`, badge phần trăm giảm giá, nhãn loài (`Chó` / `Mèo` / `Mọi loài`), số sao đánh giá, hiển thị khoảng giá hoặc giá ưu đãi rõ ràng và phân trang đẹp mắt.
  2. **Trang Chi tiết Sản phẩm (`resources/views/client/shop/show.blade.php`):**
     * **Breadcrumb điều hướng** (*Trang chủ > Danh mục > Tên sản phẩm*).
     * **Khối thông tin mua hàng 2 cột:** Cột trái hiển thị khung ảnh lớn sắc nét (`<x-pet-image type="product" />`) kèm các badge đặc tính (`target_species`, `target_age`, `care_tag`); Cột phải hiển thị tên sản phẩm, điểm sao trung bình & lượt đánh giá, giá bán & giá gốc gạch ngang nổi bật, bộ nút chọn biến thể SKU dạng Pill hiện đại (hiển thị rõ biến thể đang chọn, tự động làm mờ/gạch chéo biến thể hết hàng), bộ tăng giảm số lượng `- / +` mượt mà và nút **Thêm vào giỏ hàng** nổi bật.
     * **Tab nội dung chi tiết:** Tách gọn bằng Alpine.js thành 2 tab: *Mô tả chi tiết sản phẩm* và *Đánh giá từ khách hàng đã mua* (kèm thanh phân bố tỷ lệ 1–5 sao).
     * **Khối Sản phẩm liên quan:** Lưới 4 thẻ sản phẩm cùng danh mục đồng bộ thiết kế mới.

---

### MODULE 10: NÂNG CẤP GIỎ HÀNG, THANH TOÁN, ĐƠN HÀNG & HỒ SƠ THÚ CƯNG
* **Mục tiêu:** Tối ưu hóa tỷ lệ chuyển đổi ở bước thanh toán và làm sinh động trang quản lý thú cưng cá nhân.
* **Chi tiết triển khai:**
  1. **Giỏ hàng (`/cart`) & Thanh toán (`/checkout`):**
     * **Giỏ hàng:** Bố cục 2 cột (Danh sách sản phẩm kèm ảnh `<x-pet-image />`, nút tăng/giảm số lượng trực quan bên trái; Khung tóm tắt đơn hàng & ô nhập mã Voucher có hiệu ứng trạng thái hợp lệ bên phải).
     * **Thanh toán:** Thanh tiến trình 3 bước (*Giỏ hàng $\rightarrow$ Thanh toán $\rightarrow$ Hoàn tất*), chọn phương thức thanh toán (`COD`, `VietQR`, `VNPay`) dạng **Radio Card** có icon và mô tả rõ ràng; trang Hoàn tất đơn hàng hiển thị khung mã QR VietQR sắc nét kèm nút sao chép nhanh số tài khoản & nội dung chuyển khoản.
  2. **Đơn hàng của tôi (`/my-orders` & `/my-orders/{order_code}`):**
     * Thanh tab lọc trạng thái đơn hàng có đếm số lượng từng trạng thái; mỗi đơn hàng hiển thị dạng thẻ hóa đơn hiện đại với badge màu phân biệt rõ ràng.
     * Trang chi tiết đơn hàng có **Stepper Timeline 4 bước** trực quan, bảng sản phẩm kèm ảnh `<x-pet-image />`, và Modal đánh giá sao (`Verified Purchase Review`) thiết kế đẹp mắt với hiệu ứng hover chọn 1–5 ngôi sao.
  3. **Hồ sơ Thú cưng của tôi (`/my-pets`):**
     * Hiển thị các bé thú cưng dưới dạng **Pet ID Card** sinh động (hiển thị loài, giống, tuổi, cân nặng, ghi chú sức khỏe, khung xem trước nhân vật GIF/fallback và huy hiệu *"Đang đồng hành trên màn hình"*).
     * Form thêm/sửa thú cưng bố cục khoa học, phân nhóm rõ 6 giống Chó và 6 giống Mèo kèm khung preview hành động của nhân vật ảo.

---

### MODULE 11: NÂNG CẤP TRANG DỊCH VỤ SPA (`/spa`, `/my-appointments`) & TOÀN BỘ GIAO DIỆN QUẢN TRỊ (`/admin/*`)
* **Mục tiêu:** Hoàn thiện đồng bộ giao diện đặt lịch Spa và toàn bộ các màn hình vận hành/quản trị của Staff & Admin.
* **Chi tiết triển khai:**
  1. **Phân hệ Spa Khách hàng (`/spa` & `/my-appointments`):**
     * **Trang `/spa`:** Hero giới thiệu không gian Spa chuyên nghiệp; Lưới thẻ các gói dịch vụ Spa (`<x-pet-image type="spa" />`) kèm bảng giá cân nặng trực quan; Khối Form đặt lịch tương tác chia bước rõ ràng (1. Chọn thú cưng $\rightarrow$ 2. Chọn gói dịch vụ & xem giá tự động $\rightarrow$ 3. Chọn ngày & lưới nút khung giờ trống/kín trực quan $\rightarrow$ 4. Chọn thanh toán tại quầy hoặc đặt cọc VietQR 30%); Khối **Gợi ý Bán chéo (Cross-selling)** đồng bộ card sản phẩm mới.
     * **Trang `/my-appointments`:** Thẻ lịch hẹn Spa hiện đại hiển thị mã lịch `SPA-...`, ngày giờ, tên bé, gói dịch vụ, trạng thái đặt cọc/thanh toán và nút hủy lịch an toàn.
  2. **Đồng bộ Toàn bộ Giao diện Quản trị (`/admin/*`):**
     * **Dashboard (`/admin/dashboard`):** Nâng cấp 4 thẻ KPI với icon nền màu sắc nét, khung biểu đồ Chart.js cân đối, bảng cảnh báo sắp hết hàng và bảng lịch trình Spa trong ngày của Staff trực quan.
     * **Các trang Quản lý Danh sách & Form CRUD (`/admin/orders`, `/admin/appointments`, `/admin/products`, `/admin/categories`, `/admin/spa-services`, `/admin/vouchers`, `/admin/reviews`, `/admin/pets`, `/admin/users`):** Chuẩn hóa đồng bộ thanh công cụ tìm kiếm & bộ lọc (Filter Bar), bảng dữ liệu (Data Table) có hover row, badge trạng thái thống nhất màu sắc, nút thao tác có tooltip/icon rõ ràng, và bố cục các trang Form tạo/sửa (`create` / `edit`) chia thẻ section mạch lạc.
     * **Trang lỗi (`403.blade.php` & `404.blade.php`):** Đảm bảo đồng bộ bảng màu Cam – Teal – Amber của Giai đoạn 2.