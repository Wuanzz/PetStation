# Hướng dẫn đưa PetStation lên mạng miễn phí (Vercel + TiDB Cloud + Cloudinary)

Tài liệu này hướng dẫn từng bước đưa **PetStation** lên mạng **miễn phí 100%, không cần thẻ thanh toán quốc tế**, dành cho sinh viên chưa quen cấu hình server.

> **Cảnh báo quan trọng trước khi demo:** Runtime `vercel-php@0.8.0` (chạy PHP 8.4) là runtime cộng đồng, **đã ngừng phát triển (archive ngày 29/10/2026)** và không được Vercel hỗ trợ chính thức. Nên chuẩn bị sẵn phương án dự phòng **Cloudflare Tunnel (Mục 12 của `DEPLOY.md` — *Demo qua Cloudflare Tunnel từ Windows/XAMPP*)** cho buổi bảo vệ/demo đồ án.

## Kiến trúc triển khai

| Thành phần | Dịch vụ miễn phí | Vai trò |
|---|---|---|
| Chạy PHP / Laravel & giao diện | **Vercel** (runtime `vercel-php@0.8.0`, PHP 8.4) | Tự động build Vite từ GitHub, cấp sẵn tên miền `*.vercel.app` và HTTPS |
| Cơ sở dữ liệu MySQL | **TiDB Cloud Serverless / Starter** | Database tương thích MySQL 8, bắt buộc kết nối TLS xác thực |
| Lưu ảnh upload | **Cloudinary** (`MEDIA_DISK=cloudinary`) | Lưu ảnh sản phẩm, danh mục, dịch vụ Spa (vì filesystem Vercel chỉ đọc) |
| Chạy tác vụ định kỳ (Cron) | **cron-job.org** | Gọi định kỳ `GET /cron/expire-vnpay` để hủy đơn VNPay quá hạn |

> **Lưu ý về ảnh tĩnh:** 48 file GIF thú cưng ảo nằm sẵn trong `public/images/pets/` được khai báo phục vụ trực tiếp trong `vercel.json` (`/images/(.*)`), không cần tải lên Cloudinary.

---

## Bước 1: Tạo 4 tài khoản miễn phí (đăng nhập bằng GitHub)

Chuẩn bị sẵn tài khoản **GitHub** (đang có hoặc fork repo `Wuanzz/PetStation`). Mở sẵn một file Notepad tạm trên máy để ghi lại thông số cấu hình rồi xóa sau khi deploy xong.

### 1.1. Tài khoản Vercel
1. Truy cập [https://vercel.com](https://vercel.com) → bấm **Sign Up**.
2. Chọn gói **Hobby** (miễn phí) → chọn **Continue with GitHub** và cấp quyền đọc repository.

### 1.2. Cơ sở dữ liệu TiDB Cloud Serverless
1. Truy cập [https://tidbcloud.com](https://tidbcloud.com) → đăng nhập bằng **GitHub**.
2. Bấm **Create Cluster** → chọn gói **Serverless / Starter** (Free, không cần thẻ).
3. Chọn khu vực **Singapore (`ap-southeast-1`)** cho gần Việt Nam và gần region của Vercel, đặt tên cluster (ví dụ `petstation`) → bấm **Create**.
4. Khi cluster chuyển sang trạng thái **Available**, bấm vào tên cluster → bấm nút **Connect** (góc trên bên phải):
   - Mục **Connect With**: chọn **General** hoặc **PHP (PDO)**.
   - Bấm **Generate Password** → **copy ngay mật khẩu** (chỉ hiển thị 1 lần).
   - Ghi lại 4 thông số:
     - `Host`: dạng `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`
     - `Port`: `4000`
     - `User`: dạng `3xxxx.root`
     - `Password`: mật khẩu vừa tạo
   - **Tạo database `petstation`**: Mở tab **SQL Editor** trong cluster TiDB và chạy:
     ```sql
     CREATE DATABASE IF NOT EXISTS petstation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```
   - **Chứng chỉ SSL/TLS (BẮT BUỘC — tuyệt đối không tắt TLS):** TiDB Cloud bắt buộc kết nối TLS có xác thực chứng chỉ (`MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true`).
     - **Trên máy Windows local** (dùng cho Bước 2): bạn cần một file CA bundle hợp lệ trên máy, chọn 1 trong 2 cách:
       - *Cách 1 (khuyên dùng — tải CA bundle `cacert.pem` của curl):* chạy trong PowerShell:
         ```powershell
         New-Item -ItemType Directory -Force -Path C:\certs | Out-Null
         Invoke-WebRequest -Uri "https://curl.se/ca/cacert.pem" -OutFile "C:\certs\cacert.pem"
         ```
       - *Cách 2 (dùng file CA TiDB Cloud cung cấp):* trong hộp thoại **Connect** của TiDB Cloud, tải file CA gốc (`isrgrootx1.pem`) và lưu vào `C:\certs\isrgrootx1.pem`.
       - Khi điền vào `.env.production` trên Windows, dùng dấu gạch chéo xuôi: `MYSQL_ATTR_SSL_CA=C:/certs/cacert.pem` (hoặc `C:/certs/isrgrootx1.pem`).
     - **Trên Vercel (Linux `vercel-php@0.8.0`):** đặt `MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt` và `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true` (đây là đường dẫn CA mặc định của họ RHEL/AlmaLinux mà `api/index.php` cũng dùng làm fallback; **cần deploy thật để xác nhận** — nếu gặp lỗi SSL thì đây là chỗ kiểm tra đầu tiên).

### 1.3. Lưu trữ ảnh Cloudinary
1. Truy cập [https://cloudinary.com](https://cloudinary.com) → bấm **Sign Up for Free** (không cần thẻ).
2. Mở **Dashboard** (hoặc **Settings → API Keys**).
3. Copy chuỗi **API Environment variable** `CLOUDINARY_URL` dạng:
   ```text
   cloudinary://<api_key>:<api_secret>@<cloud_name>
   ```
   *(Bỏ phần `CLOUDINARY_URL=` ở đầu nếu giao diện copy kèm tên biến. Không dùng upload preset công khai.)*

### 1.4. Tài khoản cron-job.org
1. Truy cập [https://cron-job.org](https://cron-job.org) → bấm **Sign up** và xác nhận email.
2. Ta sẽ tạo cron job ở **Bước 4** sau khi có tên miền Vercel.

---

## Bước 2: Khởi tạo database & đẩy ảnh mẫu lên Cloudinary TỪ MÁY LOCAL

Vercel **không** chạy `migrate` hay `db:seed` khi build cũng như khi có request, và không có SSH để gõ `php artisan`. Vì vậy, toàn bộ thao tác tạo bảng (`migrate`), nạp dữ liệu mẫu (`db:seed`) và đẩy ảnh seed (`media:push`) được chạy **từ máy tính cá nhân** (nơi còn sẵn bộ ảnh trong `storage/app/public`).

> **Quan trọng:** **KHÔNG sửa file `.env` dev** đang dùng ở local. Hãy tạo file riêng **`.env.production`** (đã nằm trong `.gitignore`) từ `.env.vercel.example` và chạy các lệnh Artisan với cờ `--env=production`.

### 2.1. Tạo file `.env.production` từ `.env.vercel.example`
Mở **PowerShell** tại thư mục gốc dự án `PetStation`:

```powershell
Copy-Item .env.vercel.example .env.production
```

*(Git Bash / macOS / Linux: `cp .env.vercel.example .env.production`)*

### 2.2. Chỉnh sửa `.env.production` để chạy từ máy Windows
Mở file `.env.production` và thực hiện **3 việc bắt buộc**:

1. **XÓA toàn bộ 7 dòng trỏ `/tmp`** ở cuối file (các đường dẫn `/tmp` chỉ dùng trên Linux của Vercel; để lại trên Windows sẽ gây lỗi):
   - `LARAVEL_STORAGE_PATH`
   - `VIEW_COMPILED_PATH`
   - `APP_CONFIG_CACHE`
   - `APP_ROUTES_CACHE`
   - `APP_SERVICES_CACHE`
   - `APP_PACKAGES_CACHE`
   - `APP_EVENTS_CACHE`
2. **Đổi `MYSQL_ATTR_SSL_CA` sang file CA thật trên Windows** và **giữ nguyên cấu hình bật xác minh TLS** (tuyệt đối không tắt TLS):
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com
   DB_PORT=4000
   DB_DATABASE=petstation
   DB_USERNAME=3xxxx.root
   DB_PASSWORD="mat_khau_tidb_cua_ban"
   MYSQL_ATTR_SSL_CA=C:/certs/cacert.pem
   MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true
   ```
   *(Nếu ở Bước 1.2 bạn tải file CA của TiDB Cloud thì dùng `C:/certs/isrgrootx1.pem`.)*
3. **Điền `APP_KEY` và thông số Cloudinary:**
   ```dotenv
   APP_KEY=base64:chuoi_tao_tu_key_generate_show
   MEDIA_DISK=cloudinary
   CLOUDINARY_URL=cloudinary://<api_key>:<api_secret>@<cloud_name>
   ```

### 2.3. Chạy migrate, seed và đẩy ảnh mẫu (`--env=production`)
Chạy lần lượt các lệnh sau trong PowerShell tại thư mục dự án:

```powershell
composer install
php artisan config:clear
php artisan migrate --force --env=production
php artisan db:seed --force --env=production
php artisan media:push --env=production
```

- `migrate --force --env=production`: tạo toàn bộ bảng CSDL trên TiDB Cloud. *(Mỗi lần sau này có migration mới, bạn chỉ cần chạy lại duy nhất lệnh này từ máy local.)*
- `db:seed --force --env=production`: **chỉ chạy trên database demo MỚI và TRƯỚC khi mở website công khai.** Seeder nạp danh mục, sản phẩm, SKU, gói Spa, voucher, thú cưng và 4 tài khoản mẫu (`admin@petstation.vn`, `staff1@petstation.vn`, `staff2@petstation.vn`, `customer@petstation.vn`).
- `media:push --env=production`: đẩy toàn bộ ảnh (`png`, `jpg`, `jpeg`, `webp`, `gif`) từ `storage/app/public` local lên Cloudinary (`MEDIA_DISK=cloudinary`), **giữ nguyên đường dẫn** (`categories/...`, `products/...`, `spa-services/...`) và **bỏ qua các ảnh đã tồn tại**. Nếu muốn tải lại và ghi đè ảnh đã có trên Cloudinary, chạy:
  ```powershell
  php artisan media:push --overwrite --env=production
  ```

### 2.4. BẮT BUỘC: Đổi mật khẩu tài khoản demo và khóa tài khoản không dùng
Seeder mặc định gán mật khẩu yếu `12345678` cho toàn bộ tài khoản mẫu. **Trước khi mở website công khai**, hãy đổi sang mật khẩu riêng cho từng tài khoản bạn dùng để demo (`admin@petstation.vn`, `staff1@petstation.vn`, `customer@petstation.vn`) bằng đoạn lệnh PowerShell bên dưới (mật khẩu được nhập ẩn qua `Read-Host -AsSecureString`, **không lưu vào lịch sử lệnh**):

```powershell
# Lặp lại cho từng tài khoản demo cần dùng (admin@petstation.vn, staff1@petstation.vn, customer@petstation.vn)
$email = Read-Host "Email tài khoản cần đổi mật khẩu"
$sec = Read-Host "Nhập mật khẩu mới (tối thiểu 8 ký tự)" -AsSecureString
$env:TARGET_EMAIL = $email
$env:NEW_PASS = [System.Net.NetworkCredential]::new('', $sec).Password
php artisan tinker --env=production --execute='$u = App\Models\User::where("email", getenv("TARGET_EMAIL"))->firstOrFail(); $u->forceFill(["password" => Illuminate\Support\Facades\Hash::make(getenv("NEW_PASS"))])->save(); echo "Đã đổi mật khẩu cho " . $u->email . PHP_EOL;'
Remove-Item Env:NEW_PASS, Env:TARGET_EMAIL -ErrorAction SilentlyContinue
```

Với các tài khoản mẫu **không dùng để demo** (ví dụ `staff2@petstation.vn`), hãy khóa tài khoản (`is_active = false`) và đổi sang mật khẩu ngẫu nhiên:

```powershell
php artisan tinker --env=production --execute='App\Models\User::whereIn("email", ["staff2@petstation.vn"])->each(fn ($u) => $u->forceFill(["is_active" => false, "password" => Illuminate\Support\Facades\Hash::make(Illuminate\Support\Str::random(32))])->save()); echo "Đã khóa và vô hiệu hóa mật khẩu cũ." . PHP_EOL;'
```

> **Lưu ý bảo mật:** File `.env.production` chứa mật khẩu TiDB và `CLOUDINARY_URL` thật (đã được `.gitignore` bỏ qua). Sau khi hoàn tất, có thể xóa file này hoặc lưu cẩn thận trên máy cá nhân; file `.env` dev của bạn hoàn toàn không bị thay đổi.

---

## Bước 3: Import dự án lên Vercel & cấu hình Environment Variables

### 3.1. Tạo `APP_KEY` và `CRON_SECRET` trên máy local
Chạy 2 lệnh sau trong PowerShell để tạo 2 chuỗi bí mật (copy để dán vào Vercel):

```powershell
# 1. Tạo APP_KEY (dạng base64:...)
php artisan key:generate --show

# 2. Tạo CRON_SECRET (chuỗi hex ngẫu nhiên 64 ký tự)
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### 3.2. Import repo và kiểm tra Project Settings trên Vercel
1. Truy cập [https://vercel.com/new](https://vercel.com/new) → chọn repo **`Wuanzz/PetStation`** → bấm **Import**.
2. Kiểm tra cấu hình dự án khớp với [vercel.json](vercel.json):
   - **Framework Preset**: **`Other`** (`"framework": null` trong `vercel.json`).
   - **Root Directory**: giữ gốc repo nếu `composer.json` và `vercel.json` ở gốc; nếu nằm trong thư mục con `PetStation`, chọn đúng thư mục đó.
   - **Install Command**: `npm ci --include=dev` (đã khai báo sẵn trong `vercel.json`).
   - **Build Command**: `npm run build` (đã khai báo sẵn trong `vercel.json`).
   - **Output Directory**: `public` (đã khai báo sẵn trong `vercel.json`).
   - **Runtime PHP**: `vercel-php@0.8.0` (PHP 8.4, `maxDuration: 60` giây, entrypoint `api/index.php` — đã khai báo sẵn trong `vercel.json`).
3. Sau khi tạo project, vào **Settings → Build and Deployment → Node.js Version** và chọn **Node.js 22.x** (Vite 7 yêu cầu Node.js `20.19+` hoặc `22.12+`).
4. Vào **Settings → Git → Production Branch**, chọn nhánh **`feat/seo-enhancements`** (hoặc đổi về `main` sau khi merge).

### 3.3. Điền Environment Variables theo `.env.vercel.example`
Vào **Settings → Environment Variables** và điền các biến theo đúng file [`.env.vercel.example`](.env.vercel.example) trong repo.

> **Lưu ý:** Một số biến mặc định runtime (`APP_ENV`, `APP_DEBUG`, `LOG_CHANNEL`, `LOG_LEVEL`, `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MEDIA_DISK`, `LARAVEL_STORAGE_PATH`, `VIEW_COMPILED_PATH`, `APP_*_CACHE`) đã được đặt sẵn trong `vercel.json` và `api/index.php`, nhưng bạn vẫn nên đối chiếu đầy đủ với `.env.vercel.example`, đặc biệt là các biến bí mật và cấu hình riêng của bạn bên dưới:

| Biến môi trường | Giá trị mẫu / Cách lấy | Ghi chú |
|---|---|---|
| `APP_NAME` | `PetStation` | Tên ứng dụng |
| `APP_ENV` | `production` | Ẩn khối điền nhanh mật khẩu demo ở trang đăng nhập |
| `APP_DEBUG` | `false` | Không bật `true` trên môi trường công khai |
| `APP_KEY` | `base64:...` | Sinh bằng `php artisan key:generate --show` |
| `APP_URL` | `https://TEN_PROJECT.vercel.app` | Cập nhật lại đúng tên miền Vercel sau lần deploy đầu rồi Redeploy |
| `APP_LOCALE` | `vi` | Ngôn ngữ mặc định |
| `APP_FALLBACK_LOCALE` | `vi` | Ngôn ngữ dự phòng |
| `APP_MAINTENANCE_DRIVER` | `file` | Mặc định theo `.env.vercel.example` |
| `BCRYPT_ROUNDS` | `12` | Độ mạnh hash mật khẩu |
| `DB_CONNECTION` | `mysql` | Kết nối TiDB Cloud |
| `DB_HOST` | `gateway01...tidbcloud.com` | Host từ TiDB Connect |
| `DB_PORT` | `4000` | Cổng TiDB Cloud |
| `DB_DATABASE` | `petstation` | Tên database đã tạo |
| `DB_USERNAME` | `3xxxx.root` | User từ TiDB Connect |
| `DB_PASSWORD` | `<mật khẩu TiDB>` | Mật khẩu từ TiDB Connect |
| `DB_CHARSET` | `utf8mb4` | Bộ mã UTF-8 đầy đủ (tiếng Việt & emoji) |
| `DB_COLLATION` | `utf8mb4_unicode_ci` | Collation chuẩn |
| `MYSQL_ATTR_SSL_CA` | `/etc/pki/tls/certs/ca-bundle.crt` | CA bundle trên Linux `vercel-php` (cần xác nhận khi deploy thật) |
| `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` | `true` | Bắt buộc xác thực chứng chỉ TLS TiDB (không được tắt) |
| `SESSION_DRIVER` | `database` | Lưu phiên bền vững vào TiDB |
| `SESSION_LIFETIME` | `120` | Thời hạn phiên (phút) |
| `SESSION_ENCRYPT` | `true` | Mã hóa dữ liệu session |
| `SESSION_DOMAIN` | `null` | Để `null` (không cố định domain sai gây lỗi 419) |
| `SESSION_SECURE_COOKIE` | `true` | Chỉ gửi cookie qua HTTPS |
| `SESSION_HTTP_ONLY` | `true` | Chặn JS đọc session cookie |
| `SESSION_SAME_SITE` | `lax` | Chống CSRF nhưng vẫn nhận redirect từ VNPay |
| `CACHE_STORE` | `database` | Lưu cache & rate-limit vào TiDB |
| `CACHE_PREFIX` | `petstation_cache_` | Tiền tố cache |
| `QUEUE_CONNECTION` | `sync` | Không có queue worker nền trên Vercel |
| `LOG_CHANNEL` | `stderr` | Đẩy log ra Vercel Deployment Logs |
| `LOG_LEVEL` | `warning` | Giảm nhiễu log trên production |
| `FILESYSTEM_DISK` | `local` | Disk mặc định (chỉ media mới dùng `MEDIA_DISK`) |
| `BROADCAST_CONNECTION` | `log` | Mặc định |
| `MEDIA_DISK` | `cloudinary` | Bắt buộc để ảnh upload/hiển thị đi qua Cloudinary |
| `CLOUDINARY_URL` | `cloudinary://<api_key>:<api_secret>@<cloud_name>` | Copy từ Cloudinary Dashboard |
| `CRON_SECRET` | `<chuỗi hex 64 ký tự>` | Khóa Bearer xác thực cho `cron-job.org` |
| `VIETQR_BANK_ID` | `MB` (hoặc mã ngân hàng của bạn) | Mã ngân hàng VietQR |
| `VIETQR_ACCOUNT_NO` | `<số tài khoản>` | Lưu ý: quét mã QR thật sẽ chuyển tiền thật |
| `VIETQR_ACCOUNT_NAME` | `<TÊN CHỦ TÀI KHOẢN>` | Tên chủ tài khoản nhận VietQR |
| `VNPAY_TMN_CODE` | `<mã TMN Sandbox>` | Lấy từ merchant VNPay Sandbox |
| `VNPAY_HASH_SECRET` | `<hash secret Sandbox>` | Khóa bí mật ký HMAC-SHA512 từ VNPay Sandbox |
| `VNPAY_URL` | `https://sandbox.vnpayment.vn/paymentv2/vpcpay.html` | Cổng thanh toán VNPay Sandbox |
| `VNPAY_RETURN_URL` | `https://TEN_PROJECT.vercel.app/checkout/vnpay-return` | Đường dẫn nhận kết quả VNPay |
| `VNPAY_TIMEOUT_MINUTES` | `15` | Thời gian giữ đơn VNPay trước khi tự hủy |
| `GEMINI_CHAT_ENABLED` | `false` (đổi `true` nếu có API key) | Kiểm tra quota Gemini trước khi bật |
| `GEMINI_API_KEY` | `<khóa Gemini AI Studio>` | Để trống nếu tắt chat |
| `GEMINI_MODEL` | `gemini-2.5-flash` | Model mặc định |
| `GEMINI_BASE_URL` | `https://generativelanguage.googleapis.com/v1beta` | Endpoint API Gemini |
| `GEMINI_TIMEOUT` | `15` | Timeout request (giây) |
| `GEMINI_CONNECT_TIMEOUT` | `5` | Timeout kết nối (giây) |
| `GEMINI_MAX_OUTPUT_TOKENS` | `700` | Giới hạn độ dài phản hồi |
| `MAIL_MAILER` | `log` | Bản demo ghi log, không gửi email thật (đổi `smtp` nếu cần gửi reset password) |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Email người gửi |
| `MAIL_FROM_NAME` | `PetStation` | Tên người gửi |

### 3.4. Deploy và cập nhật lại `APP_URL`
1. Bấm **Deploy** và chờ Vercel build (1–3 phút).
2. Sau khi thành công, copy tên miền thật Vercel cấp (dạng `https://pet-station-xyz.vercel.app`).
3. Quay lại **Settings → Environment Variables**, sửa `APP_URL` và `VNPAY_RETURN_URL` đúng tên miền vừa có.
4. Vào tab **Deployments** → bấm `...` ở bản deploy mới nhất → **Redeploy**.

---

## Bước 4: Cấu hình cron-job.org (tự động hủy đơn VNPay quá hạn)

Route cron được khai báo riêng tại [routes/cron.php](routes/cron.php) (`GET /cron/expire-vnpay`, ngoài nhóm middleware `web`), mỗi request xử lý tối đa **100 đơn** (`cron.batch_size`), giới hạn tốc độ **3 request/phút** (`throttle:cron-expire`) và trả JSON dạng `{"processed": 0}` kèm header `Cache-Control: no-store`. Số `processed` là **số đơn VNPay quá hạn đã được hủy** (đồng thời hoàn tồn kho và lượt dùng voucher); thao tác này có cơ chế idempotent nên **chạy lại nhiều lần hoàn toàn an toàn**. Do đó đặt lịch chạy **mỗi 5 phút** trên `cron-job.org` là hợp lý.

1. Đăng nhập [https://console.cron-job.org](https://console.cron-job.org) → bấm **CREATE CRONJOB**.
2. Tab **Common**:
   - **Title**: `PetStation - Expire VNPay`
   - **URL**: `https://<domain>.vercel.app/cron/expire-vnpay`
   - **Execution schedule**: chọn **Every 5 minutes** (`*/5 * * * *`).
3. Tab **Advanced**:
   - **Request method**: **`GET`**.
   - Phần **Headers** → bấm **ADD**:
     - **Key**: `Authorization`
     - **Value**: `Bearer <CRON_SECRET>` *(tuyệt đối không đặt secret trong query string)*.
4. Bấm **TEST RUN**:
   - Thành công khi nhận **HTTP `200 OK`** và nội dung JSON `{"processed":0}` (hoặc số đơn quá hạn vừa được giải phóng).
   - Nếu trả `401`/`403`, kiểm tra lại chuỗi `Bearer <CRON_SECRET>` và biến `CRON_SECRET` trên Vercel.
5. Bấm **CREATE** để lưu.

---

## Bước 5: Hai việc bạn cần tự cập nhật sau khi có tên miền Vercel

Hai mục sau phụ thuộc vào tên miền Vercel riêng của bạn nên bạn tự thực hiện:

### 5.1. VNPay Sandbox (Return URL & IPN URL)
Các đường dẫn khớp với [routes/web.php](routes/web.php):
- **Return URL** (đặt trong biến môi trường `VNPAY_RETURN_URL` trên Vercel):
  ```text
  https://<domain>.vercel.app/checkout/vnpay-return
  ```
- **IPN URL** (đăng ký trong trang quản trị merchant VNPay Sandbox nếu cần test IPN):
  ```text
  https://<domain>.vercel.app/payments/vnpay/ipn
  ```

### 5.2. Cập nhật tên miền thật trong `public/robots.txt`
1. Mở [public/robots.txt](public/robots.txt).
2. Sửa dòng `Sitemap:` ở cuối file thành domain Vercel thật của bạn:
   ```txt
   Sitemap: https://<domain>.vercel.app/sitemap.xml
   ```
3. Commit và push lên GitHub để Vercel tự deploy lại.

---

## Bước 6: Giới hạn gói miễn phí cần biết trước khi demo

- **Runtime cộng đồng đã ngừng phát triển:** `vercel-php@0.8.0` đã bị archive (29/10/2026) và không nằm trong danh sách runtime chính thức của Vercel. Hãy luôn dự phòng **Cloudflare Tunnel (Mục 12 của `DEPLOY.md`)** trước giờ chấm đồ án.
- **Cold start:** Sau vài phút không có truy cập, lần mở đầu tiên trên Vercel Serverless và TiDB Serverless có thể chậm **2–5 giây**. Nên mở sẵn website trước giờ demo 1–2 phút.
- **Ảnh upload phải đi qua Cloudinary:** Filesystem của Vercel là chỉ đọc (chỉ `/tmp` ghi tạm trong vòng đời 1 request và `vercel.json` loại trừ `storage/app/public/**` khi đóng gói). Mọi ảnh upload từ `/admin` đều lưu qua `MEDIA_DISK=cloudinary`.
- **Chu kỳ Cron phụ thuộc cron-job.org:** Với lịch mỗi 5 phút (trong giới hạn 3 request/phút và tối đa 100 đơn/request), đơn VNPay quá hạn sẽ tự động hủy trong vòng tối đa 5 phút sau mốc hết hạn.
- **Không chạy được `php artisan` trên Vercel:** Vercel **không** tự chạy `migrate` hay `db:seed` khi build cũng như khi có request. Mỗi lần có migration mới, bạn phải chạy lại `php artisan migrate --force --env=production` từ máy local (như **Bước 2**).
- **Timeout hàm serverless:** `vercel.json` đặt `maxDuration: 60` giây (gói Hobby thực tế có thể bị giới hạn thấp hơn tùy chính sách Vercel), tránh tải ảnh quá lớn hoặc xử lý nặng trong 1 request.

---

## Bước 7: Checklist kiểm tra sau deploy & Xử lý lỗi thường gặp

### 7.1. Checklist kiểm tra nhanh sau deploy
- [ ] Trang chủ `https://<domain>.vercel.app` hiển thị đúng giao diện, CSS/JS tải từ `/build/...` (không lỗi 404).
- [ ] Ảnh sản phẩm, danh mục, dịch vụ Spa tải từ Cloudinary (`res.cloudinary.com`), không bị rơi về placeholder.
- [ ] Thú cưng ảo 2D (GIF ở `/images/pets/...`) hiển thị và chuyển động bình thường.
- [ ] `/shop` lọc danh mục theo slug (`?category=...`), mở chi tiết sản phẩm `/shop/{slug}`, kiểm tra `<title>` và `og:image`.
- [ ] Đăng nhập bằng tài khoản demo với **mật khẩu mới đã đổi ở Bước 2.4** (xác nhận mật khẩu cũ `12345678` không còn đăng nhập được), kiểm tra cập nhật `/profile`, thêm giỏ hàng, áp voucher, đặt thử đơn **COD** và **VietQR** (bấm **"Tôi đã chuyển khoản"** không lỗi 419).
- [ ] Đặt thử 1 lịch Spa tại `/spa`, kiểm tra khung giờ trống realtime.
- [ ] Đăng nhập `admin@petstation.vn`, mở `/admin/dashboard`, thử upload 1 ảnh sản phẩm/danh mục mới để xác nhận Cloudinary ghi thành công.
- [ ] Mở `/sitemap.xml` và `/robots.txt` kiểm tra đúng domain Vercel.
- [ ] Chạy **Test run** trên `cron-job.org` thấy HTTP `200 OK` cùng JSON `{"processed":...}`.

### 7.2. Xử lý các lỗi thường gặp

| Triệu chứng / Mã lỗi | Nguyên nhân phổ biến | Cách khắc phục |
|---|---|---|
| **500 Internal Server Error** | Thiếu `APP_KEY`, thiếu biến DB/Cloudinary, hoặc lỗi đường dẫn CA SSL trong `api/index.php` | Vào **Vercel → Deployments → bản mới nhất → Logs** xem thông báo lỗi cụ thể. Kiểm tra đã điền đúng `APP_KEY` (`base64:...`), thông số TiDB, `CLOUDINARY_URL` và `MEDIA_DISK=cloudinary`. |
| **Lỗi SSL TiDB** (`MYSQL_ATTR_SSL_CA must point to a readable trusted CA bundle.` / `SSL connection is required` / `certificate verify failed`) | Đường dẫn `MYSQL_ATTR_SSL_CA` không tồn tại trên môi trường đang chạy | **Không bao giờ tắt TLS.** Trên **Vercel**: kiểm tra `MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt` (nếu ảnh nền thay đổi và không có file này, kiểm tra `/etc/ssl/certs/ca-certificates.crt` trong log deploy thật). Trên **Windows local**: tải `cacert.pem` của curl hoặc `isrgrootx1.pem` của TiDB và đặt `MYSQL_ATTR_SSL_CA=C:/certs/cacert.pem`. |
| **Ảnh không hiện / hiện khung placeholder** | Chưa chạy `php artisan media:push --env=production` từ máy local, sai `CLOUDINARY_URL`, hoặc chưa đặt `MEDIA_DISK=cloudinary` | Kiểm tra `MEDIA_DISK=cloudinary` và `CLOUDINARY_URL` (không thừa khoảng trắng/dấu ngoặc kép); chạy lại `php artisan media:push --env=production` (hoặc thêm `--overwrite`) từ máy local có sẵn `storage/app/public`. |
| **419 Page Expired** khi đăng nhập / gửi form | `APP_URL` sai domain hoặc thiếu `https://`, `SESSION_DOMAIN` đặt sai, hoặc `SESSION_DRIVER` không phải `database` | Đặt `APP_URL=https://<domain>.vercel.app` (không có `/` ở cuối), `SESSION_DRIVER=database`, `SESSION_DOMAIN=null`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, sau đó **Redeploy** và xóa cookie trình duyệt. |
| **Vite manifest not found** (`public/build/manifest.json`) | Node.js trên Vercel sai phiên bản (Vite 7 cần Node 22) hoặc build command không chạy `npm run build` | Vào **Settings → Build and Deployment**: chọn **Node.js Version = 22.x**, xác nhận **Framework Preset = Other**, **Install Command = `npm ci --include=dev`**, **Build Command = `npm run build`**, **Output Directory = `public`**, rồi Redeploy. |
