# Đưa PetStation lên mạng

Phương án chính dùng Oracle Cloud Always Free và CloudPanel. Nếu cần demo ngay trong buổi học, xem phần Cloudflare Tunnel ở cuối. Các lệnh `bash` chạy trong SSH Ubuntu, lệnh `powershell` chạy trên Windows. Thay IP và tên miền ví dụ trước khi chạy.

| Thông tin | Ví dụ xuyên suốt tài liệu |
|---|---|
| IP VPS | `203.0.113.10`, chỉ là địa chỉ minh họa |
| Tên miền | `petstation-cua-ban.duckdns.org` |
| Site user CloudPanel | `petstation` |
| Mã nguồn | `/home/petstation/htdocs/petstation-cua-ban.duckdns.org/app` |
| Database và user MySQL | `petstation` |
| Nhánh | `feat/seo-enhancements` |

## 1. Đăng ký Oracle và tạo VPS

1. Mở [Oracle Cloud Free Tier](https://www.oracle.com/cloud/free/), chuẩn bị email, số điện thoại và thẻ thanh toán quốc tế hỗ trợ xác minh. Oracle/ngân hàng quyết định có chấp nhận thẻ hay không. Có thể có giao dịch xác minh tạm thời.
2. Chọn **home region** cẩn thận khi đăng ký. Tài nguyên Always Free phải đặt tại đây. Không nâng cấp sang Pay As You Go.
3. Vào **Compute → Instances → Create instance**, chọn Ubuntu **24.04 ARM64** hoặc **22.04 ARM64**, shape **VM.Standard.A1.Flex**, **2 OCPU / 12 GB RAM**, boot disk khoảng **50 GB**.
4. Kiểm tra tài nguyên thuộc Always Free trong console, không dựa vào số dư trial. Không bật tài nguyên trả phí.
5. Chọn VCN có Internet Gateway, public subnet và public IPv4. Lưu private key SSH riêng tư về máy.
6. Tạo máy, ghi lại Public IP.

Tại ngày đối chiếu 14/12/2026, Oracle công bố tổng A1 miễn phí 1.500 OCPU-giờ và 9.000 GB-giờ mỗi tháng, tương đương 2 OCPU/12 GB. Máy ít dùng có thể bị thu hồi, nên cần sao lưu ngoài VPS. [Hạn mức Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm).

Nếu gặp **Out of host capacity**, thử Availability Domain khác trong cùng home region hoặc đợi và thử lại. Đổi region sau đăng ký không bảo đảm miễn phí. Nếu chưa đăng ký, có thể cân nhắc home region khác trước khi hoàn tất. Không nâng cấp trả phí chỉ để xử lý lỗi này. Dùng Tunnel nếu gần đến giờ demo.

Từ PowerShell Windows, thay đường dẫn key và IP.

```powershell
ssh -i "$HOME\Downloads\ssh-key.key" ubuntu@203.0.113.10
```

Trong SSH, kiểm tra `uname -m` ra `aarch64` và kiểm tra Ubuntu.

```bash
uname -m
cat /etc/os-release
```

CloudPanel hỗ trợ ARM64, Ubuntu 22.04/24.04 và cần server mới chưa tự cài Apache/MySQL. [Yêu cầu CloudPanel](https://www.cloudpanel.io/docs/v2/requirements/).

## 2. Mở cổng mạng ở cả OCI và Ubuntu

OCI → **Networking → VCN → Public subnet → Security Lists → Add Ingress Rules**. Nếu gắn NSG, kiểm tra luật tương ứng. Chọn TCP, stateful, source port để mặc định.

| Destination port | Source CIDR | Công dụng |
|---|---|---|
| 80 | `0.0.0.0/0` | HTTP, cấp SSL |
| 443 | `0.0.0.0/0` | HTTPS |
| 22 | IP mạng nhà bạn `/32` | SSH |
| 8443 | IP mạng nhà bạn `/32` | CloudPanel |

Không mở MySQL 3306 ra Internet. Đổi mạng nhà thì cập nhật luật /32 quản trị.

Ubuntu của Oracle còn có iptables. Trong SSH, thêm luật trước các luật từ chối đang có. Không xóa toàn bộ firewall bằng `iptables -F`.

```bash
sudo iptables -C INPUT -p tcp --dport 80 -j ACCEPT 2>/dev/null || sudo iptables -I INPUT 1 -p tcp --dport 80 -j ACCEPT
sudo iptables -C INPUT -p tcp --dport 443 -j ACCEPT 2>/dev/null || sudo iptables -I INPUT 1 -p tcp --dport 443 -j ACCEPT
sudo apt update
sudo apt install -y iptables-persistent
sudo netfilter-persistent save
sudo iptables -L INPUT -n --line-numbers
```

Nếu có hộp thoại hỏi lưu IPv4 rules, chọn Yes. Nếu UFW/CloudPanel Firewall đang hoạt động, mở cổng trong giao diện đó nữa, không bật thêm firewall tùy tiện. Chỉ tạo DNS IPv6 khi đã cấu hình mạng/firewall IPv6.

Đây là nguyên nhân thường gặp khi OCI đã mở cổng nhưng website vẫn timeout. [Ví dụ iptables chính thức của Oracle Ubuntu](https://docs.oracle.com/en-us/iaas/Content/developer/apache-on-ubuntu/01oci-ubuntu-apache-summary.htm).

## 3. Cài CloudPanel

Chạy trong SSH bằng user `ubuntu`.

```bash
sudo apt update
sudo apt upgrade -y
sudo apt install -y curl wget sudo cron git unzip
cd /tmp
curl -fsS https://installer.cloudpanel.io/ce/v2/install.sh -o cloudpanel-install.sh
echo "8146dbe0a488e7088b04071b0c34d59aa0ab1fe9dcec382d395fd155c9e6c476  cloudpanel-install.sh" | sha256sum -c -
```

Chỉ chạy bước tiếp theo nếu hash báo **OK**. Hash đối chiếu ngày 14/12/2026, nếu khác hãy lấy hash hiện hành từ trang chính thức, không bỏ xác minh.

```bash
sudo env CLOUD=oci DB_ENGINE=MYSQL_8.0 bash cloudpanel-install.sh
```

Lệnh áp dụng Ubuntu 22.04/24.04, cài MySQL 8.0. [Installer Oracle của CloudPanel](https://www.cloudpanel.io/docs/v2/getting-started/oracle-cloud/installation/installer/).

Nếu cần mở panel ở firewall Ubuntu, thay IP minh họa bằng IP mạng nhà bạn.

```bash
ADMIN_IP=198.51.100.20
sudo iptables -C INPUT -s "$ADMIN_IP/32" -p tcp --dport 8443 -j ACCEPT 2>/dev/null || sudo iptables -I INPUT 1 -s "$ADMIN_IP/32" -p tcp --dport 8443 -j ACCEPT
sudo netfilter-persistent save
```

Mở `https://IP_VPS:8443`, tạo tài khoản CloudPanel ngay và bật 2FA. Chỉ chấp nhận chứng chỉ tự ký ở lần đầu nếu đúng IP của bạn. Tài khoản này khác tài khoản quản trị PetStation.

## 4. Tên miền và HTTPS

| Lựa chọn | Thực hiện |
|---|---|
| Miễn phí | Vào [DuckDNS](https://www.duckdns.org/), đăng nhập, tạo tên còn trống, điền Public IPv4 VPS rồi lưu. Dùng hostname được cấp. |
| Tên miền mua | Ví dụ .id.vn. Tại nhà đăng ký, tạo A record `@` → IP VPS. Có thể tạo CNAME `www` → tên miền chính. Kiểm tra phí, điều kiện và giá gia hạn của nhà cung cấp. |

Khi IP VPS thay đổi, cập nhật lại DNS. Không công bố token DuckDNS. [API DuckDNS](https://www.duckdns.org/spec.jsp).

CloudPanel → **Add Site → Create a PHP Site**.

- Chọn template Laravel có sẵn. Phiên bản trong tên template không thay đổi framework trong repo.
- Nhập tên miền, tạo site user `petstation` và mật khẩu SSH riêng.
- Chọn PHP **8.3** nếu có. `composer.json` yêu cầu `^8.2`, tức từ 8.2 đến trước 9.0. CLI và PHP-FPM site phải dùng phiên bản phù hợp.
- Sau khi clone ở bước 5, đặt **Settings → Root Directory** về `app/public`, tương ứng đường dẫn `/home/petstation/htdocs/TEN_MIEN/app/public`.
- Giữ quy tắc Vhost Laravel chuyển đường dẫn chưa khớp file về `/index.php`. Không phục vụ thư mục chứa `.env`.

[Tạo PHP site](https://www.cloudpanel.io/docs/v2/php/applications/other/), [public root và quyền thư mục Laravel](https://laravel.com/docs/12.x/deployment).

Kiểm tra DNS từ Windows.

```powershell
Resolve-DnsName petstation-cua-ban.duckdns.org -Type A
```

IP phải khớp VPS. Nếu AAAA trỏ nơi khác thì sửa/xóa trước khi cấp SSL. Trong CloudPanel, vào **SSL/TLS → Actions → New Let's Encrypt Certificate**, cấp cho hostname đã trỏ đúng. Không thêm www nếu chưa có DNS. Khi chứng chỉ hoạt động, bật chuyển HTTP sang HTTPS. [CloudPanel SSL](https://www.cloudpanel.io/docs/v2/frontend-area/tls/).

## 5. Database, mã nguồn và môi trường

CloudPanel → site → **Databases → Add Database**. Tạo database và user `petstation` với mật khẩu mạnh. Ghi lại để điền .env.

Từ SSH ubuntu, chuyển sang site user. Từ đây không chạy Composer/deploy bằng root.

```bash
sudo su - petstation
SITE_DOMAIN=petstation-cua-ban.duckdns.org
cd "/home/petstation/htdocs/$SITE_DOMAIN"
git clone --branch feat/seo-enhancements --single-branch https://github.com/Wuanzz/PetStation.git app
cd app
git log -1 --oneline
php -v
composer --version
```

Thư mục app mới nằm trong site, giúp giữ các file CloudPanel đã tạo. Nếu repo chuyển private, dùng deploy key GitHub chỉ có quyền đọc, không đưa token vào URL clone.

Nếu PHP CLI sai phiên bản, tìm binary bằng `command -v php8.3` và dùng môi trường PHP tương ứng của CloudPanel trước khi chạy Composer. Không bỏ qua platform requirements.

Cài Node 24 cho site user bằng nvm.

```bash
curl -fsS https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.5/install.sh -o /tmp/petstation-nvm-install.sh
bash /tmp/petstation-nvm-install.sh
export NVM_DIR="$HOME/.nvm"
. "$NVM_DIR/nvm.sh"
nvm install 24
nvm alias default 24
nvm use 24
node --version
npm --version
```

Vite/Tailwind nằm ở devDependencies, cần chúng để build. Không copy node_modules từ Windows sang ARM. [Node cho PHP site](https://www.cloudpanel.io/docs/v2/php/guides/nodejs/).

Tạo file cấu hình riêng.

```bash
cp .env.production.example .env
chmod 600 .env
nano .env
```

Nano lưu bằng Ctrl+O, Enter, thoát Ctrl+X.

| Nhóm | Cần tự điền |
|---|---|
| APP_URL | URL HTTPS, không có / cuối |
| DB_DATABASE, DB_USERNAME, DB_PASSWORD | Database CloudPanel |
| VietQR | Ngân hàng, số tài khoản, tên người nhận của bạn |
| VNPay | TMN code, hash secret Sandbox và Return URL |
| Gemini | Có thể giữ tắt. Bật khi có API key và biết hạn mức tài khoản |
| Mail | Mặc định log chỉ để demo. Gửi mail quên mật khẩu cần SMTP thật |
| Session | DOMAIN=null và SECURE_COOKIE=true cho HTTPS |

Giá trị có khoảng trắng hoặc # cần dấu nháy kép. Mẫu liệt kê các biến tùy chọn của config dưới dạng comment, không cần bật Redis/AWS/SQS. Múi giờ code đã là Asia/Ho_Chi_Minh.

Cài thư viện PHP lần đầu rồi sinh APP_KEY.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan key:generate
php artisan config:clear
composer check-platform-reqs --no-dev
```

Chỉ sinh khóa một lần, giữ nguyên khi cập nhật, sao lưu riêng tư. Thay khóa có thể làm dữ liệu mã hóa cũ không đọc được.

## 6. Deploy lần đầu

Nhánh remote phải có đủ ba file triển khai mới trước khi chạy.

```bash
bash scripts/deploy.sh --seed
```

Script pull fast-forward, cài thư viện, build, bật bảo trì, migrate, seed, tạo storage link và các cache rồi mở site lại. Khi cập nhật, site được bảo trì từ trước lúc pull. Nếu lỗi sau khi đã bật bảo trì, script giữ bảo trì để bạn sửa và chạy lại. Không tự rollback database.

Seeder tạo dữ liệu demo gồm tài khoản, đơn và lịch mẫu. Script chỉ tự seed khi chưa có user. Mật khẩu mẫu 12345678 được thay bằng giá trị ngẫu nhiên không công bố.

Đặt mật khẩu admin riêng ngay sau seed, trong Bash bằng site user. Lệnh không ghi mật khẩu vào shell history.

```bash
read -r -s -p 'Mật khẩu admin mới, ít nhất 12 ký tự: ' PET_ADMIN_PASSWORD
printf '\n'
export PET_ADMIN_PASSWORD
php artisan tinker --execute='if (strlen(getenv("PET_ADMIN_PASSWORD")) < 12) { throw new RuntimeException("Mat khau qua ngan"); } $u = App\Models\User::where("email", "admin@petstation.vn")->firstOrFail(); $u->forceFill(["password" => Illuminate\Support\Facades\Hash::make(getenv("PET_ADMIN_PASSWORD"))])->save();'
unset PET_ADMIN_PASSWORD
```

Đăng nhập bằng `admin@petstation.vn` và mật khẩu vừa đặt. Staff/customer mẫu cũng đã đổi mật khẩu. Muốn demo các vai trò đó, đổi email trong lệnh trên và đặt mật khẩu riêng.

Không chạy seeder trực tiếp khi đã có dữ liệu thực vì có thể đặt lại dữ liệu/mật khẩu. Nếu seed lỗi giữa chừng, giữ bảo trì, xem log và kiểm tra tài khoản mẫu trước khi mở lại.

### robots.txt và VNPay

```bash
nano public/robots.txt
```

Sửa dòng Sitemap thành URL tuyệt đối theo tên miền thật.

```text
Sitemap: https://petstation-cua-ban.duckdns.org/sitemap.xml
```

Không cần commit tại VPS. Script cho phép riêng thay đổi robots.txt. Nếu upstream sau này cũng sửa file và pull báo xung đột, lưu bản riêng ngoài repo, đối chiếu nội dung rồi áp dụng lại URL. Không dùng reset --hard.

Các route VNPay trong repo dùng GET.

| Mục | URL |
|---|---|
| Return URL | `https://TEN_MIEN/checkout/vnpay-return` |
| IPN URL | `https://TEN_MIEN/payments/vnpay/ipn` |

Điền Return URL vào `VNPAY_RETURN_URL`. IPN đăng ký theo merchant Sandbox, project không có biến VNPAY_IPN_URL. Nếu portal không có mục chỉnh IPN, liên hệ phía Sandbox. Sau đổi env, chạy `php artisan config:cache`.

IPN cần truy cập Internet, không đặt HTTP Basic/chặn đăng nhập trước endpoint. Mở URL IPN không có chữ ký chỉ kiểm tra được kết nối và phản hồi lỗi, cần giao dịch Sandbox để kiểm tra đủ luồng.

## 7. Cron và queue

Dùng crontab của site user.

```bash
command -v php
crontab -e
```

Nếu binary là /usr/bin/php8.3, thêm dòng sau. Thay đường dẫn đúng theo máy bạn, cron dùng PATH tối giản.

```cron
* * * * * cd /home/petstation/htdocs/petstation-cua-ban.duckdns.org/app && /usr/bin/php8.3 artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Một cron là đủ, không thêm lại trong CloudPanel nếu đã có ở đây.

```bash
php artisan schedule:list
```

Scheduler gọi orders:expire-vnpay mỗi phút, hủy đơn quá hạn và trả kho/voucher. Không có cron thì việc này không tự chạy.

Mẫu dùng `QUEUE_CONNECTION=sync`. Mã hiện tại chưa có job ShouldQueue, dispatch hoặc gửi mail qua queue, nên **chưa cần worker**. Queue listener trong composer dev phục vụ phát triển. Nếu sau này thêm job và đổi sang database, cấu hình Supervisor/systemd để giữ queue worker chạy và thêm queue:restart vào quy trình cập nhật.

## 8. Cập nhật lần sau

Sao lưu DB trước. Đăng nhập site user rồi chạy.

```bash
cd /home/petstation/htdocs/petstation-cua-ban.duckdns.org/app
bash scripts/deploy.sh
```

Có thể đặt DEPLOY_BRANCH hoặc truyền cờ như dưới. Script yêu cầu checkout đúng nhánh từ trước, không tự chuyển nhánh.

```bash
bash scripts/deploy.sh --branch=TEN_NHANH
```

Script không sửa .env, không ghi đè code đang sửa và không tự seed khi chạy bình thường. Marker seed nằm trong .git chỉ giúp tránh seed lặp, không thay thế sao lưu database.

## 9. Checklist sau deploy

- [ ] HTTPS hợp lệ, APP_DEBUG=false.
- [ ] Đăng nhập admin mới, đăng ký khách, đăng xuất được.
- [ ] Shop, CSS/JS và ảnh hiển thị.
- [ ] Giỏ hàng, checkout COD tạo đơn/trừ kho đúng.
- [ ] VietQR đúng ngân hàng, người nhận, số tiền. Báo đã chuyển khoản vẫn cần staff đối soát.
- [ ] VNPay Sandbox về đúng hostname, IPN cập nhật đơn.
- [ ] Đơn VNPay bỏ thanh toán tự hủy sau hạn.
- [ ] Spa đặt được, lịch chồng lấn bị chặn.
- [ ] /sitemap.xml, các URL bên trong và /robots.txt đúng.
- [ ] /.env, /composer.json không trả nội dung cấu hình.
- [ ] Có bản sao .env, DB và ảnh ngoài VPS.

## 10. Xử lý lỗi

| Dấu hiệu | Cách xử lý |
|---|---|
| Timeout | Kiểm tra IP/public subnet/Internet Gateway, VCN/NSG và iptables. Trên VPS thử curl -I http://127.0.0.1 để tách lỗi mạng khỏi web server. |
| Trang mặc định/404 mọi route | Kiểm tra domain, root app/public, template Laravel. |
| 500 | Xem storage/logs/laravel-*.log và CloudPanel Logs. Kiểm tra .env, PHP/extensions và quyền thư mục. Không bật debug công khai. |
| 419 | Đồng nhất HTTPS hostname, APP_URL đúng, DOMAIN=null, secure cookie=true, xóa cookie cũ, config:clear và kiểm tra CSRF/origin. |
| Ảnh 404 | Kiểm tra public/storage bằng ls -l, storage:link và file gốc storage/app/public. Copy DB không copy ảnh upload. |
| Vite manifest not found | Chạy npm ci --include=dev và npm run build. Không để public/hot từ máy dev trên server. |
| Composer báo PHP | Kiểm tra CLI và PHP site, composer check-platform-reqs --no-dev, cài extensions phù hợp. |
| VNPay chưa cấu hình | Kiểm tra VNPAY_TMN_CODE, VNPAY_HASH_SECRET và config cache. |
| Migration trùng payment_transaction_ref | Sao lưu, đối soát mã giao dịch cũ trước khi thêm unique index. Không xóa mã chỉ để qua migration. |
| Pull bị chặn | Kiểm tra nhánh, thay đổi cục bộ và GitHub. Xử lý nội dung thay đổi trước khi chạy lại. |
| Site bảo trì sau deploy lỗi | Sửa lỗi, chạy lại script. Chỉ chạy artisan up thủ công khi migrate/build/cache đã ổn. |

Nếu lỡ tạo file bằng root, bằng user ubuntu sửa owner cho đúng hai thư mục. Thay tên miền thật.

```bash
sudo chown -R petstation:petstation /home/petstation/htdocs/petstation-cua-ban.duckdns.org/app/storage /home/petstation/htdocs/petstation-cua-ban.duckdns.org/app/bootstrap/cache
```

Sau đó bằng site user trong thư mục app.

```bash
find storage bootstrap/cache -type d -exec chmod 2775 {} +
find storage bootstrap/cache -type f -exec chmod 0664 {} +
```

Không dùng chmod 777. PHP-FPM của site phải chạy bằng site user.

## 11. Sao lưu DB và ảnh

Có thể chọn CloudPanel → Admin Area → Backups và cấu hình nơi lưu ngoài VPS phù hợp ngân sách, thử backup/restore. Nhà cung cấp lưu trữ có thể có phí. [CloudPanel Remote Backups](https://www.cloudpanel.io/docs/v2/admin-area/backups/).

Hoặc dùng mysqldump bằng site user. File chứa mật khẩu nằm ngoài web root.

```bash
nano "$HOME/.my-petstation.cnf"
```

```ini
[client]
host=127.0.0.1
user=petstation
password="THAY_MAT_KHAU_DATABASE"
```

```bash
chmod 600 "$HOME/.my-petstation.cnf"
mkdir -p "$HOME/backups/petstation"
chmod 700 "$HOME/backups" "$HOME/backups/petstation"
mysqldump --defaults-extra-file="$HOME/.my-petstation.cnf" --single-transaction --no-tablespaces petstation > "$HOME/backups/petstation/manual.sql"
test -s "$HOME/backups/petstation/manual.sql"
```

Cron 02:15 hằng ngày, theo giờ server. Giữ dấu escape trước % của date.

```cron
15 2 * * * /usr/bin/mysqldump --defaults-extra-file=/home/petstation/.my-petstation.cnf --single-transaction --no-tablespaces petstation > /home/petstation/backups/petstation/db-$(date +\%F).sql 2>>/home/petstation/backups/petstation/errors.log
```

Kiểm tra dump khác 0 byte, thử import vào DB thử riêng. Theo dõi dung lượng và xóa bản cũ có chủ đích. Sao lưu cả .env, storage/app/public và tải một bản về máy riêng. Dump cùng VPS không bảo vệ khi mất cả VPS.

## 12. Demo qua Cloudflare Tunnel từ Windows/XAMPP

Quick Tunnel tạo link trycloudflare.com tạm, không cần domain/tài khoản Cloudflare. Link đổi mỗi lần chạy, dừng cloudflared thì mất link. Không có cam kết uptime, phù hợp demo. [Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

Dùng database demo local, bật MySQL trong XAMPP. Project phải chạy được local, đã cài Composer dependencies. Trong PowerShell thứ nhất.

```powershell
Set-Location C:\pet\PetStation
$env:Path = "C:\xampp\php;C:\Program Files\nodejs;" + $env:Path
npm.cmd ci
npm.cmd run build
php artisan config:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Giữ cửa sổ chạy. Cửa sổ thứ hai cài cloudflared.

```powershell
winget install --exact --id Cloudflare.cloudflared
```

Nếu thiếu winget, tải Windows 64-bit từ [Cloudflare Downloads](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/downloads/). Mở lại PowerShell sau cài.

```powershell
cloudflared tunnel --url http://localhost:8000
```

Copy URL HTTPS in trên màn hình. Sửa .env của máy Windows.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://TEN_TAM.trycloudflare.com
VNPAY_RETURN_URL=https://TEN_TAM.trycloudflare.com/checkout/vnpay-return
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
```

Giữ nguyên APP_KEY local. Cửa sổ thứ ba xóa config cache rồi giữ scheduler chạy song song.

```powershell
Set-Location C:\pet\PetStation
$env:Path = "C:\xampp\php;" + $env:Path
php artisan config:clear
php artisan schedule:work
```

Nếu tunnel vào Apache XAMPP, dùng cổng VirtualHost có DocumentRoot trỏ public/, tránh dashboard XAMPP và thư mục chứa .env.

### Tunnel bị mixed content, redirect HTTP hoặc 419

APP_URL không tự làm origin HTTP thành HTTPS. Mã hiện tại chưa khai báo trusted proxy trong bootstrap/app.php, nên kiểm tra form/asset trước khi demo.

Có thể khắc phục bằng HTTPS origin XAMPP, không cần sửa app. Sao lưu rồi sửa VirtualHost 443 trong C:\xampp\apache\conf\extra\httpd-ssl.conf, giữ các cài đặt SSL còn lại.

```apache
<VirtualHost _default_:443>
    ServerName localhost:443
    DocumentRoot "C:/pet/PetStation/public"
    SSLEngine on
    SSLCertificateFile "C:/xampp/apache/conf/ssl.crt/server.crt"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl.key/server.key"
    <Directory "C:/pet/PetStation/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Đảm bảo mod_ssl, mod_rewrite và Include httpd-ssl.conf được bật, restart Apache. Mở https://localhost, kiểm tra đó là PetStation. Local có thể dùng chứng chỉ tự ký.

Dừng tunnel cũ bằng Ctrl+C rồi chạy.

```powershell
cloudflared tunnel --url https://localhost:443 --no-tls-verify
```

Cờ no-tls-verify chỉ dành cho chứng chỉ tự ký ở origin localhost, URL công khai vẫn dùng HTTPS Cloudflare. Không dùng cờ này cho origin Internet không tin cậy. Đổi APP_URL/Return URL theo link mới và config:clear lần nữa.

VNPay cần cập nhật IPN merchant theo hostname mới. Không bảo đảm phía Sandbox cập nhật kịp, nên dùng tên miền ổn định khi demo VNPay. Thử COD/VietQR trước.

Máy phải bật, có mạng, giữ các cửa sổ web server/tunnel/scheduler chạy. Nếu config.yml trong .cloudflared gây xung đột quick tunnel, sao lưu rồi tạm đổi tên theo tài liệu Cloudflare. Sau demo, dừng tunnel và khôi phục cấu hình local nếu cần.

## Phạm vi kiểm chứng

Đã đối chiếu repo và nguồn chính thức, kiểm tra cú pháp script. Chưa có VPS/merchant để cài CloudPanel hay chạy giao dịch thật. Menu, hash installer, việc duyệt thẻ và sức chứa Oracle có thể thay đổi. Các bước tạo tài khoản, điền bí mật và kiểm tra nghiệm thu cần thực hiện trên hệ thống của bạn.
