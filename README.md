# PetStation

**PetStation** là nền tảng **Thương mại Điện tử & Đặt lịch Dịch vụ Spa Thú cưng**, tích hợp **Trợ lý Ảo AI** và **Thú cưng Tương tác 2D**. Hệ thống kết nối trải nghiệm mua sắm, chăm sóc thú cưng và vận hành nội bộ trong một ứng dụng Laravel thống nhất.

## Tổng quan tính năng

### Cửa hàng trực tuyến (E-commerce)

- Quản lý danh mục, sản phẩm và nhiều biến thể **SKU**; theo dõi giá bán, giá khuyến mãi và tồn kho theo từng biến thể.
- Tìm kiếm, lọc đa tiêu chí và gợi ý sản phẩm theo loài, độ tuổi, nhu cầu chăm sóc cùng hồ sơ thú cưng đang đồng hành.
- Giỏ hàng, mã giảm giá (voucher) và ba phương thức thanh toán: **COD**, **VietQR** có quy trình báo chuyển khoản/đối soát, và **VNPay** có kiểm tra chữ ký IPN.
- Tự động hủy đơn VNPay chưa thanh toán khi quá hạn, đồng thời hoàn tồn kho và lượt dùng voucher theo cơ chế idempotent.
- Đánh giá 1–5 sao theo cơ chế **Verified Purchase**: chỉ khách hàng có đơn hoàn tất mới được đánh giá; quản trị viên có thể hậu kiểm, ẩn hoặc xóa.

### Đặt lịch dịch vụ Spa

- Tính giá tự động theo **4 khoảng cân nặng**: `0–4,99 kg`, `5–10 kg`, `10,01–20 kg` và `20,01–99,99 kg` đối với các dịch vụ đang hoạt động.
- Hiển thị trực quan khung giờ còn trống/kín và kiểm tra khả dụng ở phía máy chủ.
- Phân công nhân viên theo thời lượng dịch vụ, ngăn lịch chồng lấn và trùng ca.
- Hỗ trợ đặt cọc **VietQR 30%**, đối soát thủ công trước khi ghi nhận thanh toán và lưu vết hoàn cọc khi hủy lịch đã đối soát.

### Thú cưng ảo tương tác 2D (Virtual Pet Companion)

- Cung cấp **12 giống chó, mèo** gồm Corgi, Husky, Poodle, Anh lông ngắn, Ba Tư, Tai Cụp và các giống quen thuộc tại Việt Nam như **Chó Cỏ Vàng, Chó Phú Quốc, Chó Bắc Hà, Mèo Mướp Ta, Mèo Tam Thể, Mèo Vàng**.
- Tổng cộng **48 hoạt ảnh GIF** (12 giống × 4 trạng thái): `walking`, `idle`, `happy`, `sleeping`.
- Thú cưng tương tác trực tiếp trên màn hình, hỗ trợ trì hoãn tải GIF khi ẩn và tôn trọng thiết lập giảm chuyển động của người dùng.

### Trợ lý hỗ trợ khách hàng AI

- Tích hợp **Google Gemini API** để tư vấn sản phẩm, bảng giá Spa, hướng dẫn sử dụng website và tra cứu đơn hàng/lịch hẹn chính chủ.
- Chỉ đưa dữ liệu công khai thuộc **allowlist** vào ngữ cảnh; dữ liệu cá nhân được cách ly theo người dùng đã xác thực (`Auth::id()`).
- Có lớp phòng vệ Prompt Injection, giới hạn đầu vào, không gửi dữ liệu nhạy cảm không cần thiết và tự động che (redact) bí mật, email, số điện thoại, địa chỉ hoặc nội dung nội bộ trong đầu ra.
- Lịch sử hội thoại chỉ lưu trong session phía máy chủ và có thể xóa từ giao diện.

### Quản trị và vận hành (`/admin`)

- Phân quyền **Admin** và **Staff** bằng middleware; tài khoản bị vô hiệu hóa không thể tiếp tục sử dụng khu vực vận hành.
- Dashboard KPI và biểu đồ **Chart.js** cho doanh thu, cơ cấu dịch vụ, sản phẩm bán chạy; kèm cảnh báo tồn kho thấp và lịch Spa trong ngày.
- Staff xử lý đơn hàng, đối soát thanh toán, quản lý lịch Spa và phân công nhân sự.
- Admin có thêm quyền quản lý người dùng, danh mục, sản phẩm, dịch vụ, voucher và đánh giá.

## Kiến trúc và công nghệ

- **Backend:** PHP `^8.2` (môi trường hiện tại: `8.2.12`), Laravel `^12.0` (khóa tại `12.72.0`), Eloquent ORM, Blade và Laravel Breeze `^2.4`.
- **Cơ sở dữ liệu:** MySQL qua Laravel PDO (khuyến nghị MySQL 8.0+). MySQL là dịch vụ ngoài nên không có phiên bản khóa trong `composer.json` hoặc `package.json`; `.env.example` mặc định dùng SQLite và cần chuyển sang MySQL khi cài theo hướng dẫn bên dưới.
- **Frontend:** Tailwind CSS `^3.1.0` (khóa tại `3.4.19`), Alpine.js `^3.4.2` (khóa tại `3.17.5`), Vite `^7.0.7` và Axios `^1.11.0`.
- **Biểu đồ:** Chart.js `4.4.7`, nạp từ CDN trong trang Dashboard.
- **AI:** Google Gemini API; model mặc định `gemini-2.5-flash`, có thể cấu hình qua biến môi trường.
- **Kiểm thử:** PHPUnit `^11.5.50` (khóa tại `11.5.58`) và Laravel Test Runner.

Các ràng buộc phiên bản khai báo nằm trong `composer.json` và `package.json`; phiên bản khóa chính xác nằm trong `composer.lock` và `package-lock.json`.

## Yêu cầu hệ thống

- PHP `8.2+` và các extension Laravel/MySQL thông dụng (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`).
- Composer 2.x.
- Node.js và npm (Vite 7 yêu cầu Node.js `20.19+` hoặc `22.12+`).
- MySQL 8.0+; với Windows có thể dùng Apache/MySQL đi kèm XAMPP.

## Cài đặt và khởi chạy cục bộ

### 1. Clone repository và cài thư viện

```bash
git clone https://github.com/Wuanzz/PetStation.git
cd petstation
composer install
npm install
npm run build
```

Trên XAMPP/Windows, có thể clone trực tiếp vào `C:\xampp\htdocs\petstation`. Đảm bảo `php` và `composer` đã có trong `PATH`, hoặc gọi PHP bằng đường dẫn `C:\xampp\php\php.exe`.

### 2. Tạo và cấu hình môi trường

Linux/macOS hoặc Git Bash:

```bash
cp .env.example .env
php artisan key:generate
```

PowerShell trên Windows:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Tạo một database MySQL (ví dụ `petstation`), sau đó cập nhật các dòng tương ứng trong `.env`:

```dotenv
APP_NAME=PetStation
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=petstation
DB_USERNAME=root
DB_PASSWORD=

VIETQR_BANK_ID=
VIETQR_ACCOUNT_NO=
VIETQR_ACCOUNT_NAME=""

VNPAY_TMN_CODE=
VNPAY_HASH_SECRET=
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_RETURN_URL=http://127.0.0.1:8000/checkout/vnpay-return
VNPAY_TIMEOUT_MINUTES=15

GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-2.5-flash
GEMINI_CHAT_ENABLED=true
```

Nếu sử dụng VietQR hoặc VNPay, thay các giá trị mẫu `VIETQR_*`, `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_RETURN_URL` bằng cấu hình sandbox/production tương ứng. Không commit khóa API, hash secret hay thông tin ngân hàng thật vào Git.

### 3. Khởi tạo cơ sở dữ liệu và dữ liệu mẫu

```bash
php artisan migrate --seed
```

Seeder tạo danh mục, sản phẩm và SKU, bảng giá Spa, voucher, hồ sơ thú cưng, dữ liệu trình diễn Dashboard cùng các tài khoản demo.

### 4. Liên kết thư mục ảnh

```bash
php artisan storage:link
```

Bộ tài nguyên gồm **70 ảnh PNG kích thước 1254×1254** trong `storage/app/public/{categories,products,spa-services}`. Tên file và đường dẫn chuẩn theo slug được liệt kê tại [`IMAGE_MANIFEST.md`](IMAGE_MANIFEST.md). Không tự ý đổi tên, ghi đè hoặc chuyển đổi hàng loạt các ảnh gốc.

Bộ thú cưng ảo gồm **48 GIF** tại `public/images/pets/<giong>/{walking,idle,happy,sleeping}.gif` và được phục vụ trực tiếp từ `public`, không đi qua symbolic link của storage.

### 5. Khởi chạy ứng dụng

```bash
php artisan serve
```

Truy cập `http://127.0.0.1:8000`. Nếu dùng Apache của XAMPP thay cho `artisan serve`, cấu hình VirtualHost/DocumentRoot trỏ tới thư mục `public` của dự án.

### Tài khoản demo

Tất cả tài khoản dưới đây được tạo bởi `DatabaseSeeder` và dùng mật khẩu `12345678`:

- **Admin:** `admin@petstation.vn`
- **Staff (Spa):** `staff1@petstation.vn`
- **Staff (Kho):** `staff2@petstation.vn`
- **Customer:** `customer@petstation.vn`

Các thông tin này chỉ dành cho môi trường phát triển/trình diễn. Không dùng tài khoản hoặc mật khẩu mẫu trong production.

## Vận hành và kiểm thử

### Chạy bộ kiểm thử tự động

```bash
php artisan test
```

Trạng thái kiểm chứng hiện tại: **63 tests passed, 305 assertions**.

Nên chạy thêm quá trình build frontend trước mỗi lần phát hành:

```bash
npm run build
```

### Chạy Laravel Scheduler

Tác vụ `orders:expire-vnpay` chạy mỗi phút, có khóa chống chạy chồng lấp và hủy an toàn các đơn VNPay chưa thanh toán đã quá hạn, đồng thời hoàn kho/voucher đúng một lần.

Trong môi trường local hoặc một tiến trình chạy liên tục:

```bash
php artisan schedule:work
```

Trong production, cấu hình cron gọi Scheduler mỗi phút:

```cron
* * * * * cd /duong-dan/toi/petstation && php artisan schedule:run >> /dev/null 2>&1
```

Các lệnh kiểm tra và xử lý thủ công:

```bash
php artisan schedule:list
php artisan orders:expire-vnpay
```

Hướng dẫn xoay khóa Gemini, xử lý sự cố nhà cung cấp AI, kiểm tra scheduler, chống rò rỉ dữ liệu và checklist phát hành được mô tả tại [`docs/OPERATIONS_RUNBOOK.md`](docs/OPERATIONS_RUNBOOK.md).

## Cấu trúc thư mục chính

```text
petstation/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/          # Dashboard và nghiệp vụ quản trị/vận hành
│   │   └── Client/         # Storefront, giỏ hàng, thanh toán, Spa, chat
│   ├── Models/             # Mô hình dữ liệu Eloquent
│   └── Services/
│       └── Chat/           # Context, guardrail, session và Gemini client
├── config/                 # Cấu hình ứng dụng và dịch vụ ngoài
├── database/
│   ├── migrations/         # Lược đồ cơ sở dữ liệu
│   ├── factories/          # Factory phục vụ kiểm thử
│   └── seeders/            # Dữ liệu demo và mở rộng catalog
├── docs/
│   └── OPERATIONS_RUNBOOK.md
├── public/
│   └── images/pets/        # 12 giống × 4 hoạt ảnh GIF
├── resources/
│   ├── css/ và js/         # Entry point frontend
│   └── views/              # Blade views cho client, admin và component
├── routes/
│   ├── web.php             # Route storefront, tài khoản và /admin
│   └── console.php         # Command và lịch chạy scheduler
├── storage/app/public/     # Ảnh danh mục, sản phẩm và dịch vụ Spa
├── tests/
│   ├── Feature/            # Kiểm thử luồng nghiệp vụ, bảo mật và tích hợp
│   └── Unit/               # Kiểm thử đơn vị
├── .env.example            # Cấu hình môi trường mẫu
└── IMAGE_MANIFEST.md       # Danh sách slug và đường dẫn ảnh chuẩn
```

## Trạng thái hoàn thiện

Dự án đã hoàn tất toàn bộ **4 giai đoạn phát triển, từ Module 1 đến Module 20**:

- **Giai đoạn 1 — Module 1–6:** Nền tảng dữ liệu, xác thực, phân quyền và nghiệp vụ cốt lõi.
- **Giai đoạn 2 — Module 7–11:** Hoàn thiện giao diện khách hàng, quản trị và Dashboard.
- **Giai đoạn 3 — Module 12–15:** QA, responsive, accessibility và tinh chỉnh trải nghiệm người dùng.
- **Giai đoạn 4 — Module 16–20:** Tăng tính toàn vẹn giao dịch, tối ưu tài nguyên, tích hợp AI an toàn, kiểm thử đối kháng, observability và release gate.

Các luồng trọng yếu về tồn kho, voucher, thanh toán VNPay/VietQR, lịch Spa, phân quyền và chatbot đều có kiểm thử tự động tương ứng.

## Lưu ý bảo mật khi triển khai

- Giữ `APP_DEBUG=false` trong production và không đưa `.env` vào Git.
- Lưu `GEMINI_API_KEY`, `VNPAY_HASH_SECRET` và thông tin thanh toán trong secret store của môi trường triển khai.
- Sau khi thay đổi cấu hình production, chạy `php artisan config:clear` rồi `php artisan config:cache`.
- Bắt buộc chạy Laravel Scheduler liên tục để đơn VNPay quá hạn được giải phóng đúng thời điểm.
- Thay toàn bộ tài khoản/mật khẩu demo và rà soát log, HTML/JSON cùng `public/build` trước khi phát hành.
