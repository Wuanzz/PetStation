<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpaService;
use App\Models\User;
use App\Support\Media;
use Cloudinary\Api\Exception\NotAllowed;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServerlessDeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_urls_support_legacy_paths_absolute_urls_and_empty_values(): void
    {
        config(['filesystems.media' => 'public']);
        $expected = url('/storage/products/a.png');
        foreach (['products/a.png', 'storage/products/a.png', '/storage/products/a.png', 'storage/app/public/products/a.png'] as $path) {
            $this->assertSame($expected, Media::url($path));
        }
        $this->assertSame('https://example.com/a.png', Media::url('https://example.com/a.png'));
        $this->assertNull(Media::url(null));
        $this->assertNull(Media::url(''));
        $this->assertNull(Media::url('../.env'));
    }

    public function test_cloudinary_urls_are_https_and_do_not_need_network_requests(): void
    {
        config(['filesystems.media' => 'cloudinary', 'filesystems.disks.cloudinary.url' => 'cloudinary://key:secret@demo']);
        $url = Media::url('/storage/products/a.png');
        $this->assertStringStartsWith('https://res.cloudinary.com/demo/image/upload/', $url);
        $this->assertStringEndsWith('/products/a.png', parse_url($url, PHP_URL_PATH));
    }

    public function test_cron_rejects_missing_config_and_invalid_tokens_without_session(): void
    {
        config(['cron.secret' => null]);
        $this->getJson('/cron/expire-vnpay')->assertStatus(503)->assertHeader('Cache-Control', 'no-store, private');
        config(['cron.secret' => 'test-secret']);
        $this->getJson('/cron/expire-vnpay')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer wrong')->getJson('/cron/expire-vnpay')->assertUnauthorized();
        $route = app('router')->getRoutes()->getByName('cron.expire-vnpay');
        $this->assertNotContains('web', $route->gatherMiddleware());
        $this->assertNotContains(StartSession::class, $route->gatherMiddleware());
    }

    public function test_cron_expires_orders_once_and_shares_the_console_logic(): void
    {
        config(['cron.secret' => 'test-secret']);
        $user = User::factory()->create();
        $order = Order::create([
            'order_code' => 'EXPIRE', 'user_id' => $user->id, 'receiver_name' => 'Test',
            'receiver_phone' => '0901234567', 'shipping_address' => 'Address', 'subtotal' => 200000,
            'total_amount' => 200000, 'payment_method' => 'vnpay', 'payment_status' => 'unpaid',
            'order_status' => 'pending', 'payment_expires_at' => now()->subMinute(),
        ]);
        $this->withHeader('Authorization', 'Bearer test-secret')->getJson('/cron/expire-vnpay')->assertOk()->assertJson(['processed' => 1]);
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->getJson('/cron/expire-vnpay')->assertOk()->assertJson(['processed' => 0]);
        $this->artisan('orders:expire-vnpay')->assertSuccessful();
    }

    public function test_cron_is_rate_limited(): void
    {
        config(['cron.secret' => 'test-secret']);
        for ($i = 0; $i < 3; $i++) {
            $this->withHeader('Authorization', 'Bearer test-secret')->getJson('/cron/expire-vnpay')->assertOk();
        }
        $this->getJson('/cron/expire-vnpay')->assertStatus(429);
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aU1sAAAAASUVORK5CYII='
        ));
    }

    private function fakeMedia(): void
    {
        config(['filesystems.media' => 'media-test']);
        Storage::fake('media-test');
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }

    public function test_category_upload_and_deletion_use_the_media_disk(): void
    {
        $this->fakeMedia();
        $this->post(route('admin.categories.store'), ['name' => 'Images', 'is_active' => 1,
            'image' => $this->image('category.png')])->assertSessionHasNoErrors();
        $category = Category::firstOrFail();
        Storage::disk('media-test')->assertExists($category->image);
        Storage::disk('public')->assertMissing($category->image);
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHasNoErrors();
        Storage::disk('media-test')->assertMissing($category->image);
    }

    public function test_product_upload_uses_media_disk(): void
    {
        $this->fakeMedia();
        $category = Category::create(['name' => 'Food', 'slug' => 'food', 'is_active' => true]);
        $this->post(route('admin.products.store'), [
            'name' => 'Product', 'category_id' => $category->id, 'target_species' => 'all', 'target_age' => 'all',
            'is_active' => 1, 'thumbnail' => $this->image('product.png'),
            'variants' => [['variant_name' => 'Bag', 'sku' => 'SKU-TEST', 'price' => 100000, 'stock_quantity' => 5]],
        ])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        Storage::disk('media-test')->assertExists($product->thumbnail);
        Storage::disk('public')->assertMissing($product->thumbnail);
        $this->delete(route('admin.products.destroy', $product))->assertSessionHasNoErrors();
        Storage::disk('media-test')->assertMissing($product->thumbnail);
    }

    public function test_spa_upload_uses_media_disk(): void
    {
        $this->fakeMedia();
        $this->post(route('admin.spa-services.store'), [
            'name' => 'Spa', 'duration_minutes' => 60, 'is_active' => 1,
            'image' => $this->image('spa.png'),
            'prices' => [['min_weight_kg' => 0, 'max_weight_kg' => 10, 'price' => 200000]],
        ])->assertSessionHasNoErrors();
        $service = SpaService::firstOrFail();
        Storage::disk('media-test')->assertExists($service->image);
        Storage::disk('public')->assertMissing($service->image);
        $this->delete(route('admin.spa-services.destroy', $service))->assertSessionHasNoErrors();
        Storage::disk('media-test')->assertMissing($service->image);
    }

    public function test_media_push_keeps_paths_and_is_repeatable(): void
    {
        config(['filesystems.media' => 'media-test']);
        Storage::fake('media-test');
        Storage::fake('public');
        Storage::disk('public')->put('products/a.png', 'first-image');
        $this->artisan('media:push')->assertSuccessful();
        $this->assertSame('first-image', Storage::disk('media-test')->get('products/a.png'));
        Storage::disk('public')->put('products/a.png', 'changed-image');
        $this->artisan('media:push')->assertSuccessful();
        $this->assertSame('first-image', Storage::disk('media-test')->get('products/a.png'));
        $this->artisan('media:push --overwrite')->assertSuccessful();
        $this->assertSame('changed-image', Storage::disk('media-test')->get('products/a.png'));
    }

    public function test_media_push_accepts_adapter_that_closes_the_stream(): void
    {
        config(['filesystems.media' => 'media-test']);
        Storage::fake('public')->put('products/a.png', 'image');
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->with('products/a.png')->andReturnFalse();
        $disk->shouldReceive('put')->once()->andReturnUsing(function ($path, $stream) {
            $this->assertSame('products/a.png', $path);
            $this->assertTrue(is_resource($stream));
            fclose($stream);

            return true;
        });
        Storage::set('media-test', $disk);

        $this->artisan('media:push')->expectsOutput('Đã upload 1 ảnh, bỏ qua 0 ảnh đã có.')->assertSuccessful();
    }

    public function test_media_push_preserves_permission_error_after_adapter_closes_stream(): void
    {
        config(['filesystems.media' => 'media-test']);
        Storage::fake('public')->put('products/a.png', 'image');
        $message = 'Request forbidden due to missing permissions (actions=["create"])';
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->andReturnFalse();
        $disk->shouldReceive('put')->once()->andReturnUsing(function ($path, $stream) use ($message) {
            fclose($stream);
            throw new NotAllowed($message);
        });
        Storage::set('media-test', $disk);

        $this->artisan('media:push')
            ->expectsOutput('Upload thất bại products/a.png: '.$message)
            ->expectsOutput('Kiểm tra quyền API key Cloudinary, đặc biệt quyền tạo/upload tài nguyên (create).')
            ->assertFailed();
    }

    public function test_media_push_reports_generic_error_and_closes_remaining_stream(): void
    {
        config(['filesystems.media' => 'media-test']);
        Storage::fake('public')->put('products/a.png', 'image');
        $capturedStream = null;
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->andReturnFalse();
        $disk->shouldReceive('put')->once()->andReturnUsing(function ($path, $stream) use (&$capturedStream) {
            $capturedStream = $stream;
            throw new \RuntimeException('Connection timed out');
        });
        Storage::set('media-test', $disk);

        $this->artisan('media:push')
            ->expectsOutput('Upload thất bại products/a.png: Connection timed out')
            ->assertFailed();
        $this->assertFalse(is_resource($capturedStream));
    }
}
