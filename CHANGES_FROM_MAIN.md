# Thay đổi của nhánh `feat/seo-enhancements` so với `main`

> Cập nhật: 14/12/2026 · Trạng thái: **chưa commit** (toàn bộ thay đổi nằm trong working tree)
> Kiểm thử: `php artisan test` **88/88 pass** (461 assertions; `main` có 69 test) · `npm run build` thành công

## Tóm tắt

| Nhóm | Nội dung chính |
|---|---|
| SEO | Sitemap XML, robots.txt, meta/OG/JSON-LD, URL danh mục theo slug, `noindex` cho trang riêng tư |
| Phí vận chuyển | 30.000₫ cho đơn dưới 399.000₫, miễn phí từ 399.000₫ |
| Thanh toán & đơn hàng | Sửa lỗi ghi nhận thanh toán, quy trình hoàn tiền có xác nhận, kiểm tra lại checkout |
| Bảo toàn dữ liệu | Soft delete tài khoản và thú cưng, không mất đơn hàng hoặc lịch hẹn |
| Spa | Chống đặt lịch chồng lấn theo thời lượng, tách bước hoàn thành dịch vụ và thu tiền |
| Giao diện | Trang tài khoản tiếng Việt, sửa lỗi 419 VietQR, cải thiện hiển thị trên điện thoại |

## ⚠️ Việc cần làm khi triển khai

1. Chạy `php artisan migrate` (có 2 migration mới, xem mục [Cơ sở dữ liệu](#cơ-sở-dữ-liệu)).
2. Trước khi migrate, kiểm tra cột `orders.payment_transaction_ref` không có giá trị trùng. Migration sẽ báo lỗi chứ không tự xóa dữ liệu tài chính.
3. Trong `public/robots.txt`, đổi `https://petstation.vn` thành tên miền thật.
4. Chạy `npm run build` để tạo lại asset.

---

## 1. SEO

- **Sitemap mới:** `GET /sitemap.xml` (`SitemapController`, `client/sitemap.blade.php`) liệt kê trang chủ, cửa hàng, spa, danh mục và sản phẩm đang hoạt động.
- **robots.txt:** chặn `/admin`, `/cart`, `/checkout`, `/profile`, `/my-*`, trang đăng nhập/đăng ký và khai báo sitemap bằng URL tuyệt đối.
- **Meta:** layout client có `<title>`, meta description, canonical, Open Graph và Twitter card. Đã sửa lỗi escape hai lần (tên chứa `&` hiển thị sai).
- **Trang sản phẩm:** JSON-LD `Product`/`Offer`/`AggregateRating`, được encode an toàn trong thẻ script. Offer lấy biến thể còn hàng đầu tiên, `og:image` không còn lặp `/storage/storage/`.
- **Danh mục theo slug:** `/shop?category={slug}`. Link cũ dạng ID số vẫn hoạt động. Trang danh mục có title, description và canonical riêng (biến `$currentCategory`).
- **`noindex, nofollow`** cho giỏ hàng, checkout, đơn hàng, lịch hẹn, hồ sơ thú cưng, profile và trang xác thực.

## 2. Giỏ hàng & checkout

- **Phí vận chuyển** (`CartService`): 30.000₫ khi `0 < tạm tính < 399.000₫`, miễn phí từ 399.000₫ (xét trước khi trừ voucher). Lưu ở cột `orders.shipping_fee`, hiển thị ở giỏ hàng, checkout, chi tiết đơn của khách và hóa đơn admin.
- **Kiểm tra lại trước khi tạo đơn:** nếu voucher hết hiệu lực hoặc số lượng, giá, phí ship thay đổi so với lúc khách xem, checkout dừng lại và báo lỗi để khách xác nhận lại thay vì tự đổi đơn.
- **Đơn 0₫:** không tạo mã QR và không yêu cầu cấu hình VNPay.
- Giới hạn 999 sản phẩm được tính trên tổng số lượng của biến thể trong giỏ.
- Thông báo "mua thêm để được miễn phí ship" dùng cùng điều kiện với phí ship thực tế.
- Số điện thoại được kiểm tra số chữ số thực tế.

## 3. Thanh toán & vòng đời đơn hàng

- Đơn **VietQR/VNPay chưa thanh toán** không thể chuyển sang `shipping` hoặc `completed`. Chỉ đơn **COD** được tự ghi `paid` khi hoàn thành.
- **Hoàn tiền:** hủy đơn đã thanh toán sẽ đặt `refund_status = pending` (`payment_status` vẫn là `paid`). Admin xác nhận qua route mới `PATCH /admin/orders/{order}/confirm-refund` (`admin.orders.confirm-refund`), khi đó đơn mới chuyển sang `refunded` và lưu `refunded_at`, `refund_confirmed_by`.
- Khách tự hủy đơn: điều kiện `pending` được kiểm tra trong transaction sau khi khóa đơn.
- **VietQR:** form "Tôi đã chuyển khoản" có `@csrf` (trước đây lỗi 419). Mã QR và nút xác nhận chỉ hiện khi `can_confirm_vietqr` đúng (áp dụng cho cả đơn hàng và lịch spa). Backend cũng chặn xác nhận với đơn/lịch đã thanh toán hoặc đã kết thúc.
- **VNPay:** unique index cho `orders.payment_transaction_ref`.

## 4. Tài khoản & thú cưng

- **Soft delete** cho `users` và `pets`: đơn hàng, lịch hẹn và lịch sử thanh toán được giữ nguyên.
- Chặn xóa tài khoản khi còn đơn/lịch chưa kết thúc hoặc khoản hoàn tiền đang chờ. Chặn xóa thú cưng khi còn lịch hẹn hiệu lực.
- **Trang `/profile`:** dùng layout client, Việt hóa toàn bộ, có thêm trường `phone` và `address`. Menu tài khoản (desktop và mobile) có link "Tài khoản".

## 5. Spa

- **`SpaScheduleService` mới:** kiểm tra giao nhau theo khoảng thời gian thực (`duration_minutes`), dùng chung cho xem chỗ trống, đặt lịch và phân công nhân viên.
- Sức chứa bằng số nhân viên đang hoạt động (trước đây luôn tối thiểu 1 dù không có nhân viên).
- Thời lượng được lưu vào lịch hẹn lúc đặt (`appointments.duration_minutes`), nên sửa dịch vụ sau này không ảnh hưởng lịch cũ.
- **Hoàn thành dịch vụ không còn tự ghi đã thu tiền.** Staff/admin xác nhận qua route mới `PATCH /admin/appointments/{appointment}/confirm-payment` (`admin.appointments.confirm-payment`).
- Không thể bỏ phân công nhân viên khỏi lịch đang thực hiện. Không thể khóa hoặc đổi vai trò nhân viên đang có lịch được giao.

## 6. Cửa hàng & quản trị sản phẩm

- Sửa lỗi HTTP 500 khi bật "Gợi ý riêng" với thú cưng chưa nhập tuổi.
- Bộ lọc giá chấp nhận chỉ nhập giá tối đa.
- Sắp xếp theo giá bỏ qua biến thể đã ngừng kinh doanh.
- Lưu form sản phẩm không còn ghi đè tồn kho đã bị đơn hàng trừ trong lúc admin đang sửa, và không kích hoạt lại biến thể đã ngừng kinh doanh.
- Ảnh sản phẩm hiển thị được cả JPG, JPEG, WebP (trước chỉ PNG).

## 7. Giao diện & responsive

- Dropdown "Sắp xếp" ở `/shop` hiển thị trên điện thoại và tablet.
- Tab mô tả/đánh giá cuộn ngang được trên màn hình hẹp.
- Thú cưng ảo và nút chat không còn đè nhau, có thể thu gọn thú cưng trên mobile.
- Header các trang admin (sản phẩm, danh mục, dịch vụ spa, voucher, chi tiết đơn) tự xuống dòng trên màn hình nhỏ.
- Hóa đơn admin có dòng "Phí vận chuyển", nút "Xác nhận đã hoàn tiền" và trạng thái "Chờ hoàn tiền". Danh sách lịch spa admin có nút "Xác nhận đã thu tiền".

## Cơ sở dữ liệu

| Migration | Nội dung |
|---|---|
| `2026_12_02_000001_add_shipping_fee_to_orders_table.php` | `orders.shipping_fee` decimal(12,0), mặc định 0 |
| `2026_12_14_000001_preserve_history_and_refund_tracking.php` | `deleted_at` cho `users`, `pets`; `orders.refund_status`, `refunded_at`, `refund_confirmed_by`; `appointments.duration_minutes` (điền sẵn từ dịch vụ); unique `orders.payment_transaction_ref` |
| `2026_11_17_082226_add_role_and_phone_to_users_table.php` (sửa) | Bổ sung `down()` để rollback được |

## Kiểm thử

- Mới: `tests/Feature/BackendRegressionTest.php` (19 test cho các lỗi đã sửa), `CheckoutPaymentTest.php`, `SeoTest.php` (gồm kiểm tra mọi URL trong sitemap mở được).
- Cập nhật: `Phase4IntegrityTest.php`, `ProfileTest.php`.
- Chưa kiểm chứng: chạy đồng thời trên MySQL thật và kết nối VNPay Sandbox thật (test dùng SQLite in-memory).

## File thay đổi

- **Mới:** `app/Http/Controllers/Client/SitemapController.php`, `app/Services/SpaScheduleService.php`, `resources/views/client/sitemap.blade.php`, 2 migration và 3 file test kể trên, `PROJECT_MODULES.md`, `CHANGES_FROM_MAIN.md`.
- **Backend:** 4 controller admin, 7 controller client cùng `ProfileController`, `ProfileUpdateRequest`, model `User`, `Pet`, `Order`, `Appointment`, `CartService`, `OrderLifecycleService`, `routes/web.php`.
- **Giao diện:** khoảng 30 file trong `resources/views` (layout client/guest, shop, checkout, đơn hàng, spa, profile, các trang admin, component `pet-image`, `virtual-pet`, `chat-widget`), `public/robots.txt`.
- **Khác:** `IMAGE_MANIFEST.md` (chuẩn hóa ký tự), `package-lock.json` (npm tự cập nhật cờ `peer`).
