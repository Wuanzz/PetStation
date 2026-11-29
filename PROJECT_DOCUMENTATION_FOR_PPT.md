# PETSTATION — TÀI LIỆU NGUỒN CHÍNH THỨC CHO BÀI THUYẾT TRÌNH ĐỒ ÁN

> **Mục đích:** Nguồn dữ liệu chuẩn để nạp vào NotebookLM và xây dựng PowerPoint bảo vệ đồ án.  
> **Thời điểm đối chiếu mã nguồn:** 29/11/2026.  
> **Nguyên tắc sử dụng:** Các mô tả dưới đây ưu tiên trạng thái code đang chạy (migration, model, controller, service, route, Blade và test) hơn các yêu cầu lịch sử trong tài liệu đặc tả. Những giới hạn thực tế được nêu rõ, không suy diễn thành tính năng chưa có.

---

## 1. TỔNG QUAN ĐỀ TÀI VÀ BÀI TOÁN THỰC TẾ

### 1.1. Tên đề tài

**PetStation — Nền tảng Thương mại Điện tử & Đặt lịch Dịch vụ Spa Thú cưng Tích hợp Thú cưng Ảo 2D & Trợ lý AI.**

PetStation là hệ thống B2C hợp nhất ba trải nghiệm trong một ứng dụng web Laravel:

1. Mua sản phẩm chăm sóc thú cưng theo nhiều biến thể SKU.
2. Đặt lịch Spa/Grooming và tính giá theo cân nặng.
3. Nhận hỗ trợ qua thú cưng ảo 2D và trợ lý AI Google Gemini.

### 1.2. Bối cảnh và nỗi đau thực tế

- **Người nuôi khó chọn đúng sản phẩm:** thức ăn, vệ sinh, phụ kiện phụ thuộc loài, độ tuổi và nhu cầu riêng; một danh mục chung dễ gây quá tải lựa chọn.
- **Đặt Spa thủ công dễ sai:** cửa hàng nhận lịch qua điện thoại/tin nhắn có thể trùng ca; giá dịch vụ còn phụ thuộc cân nặng nên dễ báo sai hoặc thiếu minh bạch.
- **Thanh toán và đối soát rời rạc:** COD, chuyển khoản và cổng thanh toán có trạng thái khác nhau; nếu thiếu quy trình, hệ thống có thể ghi nhận tiền quá sớm hoặc giữ kho vô thời hạn.
- **Thiếu hỗ trợ nhanh:** khách cần hỏi giá, tồn kho, cách đặt lịch hoặc trạng thái đơn hàng ngoài giờ; nhân viên phải trả lời lặp lại và có nguy cơ lộ dữ liệu khi tra cứu thủ công.
- **Vận hành thiếu góc nhìn tổng hợp:** cửa hàng cần theo dõi doanh thu, đơn chờ xử lý, lịch trong ngày, nhân sự và hàng sắp hết trên cùng một dashboard.

### 1.3. Mục tiêu hệ thống

- Số hóa hành trình từ khám phá sản phẩm → giỏ hàng → thanh toán → theo dõi → đánh giá.
- Chuẩn hóa đặt lịch Spa bằng hồ sơ thú cưng, bảng giá cân nặng và lưới giờ còn chỗ.
- Bảo đảm tính đúng của kho, voucher, thanh toán và vòng đời đơn/lịch bằng transaction, khóa dòng và state machine.
- Tách quyền Guest/Customer, Staff và Admin; giới hạn dữ liệu theo ownership (`Auth::id()`).
- Tăng mức gắn kết bằng 12 nhân vật thú cưng ảo và tư vấn AI có ranh giới dữ liệu.

### 1.4. Giá trị khác biệt (USP)

1. **Cá nhân hóa theo “bé đang đồng hành”:** `User::activePet()` cung cấp loài, tuổi, cân nặng và nhu cầu để lọc/gợi ý sản phẩm.
2. **Commerce và Spa trong một nền tảng:** cùng tài khoản, hồ sơ thú cưng, thanh toán, vận hành và dashboard.
3. **Giá Spa minh bạch theo cân nặng:** tra bảng giá thực tế thay vì nhập giá thủ công.
4. **Tương tác thương hiệu giàu cảm xúc:** 12 giống chó/mèo × 4 trạng thái GIF tạo thành thú cưng ảo trên màn hình.
5. **AI theo nguyên tắc “backend là nguồn sự thật”:** Gemini chỉ diễn đạt context đã được Laravel cho phép, không tự truy vấn CSDL và không có “admin mode”.

---

## 2. KIẾN TRÚC HỆ THỐNG VÀ CÔNG NGHỆ

### 2.1. Tech stack đã đối chiếu

| Lớp | Công nghệ thực tế | Vai trò trong PetStation |
|---|---|---|
| Backend | PHP `^8.2`; Laravel `^12.0` (lock `12.72.0`) | MVC, Eloquent ORM, validation, middleware, session, transaction, scheduler, HTTP client |
| Xác thực | Laravel Breeze `^2.4` (lock `2.4.2`) | Đăng ký, đăng nhập, quên/đổi mật khẩu, xác minh email, hồ sơ |
| Giao diện | Blade, HTML5 | Render storefront, tài khoản và khu vực `/admin` |
| CSS | Tailwind CSS `^3.1.0` (lock `3.4.19`) | Responsive UI, hệ màu cam–teal–stone, accessibility states |
| Tương tác | Alpine.js `^3.4.2` (lock `3.17.5`) | Chọn SKU, modal review, time slot, form động, chat và thú cưng ảo |
| Build frontend | Vite `^7.0.7` (lock `7.3.8`), PostCSS, Autoprefixer | Bundle CSS/JS và phát triển frontend |
| HTTP frontend | Axios `^1.11.0` (lock `1.21.1`) | Hạ tầng HTTP phía trình duyệt |
| Biểu đồ | Chart.js `4.4.7` qua CDN | Biểu đồ doanh thu bán lẻ/Spa, cơ cấu dịch vụ, sản phẩm bán chạy |
| Cơ sở dữ liệu | MySQL qua Laravel PDO; khuyến nghị MySQL 8.0+ | Môi trường triển khai mục tiêu; test dùng cấu hình test riêng của Laravel |
| AI | Google Gemini API; mặc định `gemini-2.5-flash` | Tư vấn catalog/Spa, hướng dẫn sử dụng và tra cứu chính chủ |
| Thanh toán | COD, VietQR image API, VNPay Sandbox/API | Tạo đơn, báo chuyển khoản, đối soát, callback/IPN |
| Kiểm thử | PHPUnit `^11.5.50` (lock `11.5.58`) | Unit/Feature test qua Laravel Test Runner |

> `composer.json` và `package.json` là nguồn ràng buộc phiên bản; `composer.lock` và `package-lock.json` là nguồn phiên bản khóa. MySQL và Chart.js không phải package Composer/NPM của dự án.

### 2.2. Kiến trúc phân lớp

```text
Browser (Blade + Tailwind + Alpine)
        │ HTTP / CSRF / Session
        ▼
routes/web.php
        │ auth + is_active + role + throttle
        ▼
Controllers (Client / Admin / Auth)
        │ validation + ownership + orchestration
        ├──────────────► Services
        │                ├─ CartService
        │                ├─ OrderLifecycleService
        │                ├─ VnpayPaymentService
        │                └─ Chat/* (context, guardrail, session, Gemini)
        ▼
Eloquent Models ── transactions / lockForUpdate ── MySQL
```

- **Routing:** storefront công khai, tài khoản xác thực, API chat, IPN VNPay độc lập và nhóm `/admin`.
- **Controller:** `Client/*` phục vụ khách; `Admin/*` phục vụ vận hành/quản trị; Auth controllers từ Breeze.
- **Service Layer:** tách nghiệp vụ dùng lại và nhạy cảm khỏi controller: chuẩn hóa giỏ hàng, vòng đời đơn, xác thực VNPay, xây dựng context/guardrail/lịch sử/Gemini.
- **Model/Eloquent:** định nghĩa quan hệ, mass assignment và cast dữ liệu.
- **Blade components:** ảnh có fallback, rating động, empty state, flash alert, chat widget và virtual pet.

### 2.3. Phân quyền và middleware

PetStation có **ba tầng truy cập**, trong đó Guest không phải giá trị lưu trong cột `users.role`:

| Tầng | Quyền chính |
|---|---|
| Guest / Customer | Guest xem shop/Spa, dùng giỏ session và chat công khai; Customer thêm hồ sơ thú cưng, checkout, xem/hủy đơn chính chủ, review, đặt/hủy lịch Spa |
| Staff | Dashboard tác nghiệp, tra cứu pet, xử lý đơn/đối soát VietQR, quản lý và phân công lịch Spa |
| Admin | Toàn bộ quyền Staff và CRUD danh mục, sản phẩm, dịch vụ, voucher; quản lý user, review; xem KPI/doanh thu |

- `RoleMiddleware` kiểm tra đăng nhập, `is_active` và role; tài khoản khóa bị logout, invalidate session và regenerate CSRF token.
- `EnsureUserIsActive` áp dụng cho các luồng cá nhân/vận hành quan trọng.
- `/admin` dùng `auth`, `is_active`, `role:admin,staff`; CRUD cấu hình dùng thêm `role:admin`.
- Chat dùng limiter **12 request/phút và 120 request/ngày**, khóa theo user hoặc session kết hợp IP.

---

## 3. PHÂN TÍCH VÀ THIẾT KẾ CƠ SỞ DỮ LIỆU

### 3.1. Quy mô schema

Mã nguồn có **16 file migration**, tạo ra **21 bảng vật lý**:

| Nhóm | Bảng | Mục đích / dữ liệu nổi bật |
|---|---|---|
| Người dùng | `users` | Tài khoản, liên hệ, `role`, `is_active` |
| Auth/session | `password_reset_tokens`, `sessions` | Reset mật khẩu và session phía server |
| Hạ tầng | `cache`, `cache_locks` | Cache và distributed lock của Laravel |
| Queue | `jobs`, `job_batches`, `failed_jobs` | Hàng đợi, batch và lỗi job |
| Hồ sơ thú cưng | `pets` | Loài, giống, tuổi tháng, cân nặng, ghi chú sức khỏe, nhân vật ảo, `is_active_pet` |
| Catalog | `categories`, `products`, `product_variants` | Danh mục cha–con, sản phẩm, SKU/giá/giá sale/tồn kho/trạng thái bán |
| Khuyến mãi | `vouchers` | Mã, loại/mức giảm, giá trị tối thiểu, trần giảm, giới hạn/lượt dùng, hạn |
| Đơn hàng | `orders`, `order_items` | Người nhận, tiền, phương thức/trạng thái thanh toán, vòng đời đơn, dòng hàng |
| Đánh giá | `reviews` | Rating 1–5, bình luận, trạng thái duyệt, unique theo user–product |
| Spa | `spa_services`, `spa_service_prices` | Dịch vụ, thời lượng, care tag, các khoảng cân nặng và giá |
| Lịch hẹn | `appointments` | Khách, pet, dịch vụ, staff, ngày/giờ, giá/cọc, payment/refund/status |
| Audit Spa | `appointment_payment_events` | Người thao tác, loại sự kiện, trạng thái trước/sau và ghi chú |
| Dọn dữ liệu migration | `review_duplicate_archives` | Lưu JSON review trùng trước khi áp unique constraint |

### 3.2. Quan hệ dữ liệu cốt lõi

```mermaid
erDiagram
    USERS ||--o{ PETS : owns
    USERS ||--o{ ORDERS : places
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ APPOINTMENTS : books
    USERS ||--o{ APPOINTMENTS : assigned_as_staff
    CATEGORIES ||--o{ CATEGORIES : parent_of
    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ PRODUCT_VARIANTS : has
    PRODUCTS ||--o{ REVIEWS : receives
    PRODUCT_VARIANTS ||--o{ ORDER_ITEMS : referenced_by
    ORDERS ||--|{ ORDER_ITEMS : contains
    VOUCHERS ||--o{ ORDERS : applied_to
    PETS ||--o{ APPOINTMENTS : attends
    SPA_SERVICES ||--o{ SPA_SERVICE_PRICES : priced_by_weight
    SPA_SERVICES ||--o{ APPOINTMENTS : booked_as
    APPOINTMENTS ||--o{ APPOINTMENT_PAYMENT_EVENTS : audited_by
```

### 3.3. Ràng buộc và toàn vẹn dữ liệu nổi bật

- **Khóa tồn kho chống race condition:** checkout sắp xếp ID biến thể, `lockForUpdate()`, kiểm lại trạng thái/tồn kho, tạo order + item, trừ kho và tăng voucher trong một `DB::transaction(..., 3)`.
- **Voucher nhất quán:** voucher được khóa khi checkout; hủy/expire giảm `used_count` đúng một lần thông qua order state có khóa.
- **Snapshot giao dịch:** `orders` lưu snapshot người nhận, điện thoại, địa chỉ, subtotal, discount, total; `order_items` lưu `quantity` và `unit_price` tại thời điểm mua. **Giới hạn thực tế:** chưa snapshot tên sản phẩm/SKU/variant; lịch sử hiển thị vẫn phụ thuộc relation đến variant/product, nên code chuyển product/variant đã phát sinh order sang `is_active=false` thay vì hard-delete.
- **Đánh giá duy nhất:** migration Phase 4 lưu bản trùng vào `review_duplicate_archives`, xóa duplicate, rồi áp unique DB `reviews_user_product_unique(user_id, product_id)`.
- **Verified Purchase:** controller còn kiểm tra đơn thuộc user, `order_status=completed` và sản phẩm thật sự có trong đơn trước khi tạo review.
- **Ownership chống IDOR:** order, appointment và pet cá nhân đều query kèm `user_id = Auth::id()` hoặc relationship của user.
- **Lịch Spa:** khi giữ chỗ, hệ thống khóa một dòng điều phối chung, khóa staff/pet/service/price, kiểm capacity và lịch trùng của cùng pet trong transaction.
- **Phân công staff:** tính khoảng `[start, start + duration_minutes)` và từ chối mọi ca đang giữ chỗ có thời gian giao nhau.
- **Audit tiền cọc:** `appointment_payment_events` ghi dấu khách báo chuyển, nhân viên đối soát và yêu cầu hoàn cọc khi hủy.
- **Mã định danh:** unique cho email, category/product/service slug, SKU, voucher code, `order_code`, `booking_code`; `payment_transaction_ref` có index và được kiểm tra chống replay ở tầng ứng dụng.

### 3.4. Quy tắc xóa và điểm cần trình bày trung thực

- Nhiều FK nền tảng đang dùng `cascadeOnDelete()`; xóa tài khoản có thể kéo theo pet/order/review/appointment. Đây là điểm cần chuyển sang anonymize/soft delete trong future work nếu triển khai production lâu dài.
- Product/variant đã có lịch sử order được **archive logic** bằng `is_active=false`; chỉ dữ liệu chưa phát sinh lịch sử mới được xóa vật lý.
- `vouchers` **không có cột `is_active`** trong schema hiện tại. Vì vậy chatbot fail-closed và không đưa voucher vào context AI thay vì tự suy đoán voucher “công khai”.
- “Một active pet/user” được bảo đảm bằng transaction ở ứng dụng, chưa có partial unique constraint ở DB.

---

## 4. CÁC PHÂN HỆ VÀ LUỒNG NGHIỆP VỤ CỐT LÕI

### 4.1. Storefront và cá nhân hóa mua sắm

#### Khám phá sản phẩm

- Shop chỉ hiển thị product active thuộc category active; eager-load category/variant và aggregate review đã duyệt.
- Bộ lọc: từ khóa, category cha–con, loài, độ tuổi, care tag, khoảng giá; sắp xếp mới nhất/giá tăng/giảm/rating; 12 sản phẩm/trang.
- Chi tiết sản phẩm chọn SKU bằng Alpine.js, cập nhật giá sale/giá gốc/SKU/tồn kho/tạm tính và khóa mua khi hết hàng.
- `<x-rating-stars>` clamp 0–5, làm tròn hình theo 0,5 sao, hỗ trợ trạng thái chưa có review và nhãn accessible.

#### Gợi ý theo `activePet`

1. User chọn một pet đại diện; transaction tắt cờ của các pet khác.
2. `ShopController` lấy `Auth::user()->activePet`.
3. Loài ánh xạ sang `target_species`; tuổi `<12` tháng = junior, `12–84` = adult, `>84` = senior.
4. Nếu ghi chú sức khỏe có dấu hiệu da/lông, query ưu tiên `care_tag=hair_care`.

Đây là **cá nhân hóa dựa trên luật nghiệp vụ**, dễ giải thích và kiểm chứng, không dùng AI để quyết định tùy ý.

### 4.2. Giỏ hàng, voucher và checkout

```text
Chọn SKU → Giỏ session → CartService làm sạch
→ Đăng nhập → Khóa variant + voucher
→ Tính lại tiền từ DB → Tạo order/items
→ Trừ kho + tăng lượt voucher → Chọn nhánh thanh toán
```

- Giỏ lưu theo `product_variant_id`; `CartService` loại item không tồn tại/inactive/hết hàng, kìm quantity theo tồn kho và đồng bộ badge header với trang giỏ.
- Giá luôn lấy lại từ DB (`sale_price ?? price`), không tin giá gửi từ frontend.
- Voucher kiểm tra: còn hạn, còn lượt, đạt minimum; hỗ trợ percent/fixed, `max_discount`, và không giảm vượt subtotal.
- Dữ liệu order, item, kho và voucher được ghi trong một transaction.

### 4.3. Ba phương thức thanh toán

#### COD

- Tạo đơn `pending/unpaid`; khi hoàn tất giao hàng, state machine chuyển sang `completed` và tự đặt `paid` nếu còn unpaid.

#### VietQR

- QR sinh từ Bank ID, Account No, tổng tiền và nội dung là `order_code`.
- Nút “đã chuyển khoản” chỉ ghi `payment_claimed_at`, **không tự đánh dấu paid**.
- Staff đối soát bằng route riêng; chỉ khi hợp lệ mới chuyển `payment_status=paid` và đơn pending sang confirmed.

#### VNPay

1. Tạo đơn `pending/unpaid`, giữ kho/voucher và đặt `payment_expires_at` (mặc định 15 phút).
2. Redirect bằng chuỗi tham số ký HMAC-SHA512.
3. `VnpayPaymentService` kiểm chữ ký, số tiền, trạng thái provider, đơn VNPay, replay transaction và khóa order.
4. **IPN `/payments/vnpay/ipn` độc lập session** là nguồn cập nhật server-to-server; browser return chỉ phục vụ UX.
5. Scheduler chạy `orders:expire-vnpay` mỗi phút, `withoutOverlapping()`. Đơn quá hạn còn `pending/unpaid` được hủy và hoàn kho/voucher idempotent.

### 4.4. Vòng đời đơn hàng và review

- State machine: `pending → confirmed → shipping → completed`; từ trạng thái chưa kết thúc có thể đi tới `cancelled`, nhưng không đi ngược/bỏ bước.
- Hủy đơn khóa order, hoàn từng SKU và voucher; đơn đã paid chuyển `refunded`.
- Customer chỉ tự hủy đơn pending; Staff/Admin vận hành từng bước.
- Review 1–5 sao chỉ cho sản phẩm thuộc đơn completed của chính user; mặc định publish (`is_approved=true`) và Admin hậu kiểm ẩn/xóa.

### 4.5. Đặt lịch dịch vụ Spa

#### Bảng giá cân nặng

Dữ liệu catalog mở rộng có **4 khoảng chuẩn** cho các dịch vụ active:

| Khoảng | Cân nặng |
|---|---:|
| 1 | 0–4,99 kg |
| 2 | 5–10 kg |
| 3 | 10,01–20 kg |
| 4 | 20,01–99,99 kg |

Controller tìm đúng bản ghi thỏa `min_weight_kg <= pet.weight_kg <= max_weight_kg`; nếu không có mức phù hợp thì từ chối đặt thay vì tự đoán giá. Admin có thể tạo nhiều khoảng nhưng validation cấm khoảng đảo và chồng lấn.

#### Lưới thời gian và chống trùng

- 7 mốc giờ cố định: `08:30`, `10:00`, `11:30`, `13:30`, `15:00`, `16:30`, `18:00`.
- Trạng thái giữ chỗ: `pending`, `confirmed`, `in_progress`.
- Capacity mỗi mốc bằng số Staff active, tối thiểu 1; slot quá giờ, đủ capacity hoặc cùng pet đã có lịch sẽ bị khóa.
- Server kiểm tra lại toàn bộ trong transaction khi submit để xử lý hai người đặt đồng thời.
- Sau khi đặt, hệ thống gợi ý tối đa 4 sản phẩm cùng `related_care_tag` để bán chéo.

#### Cọc VietQR 30% và hoàn cọc

- Khách chọn `counter` hoặc `vietqr`; VietQR tính `round(total_price × 30%)` nhưng ban đầu vẫn `unpaid`.
- Khách báo đã chuyển → ghi timestamp + event; Staff đối soát → `deposited` + event.
- Nếu lịch đã deposited bị hủy, hệ thống **không tự hoàn tiền**: đặt `refund_status=pending`, lưu `refund_note` và event `refund_requested_on_cancel` để nhân viên xử lý minh bạch.
- Vòng đời lịch: `pending → confirmed → in_progress → completed` hoặc `cancelled`; không bắt đầu nếu chưa phân công staff.

### 4.6. Điểm nhấn 1 — Thú cưng ảo tương tác 2D

- **12 giống (6 chó, 6 mèo):** Chó Cỏ Vàng, Phú Quốc, Bắc Hà, Corgi, Poodle, Husky; Mèo Mướp Ta, Tam Thể, Vàng/Cam Ta, Anh Lông Ngắn, Tai Cụp, Ba Tư.
- **48 GIF đã kiểm đếm:** mỗi giống có `walking`, `idle`, `happy`, `sleeping`.
- Guest dùng linh vật “Miu Trạm”; user dùng pet đang active.
- State machine Alpine.js hỗ trợ đi lại, nghỉ, vui khi vuốt ve/click, ngủ sau thời gian không tương tác; có fallback nếu ảnh lỗi.
- Tôn trọng `prefers-reduced-motion`, trì hoãn GIF khi widget ẩn và giữ pet trong viewport.
- Widget pet ở `z-20`; chat launcher `z-30`, panel `z-40`. Chat phát sự kiện `petstation-chat-state`; pet nhận sự kiện và tự thu gọn/dịch chuyển để hai widget không che nhau.

### 4.7. Điểm nhấn 2 — Trợ lý AI Google Gemini

#### Kiến trúc an toàn ba lớp

1. **Data boundary:** `ChatContextBuilder` chỉ serialize allowlist catalog/Spa/help; product/category phải active; kết quả catalog giới hạn top 5; không cho model SQL/schema/tool truy vấn.
2. **Ownership boundary:** pet/order/appointment cá nhân luôn scope theo `user_id`; tra cứu order/booking cần mã, Guest được yêu cầu đăng nhập; không gửi điện thoại, địa chỉ, health note nguyên văn hay dữ liệu người khác.
3. **Prompt/output guardrails:** giới hạn input 500 ký tự; chặn injection, giả danh admin, hỏi KPI/schema/secret; redact API key, token, email, điện thoại, địa chỉ, SQL, route nội bộ, stack trace và đường dẫn source khỏi output.

#### Luồng xử lý

```text
Chat widget → POST JSON + CSRF + throttle
→ Guardrail inspect
→ Context allowlist + ownership
→ câu trạng thái cá nhân có thể trả lời deterministic
→ Gemini qua Laravel HTTP client
→ parse phòng thủ + redact
→ text escaped + link route do backend sinh
```

- API key gửi trong header `x-goog-api-key`, không nằm trong URL/frontend.
- Timeout/connect timeout và retry tối đa 3 lần với backoff+jitter cho network/429/5xx.
- Lịch sử chỉ lưu server-side session, tối đa 18 message; có nút xóa; request ID cache tối đa 10 response để tránh duplicate turn.
- Log chỉ có request ID, model, status class, latency, outcome, token count và ID hash; không log prompt/message/context/PII/secret.
- Khi thiếu key, feature flag off, 429/503/timeout/safety block: trả fallback an toàn và quick links, không lộ raw provider error.

### 4.8. Quản trị và vận hành `/admin`

#### Staff và Admin dùng chung

- Dashboard Staff: số lịch được giao, đơn pending, lịch làm việc trong ngày và lưu ý sức khỏe pet.
- Quản lý order: tìm/lọc, xem chi tiết, chuyển state tuần tự, đối soát VietQR.
- Quản lý appointment: lọc ngày/status/staff, phân công nhân viên, chuyển state, đối soát cọc.
- Tra cứu hồ sơ thú cưng toàn hệ thống phục vụ chăm sóc.

#### Chỉ Admin

- CRUD category cha–con, product + nhiều SKU, Spa service + bảng giá, voucher.
- Quản lý role customer/staff và khóa/mở tài khoản; không được tự khóa chính mình, không hạ role admin.
- Hậu kiểm review.
- Dashboard KPI theo 7 ngày/tháng/tùy chọn tối đa 366 ngày: tổng doanh thu, doanh thu retail/Spa, đơn pending, lịch hôm nay, khách hàng, pet.
- Chart.js: series doanh thu retail và Spa theo ngày, cơ cấu dịch vụ, top 5 sản phẩm.
- Cảnh báo SKU tồn kho `<=5`.

---

## 5. KIỂM THỬ, BẢO MẬT, HIỆU NĂNG VÀ KẾT QUẢ

### 5.1. Quy mô và trạng thái hoàn thiện

- **4 giai đoạn, 20 module:** nền tảng nghiệp vụ (1–6), mở rộng dữ liệu/UI (7–11), QA/UX polish (12–15), integrity + image storytelling + Gemini + hardening (16–20).
- **98 routes thực tế** từ `php artisan route:list --json` ngày 29/11/2026; trong đó 40 route có prefix `/admin`.
- **16 migration / 21 bảng**, 13 model, 29 controller, 7 service, 81 view Blade, 13 file test (12 file chứa test case và `tests/TestCase.php`).
- **70 PNG** trong storage: 11 category, 51 product, 8 Spa; toàn bộ được kiểm tra là `1254×1254`.
- **48 GIF** trong 12 thư mục giống, mỗi thư mục đủ 4 trạng thái.

### 5.2. Kết quả test tự động đã chạy lại

```text
Tests:      63 passed
Assertions: 305
Tỷ lệ pass: 100%
Thời gian lần kiểm chứng: 26,01 giây
```

Phạm vi test gồm:

- Breeze/Auth/Profile: login/logout, đăng ký, email verification, reset/update password, cập nhật/xóa profile.
- Rating approved-only, half/full/empty và accessibility.
- Cart sanitation, category inactive, voucher hết hạn/hết lượt, last-stock race.
- Hủy đơn idempotent, archive sản phẩm/SKU có lịch sử, chuẩn hóa SKU.
- VietQR claim khác reconciled; cọc Spa và audit hoàn cọc.
- VNPay chữ ký, amount, IPN độc lập session, expiration idempotent, replay transaction.
- Chống IDOR order/appointment; phân quyền Staff/Admin; tài khoản inactive.
- Chống overlap lịch staff theo duration.
- Unique review ở DB.
- AI: success/failure, injection corpus, cross-user privacy, output redaction, history clear, request idempotency, thiếu key/feature flag, 429/503/timeout/malformed/safety block.

### 5.3. Các biện pháp bảo mật chính

- CSRF mặc định của web middleware; validation server-side; password hash/cast của Laravel.
- Role + active-account middleware; session invalidate và CSRF regenerate khi khóa tài khoản.
- Ownership scope chống IDOR.
- `DB::transaction`, `lockForUpdate`, state transition một chiều và thao tác idempotent.
- HMAC-SHA512 và `hash_equals()` cho VNPay; kiểm số tiền, provider status và transaction replay.
- Chat rate limit, input cap, allowlist, output redaction, safe log và feature flag.
- Không đưa `.env`, Gemini key, VNPay secret hay thông tin ngân hàng thật vào Git/bundle/frontend.

### 5.4. Tối ưu hiệu năng và trải nghiệm

- Component ảnh khai báo kích thước nội tại **1254×1254**, giữ aspect ratio để giảm CLS.
- Chỉ ảnh LCP được `loading=eager` + `fetchpriority=high`; ảnh khác `loading=lazy` + `decoding=async`.
- Eager loading và aggregate SQL giảm N+1 ở catalog/dashboard; pagination cho danh sách lớn.
- Context AI cache ngắn cho Spa công khai, giới hạn catalog top 5 và history tối đa 18 message.
- Virtual pet không tải GIF ẩn, hỗ trợ reduced motion.
- Empty state, responsive overflow, disabled/submitting và flash alert được chuẩn hóa trong Blade component.

### 5.5. Sẵn sàng vận hành

- Scheduler production bắt buộc chạy liên tục (`schedule:work` hoặc cron mỗi phút) để giải phóng VNPay quá hạn.
- Runbook đã có quy trình rotate Gemini key, feature flag, xử lý 401/403/404/429/503/timeout, kiểm log an toàn và leakage scan.
- Release gate gồm test, frontend build, route list, PHP lint/view clear và quét `public/build`, HTML/JSON, log để tìm secret/field cấm.
- Tài khoản demo và mật khẩu mẫu chỉ dành cho development/demo; phải thay khi production.

---

## 6. HƯỚNG PHÁT TRIỂN TƯƠNG LAI

### 6.1. Ứng dụng di động / PWA

Xây API versioned và ứng dụng Flutter/React Native hoặc PWA để đặt hàng, đặt Spa, theo dõi trạng thái và tương tác pet ảo trên điện thoại. Cần giữ nguyên ownership, idempotency và payment state machine hiện có.

### 6.2. Loyalty và thành viên

Bổ sung sổ cái điểm (ledger), hạng thành viên, ưu đãi sinh nhật pet và đổi điểm. Dùng ledger bất biến thay vì chỉ một cột tổng điểm để audit được cộng/trừ/hoàn.

### 6.3. Nhắc lịch tự động qua Email/Zalo

Tạo lịch tiêm phòng/tẩy giun/Spa định kỳ theo từng pet; queue gửi nhắc trước lịch qua email, Zalo OA hoặc push notification. Cần consent, unsubscribe, retry và audit trạng thái gửi.

### 6.4. Nâng cấp production data lifecycle và thanh toán

- Chuyển xóa tài khoản sang soft delete/anonymization để bảo toàn chứng từ.
- Snapshot thêm tên product/SKU/variant trong `order_items` để lịch sử không phụ thuộc catalog hiện tại.
- Dùng unique DB cho transaction reference và callback idempotency key.
- Tích hợp đối soát/hoàn tiền tự động từ nhà cung cấp khi quy mô giao dịch đủ lớn; bổ sung metrics, alert và tracing tập trung.

---

## 7. GỢI Ý CẤU TRÚC BÀI PPT BẢO VỆ

1. Trang bìa — tên đề tài và thông điệp “Một trạm cho mua sắm, Spa và đồng hành cùng thú cưng”.
2. Bài toán thực tế và người dùng mục tiêu.
3. Mục tiêu, USP và phạm vi hệ thống.
4. Kiến trúc tổng thể và tech stack.
5. Phân quyền Guest/Customer – Staff – Admin.
6. Thiết kế CSDL và quan hệ cốt lõi.
7. Luồng mua hàng đa SKU, voucher và khóa kho.
8. COD – VietQR – VNPay và cơ chế đối soát/expiration.
9. Luồng Spa theo cân nặng, slot/capacity và phân công chống overlap.
10. Demo thú cưng ảo 12 giống/48 GIF.
11. Kiến trúc Gemini và ranh giới dữ liệu ba lớp.
12. Dashboard quản trị và vận hành.
13. Kiểm thử, bảo mật, hiệu năng và số liệu đạt được.
14. Giới hạn hiện tại và hướng phát triển.
15. Kết luận — giá trị kỹ thuật và giá trị thực tiễn.

---

## 8. NGUỒN ĐỐI CHIẾU TRONG REPOSITORY

- Tổng quan và vận hành: `README.md`, `docs/OPERATIONS_RUNBOOK.md`.
- Lộ trình yêu cầu: `PROJECT_SPEC_PHASE1.md` đến `PROJECT_SPEC_PHASE4.md`.
- Phiên bản: `composer.json`, `composer.lock`, `package.json`, `package-lock.json`.
- Schema: `database/migrations/*`; quan hệ/cast: `app/Models/*`.
- Nghiệp vụ: `app/Http/Controllers/**`, `app/Services/**`.
- Phân quyền/route: `routes/web.php`, middleware và `bootstrap/app.php`.
- UI thực tế: `resources/views/**`, đặc biệt các component ảnh, rating, chat và virtual pet.
- Bằng chứng chất lượng: `tests/**` và kết quả `php artisan test` ngày 29/11/2026.

