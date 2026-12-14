#!/usr/bin/env bash
# Chạy bằng site user của CloudPanel, tại thư mục chứa artisan.
set -euo pipefail
umask 0027

# Đọc toàn bộ thân hàm trước git pull để script có thể tự được cập nhật an toàn.
main() {

BRANCH="${DEPLOY_BRANCH:-feat/seo-enhancements}"
SEED=false
for arg in "$@"; do
    case "$arg" in
        --seed) SEED=true ;;
        --branch=*) BRANCH="${arg#--branch=}" ;;
        --help|-h)
            printf '%s\n' 'Dùng: bash scripts/deploy.sh [--seed] [--branch=feat/seo-enhancements]' \
                'Hoặc đặt DEPLOY_BRANCH. --seed chỉ dành cho database mới, chưa có user.'
            exit 0 ;;
        *) printf 'Tham số không hợp lệ: %s\n' "$arg" >&2; exit 2 ;;
    esac
done

fail() { printf 'Dừng deploy. %s\n' "$*" >&2; exit 1; }
for tool in git php composer npm node flock find chmod readlink realpath id; do
    command -v "$tool" >/dev/null || fail "Thiếu lệnh $tool. Xem DEPLOY.md."
done
[[ "$(id -u)" != 0 ]] || fail 'Hãy đăng nhập bằng site user, không chạy deploy bằng root.'
[[ -f artisan && -f composer.lock && -f package-lock.json ]] || fail 'Cần cd vào thư mục project có artisan.'
[[ -f .env ]] || fail 'Chưa có .env. Sao chép .env.production.example rồi điền cấu hình.'
php <<'PHP'
<?php
$text = file_get_contents('.env');
if (!preg_match('/^[ \t]*APP_KEY[ \t]*=[ \t]*([^\r\n]*)/m', $text, $m)) {
    fwrite(STDERR, "Thiếu APP_KEY trong .env.\n"); exit(1);
}
$key = trim(trim($m[1]), "\"'");
$decoded = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
if (!is_string($decoded) || strlen($decoded) !== 32) {
    fwrite(STDERR, "APP_KEY rỗng hoặc chưa thiết lập. Chạy php artisan key:generate.\n"); exit(1);
}
PHP
git check-ref-format --branch "$BRANCH" >/dev/null
[[ "$(git branch --show-current)" == "$BRANCH" ]] || fail "Đang ở sai nhánh. Cần nhánh $BRANCH."
git diff --cached --quiet || fail 'Có thay đổi đã stage. Lưu và xử lý riêng trước khi deploy.'
# Cho phép robots.txt tùy biến theo tên miền. git pull sẽ dừng nếu upstream xung đột.
changed="$(git diff --name-only)"
while IFS= read -r file; do
    [[ -z "$file" || "$file" == public/robots.txt ]] || fail "Có file đang sửa: $file"
done <<< "$changed"

lock_file="$(git rev-parse --git-path petstation-deploy.lock)"
exec 9>"$lock_file"
flock -n 9 || fail 'Một phiên deploy khác đang chạy.'

maintenance=false
finish() {
    local code=$?
    trap - EXIT
    if (( code != 0 )); then
        printf 'Deploy lỗi, mã %s. Không tự rollback database.\n' "$code" >&2
        if [[ "$maintenance" == true ]]; then
            printf '%s\n' 'Site vẫn bảo trì. Sửa lỗi, chạy lại deploy, chỉ chạy php artisan up khi đã kiểm tra xong.' >&2
        fi
    fi
    exit "$code"
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

if [[ -f vendor/autoload.php ]]; then
    php artisan down --retry=60
    maintenance=true
fi
git pull --ff-only origin "$BRANCH"

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 2775 {} +
find storage bootstrap/cache -type f -exec chmod 0664 {} +
chmod 0600 .env
export COMPOSER_NO_INTERACTION=1
if [[ -f vendor/autoload.php ]]; then php artisan config:clear; fi
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan config:clear
php artisan down --retry=60
maintenance=true

# Vite/Tailwind ở devDependencies nên cần cài chúng trong bước build.
npm ci --include=dev
npm run build
php artisan migrate --force

seed_marker="$(git rev-parse --git-path petstation-seeded)"
if [[ "$SEED" == true && ! -f "$seed_marker" ]]; then
    # Seeder đặt lại mật khẩu/dữ liệu mẫu. Chỉ seed tự động trên DB chưa có user.
    php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (App\Models\User::withTrashed()->exists()) {
    fwrite(STDERR, "DB đã có tài khoản. Không tự seed lại. Chạy deploy không có --seed.\n"); exit(1);
}
PHP
    php artisan db:seed --force
    # Vô hiệu hóa mật khẩu công khai từ seed, không in mật khẩu mới ra log.
    php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Models\User::query()->eachById(function ($user) {
    if (Illuminate\Support\Facades\Hash::check('12345678', $user->password)) {
        $user->forceFill(['password' => Illuminate\Support\Facades\Hash::make(bin2hex(random_bytes(32)))])->save();
    }
});
PHP
    touch "$seed_marker"
    printf '%s\n' 'Đã seed và vô hiệu hóa mật khẩu mẫu. Đặt mật khẩu admin theo DEPLOY.md.'
elif [[ "$SEED" == true ]]; then
    printf '%s\n' 'Đã seed trước đây, bỏ qua để không đặt lại dữ liệu.'
fi

if [[ -L public/storage ]]; then
    [[ "$(readlink -f public/storage)" == "$(realpath storage/app/public)" ]] \
        || fail 'public/storage đang trỏ sai nơi. Kiểm tra liên kết, không xóa dữ liệu.'
elif [[ -e public/storage ]]; then
    fail 'public/storage là file/thư mục thật. Sao lưu và xử lý riêng trước khi tạo liên kết.'
else
    php artisan storage:link
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
find storage bootstrap/cache -type d -exec chmod 2775 {} +
find storage bootstrap/cache -type f -exec chmod 0664 {} +
php artisan up
maintenance=false
printf '%s\n' 'Deploy thành công. Kiểm tra checklist trong DEPLOY.md.'

}
main "$@"
