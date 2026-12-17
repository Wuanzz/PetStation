<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopHeroBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_hero_prefers_valid_product_image_and_renders_full_long_name_below_image(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Dinh dưỡng chó mèo',
            'slug' => 'dinh-duong-cho-meo',
            'is_active' => true,
        ]);

        // Product with a broken/non-existent thumbnail should be skipped in favor of a valid one.
        $brokenProduct = $this->createProduct($category, [
            'name' => 'Sản phẩm thiếu file ảnh',
            'slug' => 'san-pham-thieu-file-anh',
            'thumbnail' => 'products/missing-file.png',
            'is_featured' => true,
        ]);

        Storage::disk('public')->put('products/hat-royal-canin-long.webp', 'fake-webp-content');
        $longName = 'Thức ăn hạt dinh dưỡng toàn diện Royal Canin Mini Adult dành cho chó trưởng thành giống nhỏ';
        $validProduct = $this->createProduct($category, [
            'name' => $longName,
            'slug' => 'hat-royal-canin-long',
            'thumbnail' => 'products/hat-royal-canin-long.webp',
            'is_featured' => false,
        ]);

        $response = $this->get(route('shop.index'))->assertOk();
        $html = $response->getContent();

        $this->assertSame($validProduct->id, $response->viewData('bannerProduct')->id);
        $this->assertNotSame($brokenProduct->id, $response->viewData('bannerProduct')->id);

        $heroSection = $this->extractHeroSection($html);
        $this->assertStringContainsString('/storage/products/hat-royal-canin-long.webp', $heroSection);
        $this->assertStringContainsString('aspect-square', $heroSection);
        $this->assertStringContainsString('object-contain', $heroSection);
        $this->assertStringContainsString($longName, $heroSection);
        $this->assertStringNotContainsString('line-clamp-1', $heroSection);
        $this->assertStringNotContainsString('truncate', $heroSection);
        $this->assertStringNotContainsString('absolute inset-x-2 bottom-2', $heroSection);
    }

    public function test_shop_hero_renders_safe_svg_fallback_when_product_image_is_missing_or_catalog_empty(): void
    {
        Storage::fake('public');

        // Empty catalog case
        $emptyResponse = $this->get(route('shop.index'))->assertOk();
        $this->assertNull($emptyResponse->viewData('bannerProduct'));
        $emptyHero = $this->extractHeroSection($emptyResponse->getContent());
        $this->assertStringNotContainsString('<img', $emptyHero);
        $this->assertStringContainsString('role="img"', $emptyHero);
        $this->assertStringContainsString('Sản phẩm PetStation', $emptyHero);

        // Product exists, but thumbnail file is missing on disk
        $category = Category::create([
            'name' => 'Phụ kiện',
            'slug' => 'phu-kien',
            'is_active' => true,
        ]);
        $productName = 'Vòng cổ phản quang siêu nhẹ cho bé cưng năng động';
        $this->createProduct($category, [
            'name' => $productName,
            'slug' => 'vong-co-phan-quang',
            'thumbnail' => 'products/does-not-exist.jpg',
        ]);

        $missingImageResponse = $this->get(route('shop.index'))->assertOk();
        $missingHero = $this->extractHeroSection($missingImageResponse->getContent());
        $this->assertStringNotContainsString('<img', $missingHero);
        $this->assertStringContainsString('role="img"', $missingHero);
        $this->assertStringContainsString($productName, $missingHero);
        // Should not render duplicate caption text/badge inside the placeholder when caption is placed below.
        $this->assertStringNotContainsString('Sản phẩm PetStation', $missingHero);
        $this->assertStringNotContainsString('line-clamp-2', $missingHero);
    }

    public function test_pet_image_supports_png_jpg_jpeg_and_webp_with_onerror_fallback(): void
    {
        Storage::fake('public');

        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $path = "products/sample.{$ext}";
            Storage::disk('public')->put($path, "fake-{$ext}-bytes");

            $html = Blade::render('<x-pet-image :path="$path" alt="Test image" />', compact('path'));
            $this->assertStringContainsString('<img', $html);
            $this->assertStringContainsString("/storage/{$path}", $html);
            $this->assertStringContainsString('onerror=', $html);
            $this->assertStringContainsString('data-pet-image-fallback', $html);
        }

        $invalidHtml = Blade::render('<x-pet-image path="products/script.svg" alt="Invalid image" />');
        $this->assertStringNotContainsString('<img', $invalidHtml);
        $this->assertStringContainsString('role="img"', $invalidHtml);
    }

    private function extractHeroSection(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*>.*?Cửa hàng PetStation.*?<\/section>/s', $html, $matches),
            'Could not find shop hero section in HTML.'
        );

        return $matches[0];
    }

    private function createProduct(Category $category, array $overrides = []): Product
    {
        $product = Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Sản phẩm mẫu',
            'slug' => 'san-pham-mau-'.uniqid(),
            'thumbnail' => null,
            'target_species' => 'all',
            'target_age' => 'all',
            'is_featured' => false,
            'is_active' => true,
        ], $overrides));

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.strtoupper(uniqid()),
            'variant_name' => 'Mặc định',
            'price' => 120000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        return $product;
    }
}
