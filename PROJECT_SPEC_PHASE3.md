# PROJECT SPECIFICATION (GIAI ĐOẠN 3): PETSTATION — KIỂM TOÁN UX/UI CHUYÊN SÂU & TINH CHỈNH TRẢI NGHIỆM TOÀN HỆ THỐNG (MODULE 12 $\rightarrow$ MODULE 15)

## 1. MỤC TIÊU GIAI ĐOẠN 3 & NGUYÊN TẮC BẤT DI BẤT DỊCH

### 1.1. Mục tiêu cốt lõi
Giai đoạn 1 (Module 1 $\rightarrow$ 6) và Giai đoạn 2 (Module 7 $\rightarrow$ 11) đã hoàn thiện đầy đủ chức năng và diện mạo giao diện. **Giai đoạn 3 (Module 12 $\rightarrow$ 15)** đóng vai trò là giai đoạn **QA / UX Polish chuyên sâu**, tập trung rà soát, phát hiện và xử lý triệt để mọi lỗi tương tác người dùng (micro-interactions), bất cập về kích thước/tỷ lệ hiển thị, trạng thái rỗng (`Empty State`), chống thao tác nhầm (`Double-submit`) và trải nghiệm đa thiết bị trên toàn bộ hệ thống.

### 1.2. Nguyên tắc Ràng buộc Tuyệt đối (Agent Guardrails)
AI Coding Agent **BẮT BUỘC** tuân thủ nghiêm ngặt 5 nguyên tắc sau:
1. **KHÔNG ĐƯỢC PHÁ VỠ KIẾN TRÚC HIỆN CÓ:**
   * Giữ nguyên 100% Database Migrations, Eloquent Models (`app/Models/*`), Middleware phân quyền, các đường dẫn route (`routes/web.php`), tên các trường `name="..."` trong form, cụm Auth UI (`layouts/guest.blade.php`, `views/auth/*`, `lang/vi/*`), bộ 48 file GIF (`public/images/pets/*`) và hệ thống ảnh `<x-pet-image />` (`IMAGE_MANIFEST.md`).
2. **KIỂM TOÁN TỪNG FILE BLADE THỰC TẾ (KHÔNG ĐOÁN MÒ):**
   * Ở mỗi module, Agent phải mở đọc trực tiếp từng file Blade & Controller liên quan để kiểm tra luồng dữ liệu Alpine.js, ràng buộc kích thước CSS (`w-*`, `h-*`, `aspect-*`, `overflow-*`), luồng form và các tình huống biên (`edge cases`).
3. **CHUẨN HÓA PHẢN HỒI NGƯỜI DÙNG (FEEDBACK & MICRO-INTERACTIONS):**
   * Mọi tính toán giá tiền, số lượng, tồn kho, giảm giá trên giao diện phải phản hồi tức thì (`real-time reactivity`) và định dạng chuẩn tiền tệ Việt Nam (`150.000đ`).
   * Các nút gửi form quan trọng (Đặt hàng, Đặt lịch Spa, Lưu dữ liệu CRUD) phải có trạng thái đang xử lý (`submitting` / `disabled`) để ngăn người dùng bấm đúp tạo dữ liệu trùng lặp.
   * Mọi danh sách (Cửa hàng, Giỏ hàng, Đơn hàng, Lịch Spa, Bảng Admin) đều phải có **Empty State** (trạng thái khi không có dữ liệu/không tìm thấy kết quả lọc) thân thiện kèm nút điều hướng rõ ràng.
4. **ĐỒNG BỘ BẢNG MÀU & NGÔN NGỮ:**
   * Duy trì nhất quán tông Cam ấm (`orange-500/600`), Xanh ngọc (`teal-600/700`), nền kem ấm (`stone-50`, `amber-50/40`) và 100% tiếng Việt có dấu tự nhiên.
5. **QUY TRÌNH KIỂM TRA BẮT BUỘC SAU MỖI MODULE:**
   * Chạy `php artisan route:list`, `php -l`, `npm run build` và `php artisan view:clear` để đảm bảo 0 lỗi cú pháp và 0 lỗi biên dịch trước khi báo cáo.

---

## 2. LỘ TRÌNH 4 MODULE KIỂM TOÁN & TINH CHỈNH (MODULE 12 $\rightarrow$ MODULE 15)

### MODULE 12: KIỂM TOÁN & TINH CHỈNH TRẢI NGHIỆM MUA SẮM, GIỎ HÀNG & THANH TOÁN
* **Phạm vi kiểm toán:** `resources/views/client/home.blade.php`, `resources/views/client/shop/index.blade.php`, `resources/views/client/shop/show.blade.php`, `resources/views/client/cart/index.blade.php`, `resources/views/client/checkout/*`.
* **Các lỗi trọng điểm & hạng mục bắt buộc xử lý:**
  1. **Sửa triệt để lỗi tính tiền động ở Trang Chi tiết Sản phẩm (`client/shop/show.blade.php`):**
     * Khi người dùng thay đổi biến thể SKU **hoặc** bấm tăng/giảm số lượng (`- / +` hoặc nhập trực tiếp), giao diện phải tự động cập nhật đồng thời:
       + **Đơn giá hiện tại** (`sale_price ?? price`) và **Đơn giá gốc** (nếu có khuyến mãi).
       + **Tổng tạm tính theo số lượng đã chọn** (`unitPrice * quantity`, hiển thị rõ ràng bên cạnh hoặc ngay khu vực nút Mua hàng, kèm mức tiết kiệm được nếu có giá khuyến mãi).
     * Đảm bảo khi chuyển sang biến thể khác có `stock_quantity` nhỏ hơn `quantity` đang chọn, hệ thống tự động kìm `quantity` về mức tối đa của tồn kho biến thể mới (hoặc `1`), không để vượt tồn kho.
     * Nút `-` tự động khóa (`disabled`) khi `quantity <= 1`; nút `+` tự động khóa khi `quantity >= currentStock`.
  2. **Tinh chỉnh Trải nghiệm Cửa hàng (`client/shop/index.blade.php`):**
     * Kiểm tra nút gạt **"✨ Gợi ý riêng cho bé [Tên]"** hoạt động mượt mà khi kết hợp với bộ lọc danh mục/giá và nút "Xóa tất cả bộ lọc".
     * Đảm bảo các thẻ sản phẩm trên cùng một hàng có chiều cao bằng nhau (`h-full flex flex-col`), tên sản phẩm giới hạn tối đa 2 dòng (`line-clamp-2`) để không làm xô lệch lưới hiển thị.
  3. **Tinh chỉnh Giỏ hàng & Thanh toán (`client/cart/index.blade.php`, `client/checkout/*`):**
     * Ở Giỏ hàng: khi người dùng bấm `- / +` hoặc sửa số lượng, cập nhật trực quan và có phản hồi rõ ràng khi chạm ngưỡng tồn kho; nút áp dụng Voucher không bị gửi nhầm form cập nhật giỏ hàng.
     * Ở Thanh toán: khóa nút *"Xác nhận đặt hàng"* ngay khi đang submit (`Alpine.js submitting = true`) để chống tạo trùng đơn hàng; trang hoàn tất VietQR có nút **Sao chép** số tài khoản & nội dung chuyển khoản kèm thông báo *"Đã sao chép!"* tức thì.

---

### MODULE 13: KIỂM TOÁN HỒ SƠ THÚ CƯNG, THÚ CƯNG ẢO (GIF) & DỊCH VỤ SPA
* **Phạm vi kiểm toán:** `resources/views/client/pets/*`, `resources/views/components/virtual-pet.blade.php`, `resources/views/client/spa/*`.
* **Các lỗi trọng điểm & hạng mục bắt buộc xử lý:**
  1. **Sửa triệt để kích thước & tỷ lệ Khung xem trước GIF ở Trang Hồ sơ Thú cưng (`client/pets/*`):**
     * Nâng cấp khung xem trước hành động (`walking`, `idle`, `happy`, `sleeping`) trong cả **Pet ID Card** lẫn **Form Thêm/Sửa thú cưng** lên kích thước chuẩn rộng rãi (`w-32 h-32` đến `w-40 h-40` / `128px–160px`), nền sáng có họa tiết sân cỏ/thảm ấm nhẹ, sử dụng `object-contain` để hiển thị trọn vẹn 100% khung hình GIF gốc mà không bao giờ bị cắt xén hay thu nhỏ quá mức.
     * Bổ sung bộ nút chuyển thử cả 4 trạng thái (`Đi dạo`, `Đứng nghỉ`, `Vui vẻ`, `Ngủ`) hoạt động tức thì trên khung preview của trang tạo/sửa thú cưng để người dùng ngắm trọn bộ 4 GIF của từng giống trước khi lưu.
  2. **Tinh chỉnh Widget Thú cưng ảo trên Màn hình (`components/virtual-pet.blade.php`):**
     * Kiểm tra z-index, khoảng cách lề dưới và kích thước hiển thị trên cả Desktop lẫn Mobile: đảm bảo bé thú cưng ảo không che khuất nút thanh toán, thanh lọc mobile hay nội dung chính, và có nút thu gọn/ngủ mượt mà.
     * Đảm bảo bong bóng lời thoại (`speech bubble`) không bị tràn ra ngoài mép trái/phải của màn hình khi bé đi sát hai biên.
  3. **Tinh chỉnh Trải nghiệm Đặt lịch & Quản lý Lịch hẹn Spa (`client/spa/*`):**
     * Khi khách chưa có hồ sơ thú cưng nào, hiển thị thẻ hướng dẫn tạo hồ sơ thú cưng nhanh thay vì để trống dropdown chọn bé.
     * Lưới chọn khung giờ (`08:30` $\rightarrow$ `18:00`) hiển thị rõ 3 trạng thái bằng màu sắc & nhãn: *Còn trống* (chọn được), *Đang chọn* (nổi bật), *Đã kín / Đã qua giờ* (khóa chọn rõ ràng).
     * Khóa nút *"Xác nhận đặt lịch Spa"* khi đang submit để chống đặt trùng lịch.

---

### MODULE 14: KIỂM TOÁN TRẢI NGHIỆM ĐƠN HÀNG CÁ NHÂN & PHÂN HỆ QUẢN TRỊ (`/admin/*`)
* **Phạm vi kiểm toán:** `resources/views/client/orders/*`, `resources/views/admin/dashboard.blade.php`, và toàn bộ `resources/views/admin/*`.
* **Các lỗi trọng điểm & hạng mục bắt buộc xử lý:**
  1. **Tinh chỉnh Đơn hàng Cá nhân & Đánh giá (`client/orders/*`):**
     * Kiểm tra Stepper Timeline 4 bước hiển thị rõ ràng cả trường hợp đơn hàng bị hủy (`cancelled`) để không gây hiểu nhầm tiến trình.
     * Trong Modal đánh giá sản phẩm (`Verified Purchase Review`), đảm bảo khách có thể chọn sao mượt mà bằng chuột/cảm ứng, hiển thị nhãn mô tả mức độ hài lòng tương ứng 1–5 sao (*Rất tệ* $\rightarrow$ *Tuyệt vời*) và validate nội dung trước khi gửi.
  2. **Kiểm toán Dashboard & Vận hành của Staff/Admin (`admin/dashboard.blade.php`, `admin/orders/*`, `admin/appointments/*`):**
     * Kiểm tra tính responsive của các biểu đồ **Chart.js** khi co giãn cửa sổ trình duyệt (không bị tràn khung hoặc méo tỷ lệ).
     * Kiểm tra luồng chuyển trạng thái đơn hàng & lịch hẹn Spa: hiển thị hộp thoại xác nhận (`confirm`) trước các thao tác không thể hoàn tác như **Hủy đơn hàng** (hoàn kho) hoặc **Hủy lịch hẹn Spa**.
  3. **Kiểm toán Các Form Quản trị CRUD (`admin/products/*`, `admin/spa-services/*`, `admin/vouchers/*`, `admin/categories/*`):**
     * Ở Form Tạo/Sửa Sản phẩm (`admin/products`): khi thêm/xóa các dòng biến thể SKU bằng Alpine.js, đảm bảo giữ lại giá trị cũ (`old()`) nếu form báo lỗi validate, và không cho phép xóa hết toàn bộ biến thể (tối thiểu phải còn 1 SKU).
     * Ở Form Tạo/Sửa Dịch vụ Spa (`admin/spa-services`): hiển thị cảnh báo trực quan nếu khoảng cân nặng nhập vào có dấu hiệu trùng lặp trước khi bấm lưu.

---

### MODULE 15: KIỂM TOÁN TOÀN DIỆN GIAO DIỆN, THÔNG BÁO, RESPONSIVE & EDGE CASES
* **Phạm vi kiểm toán:** Toàn bộ `resources/views/layouts/client.blade.php`, `resources/views/layouts/admin.blade.php`, `resources/views/errors/*`, `resources/views/components/*` và rà soát chéo toàn hệ thống.
* **Các hạng mục bắt buộc xử lý:**
  1. **Chuẩn hóa Hệ thống Thông báo (Flash Alert / Toast):**
     * Kiểm tra và thống nhất vị trí hiển thị thông báo `session('success')`, `session('error')` và lỗi `$errors->any()` trên cả Client Layout và Admin Layout: nổi bật, dễ đọc, có nút đóng `×` và tự động mờ/ẩn mượt mà sau vài giây (trừ thông báo lỗi nghiêm trọng) để không chiếm diện tích màn hình.
  2. **Kiểm toán Trạng thái Rỗng (`Empty States`) & Dữ liệu Khuyết:**
     * Rà soát toàn bộ các trang danh sách (Cửa hàng khi lọc không ra sản phẩm, Giỏ hàng trống, Chưa có đơn hàng, Chưa có thú cưng, Chưa có lịch Spa, Bảng Admin trống) để đảm bảo mọi trang đều có khung minh họa Empty State chỉn chu và nút hành động tiếp theo.
  3. **Kiểm toán Responsive Đa thiết bị & Điều hướng:**
     * Kiểm tra menu mobile (Hamburger drawer) trên cả `layouts/client.blade.php` và `layouts/admin.blade.php`: bấm mở/đóng mượt mà, tự đóng khi click ra ngoài, hiển thị đầy đủ các mục điều hướng và thông tin tài khoản.
     * Kiểm tra toàn bộ bảng dữ liệu (`<table>`) ở Client và Admin đều được bọc trong `overflow-x-auto` để không bao giờ gây thanh cuộn ngang vỡ giao diện trên màn hình nhỏ.
  4. **Tổng kiểm tra kỹ thuật cuối cùng:**
     * Rà soát lại toàn bộ file Blade đảm bảo không còn chuỗi tiếng Anh sót lại, không có đường dẫn ảnh cứng sai chuẩn `.png`, không chạm vào cụm Auth UI hay thư mục GIF.
     * Chạy đầy đủ `php artisan route:list`, `php -l`, `npm run build` và `php artisan view:clear` để xác nhận hệ thống đạt trạng thái hoàn hảo.