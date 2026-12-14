<?php

namespace App\Console\Commands;

use App\Support\Media;
use Cloudinary\Api\Exception\NotAllowed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PushMedia extends Command
{
    protected $signature = 'media:push {--overwrite : Upload lại cả file đã tồn tại}';

    protected $description = 'Đẩy ảnh từ disk public local lên MEDIA_DISK, giữ đường dẫn và bỏ qua file đã có';

    public function handle(): int
    {
        $name = Media::diskName();
        if ($name === 'public') {
            $this->error('Đặt MEDIA_DISK=cloudinary trước khi chạy. Không đẩy lên chính nguồn.');

            return self::FAILURE;
        }
        $source = Storage::disk('public');
        $destination = Storage::disk($name);
        $files = array_values(array_filter($source->allFiles(), fn ($path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)));
        if ($files === []) {
            $this->error('Không tìm thấy ảnh local. Chạy lệnh trên máy có storage/app/public.');

            return self::FAILURE;
        }
        $uploaded = $skipped = 0;
        foreach ($files as $path) {
            $stream = null;
            try {
                if (! $this->option('overwrite') && $destination->exists($path)) {
                    $skipped++;

                    continue;
                }
                $stream = $source->readStream($path);
                if (! is_resource($stream)) {
                    $this->error("Không đọc được $path");

                    return self::FAILURE;
                }
                if (! $destination->put($path, $stream)) {
                    $this->error("Upload thất bại $path");

                    return self::FAILURE;
                }
            } catch (Throwable $exception) {
                $this->error("Upload thất bại $path: ".$exception->getMessage());
                for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
                    if ($cause instanceof NotAllowed) {
                        $this->error('Kiểm tra quyền API key Cloudinary, đặc biệt quyền tạo/upload tài nguyên (create).');
                        break;
                    }
                }

                return self::FAILURE;
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            $uploaded++;
        }
        $this->info("Đã upload $uploaded ảnh, bỏ qua $skipped ảnh đã có.");

        return self::SUCCESS;
    }
}
