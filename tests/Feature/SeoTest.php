<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_lists_active_public_urls_and_excludes_inactive_records(): void
    {
        $activeCategory = Category::create([
            'name' => 'Thức ăn cho chó',
            'slug' => 'thuc-an-cho-cho',
            'is_active' => true,
        ]);

        $inactiveCategory = Category::create([
            'name' => 'Danh mục ẩn',
            'slug' => 'danh-muc-an',
            'is_active' => false,
        ]);

        $activeProduct = Product::create([
            'category_id' => $activeCategory->id,
            'name' => 'Hạt dinh dưỡng Corgi',
            'slug' => 'hat-dinh-duong-corgi',
            'description' => 'Hạt giàu đạm cho chó Corgi.',
            'is_active' => true,
        ]);

        $inactiveProduct = Product::create([
            'category_id' => $activeCategory->id,
            'name' => 'Sản phẩm tạm ẩn',
            'slug' => 'san-pham-tam-an',
            'is_active' => false,
        ]);

        $productInInactiveCategory = Product::create([
            'category_id' => $inactiveCategory->id,
            'name' => 'Sản phẩm thuộc danh mục ẩn',
            'slug' => 'san-pham-danh-muc-an',
            'is_active' => true,
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee(route('home'), false);
        $response->assertSee(route('shop.index'), false);
        $response->assertSee(route('spa.index'), false);
        $response->assertSee(route('shop.index', ['category' => $activeCategory->slug]), false);
        $response->assertSee(route('shop.show', $activeProduct->slug), false);
        $response->assertDontSee($inactiveCategory->slug, false);
        $response->assertDontSee($inactiveProduct->slug, false);
        $response->assertDontSee($productInInactiveCategory->slug, false);
    }

    public function test_client_pages_render_open_graph_and_seo_meta_tags(): void
    {
        $category = Category::create([
            'name' => 'Phụ kiện thú cưng',
            'slug' => 'phu-kien-thu-cung',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Vòng cổ phản quang PetStation',
            'slug' => 'vong-co-phan-quang',
            'description' => 'Vòng cổ an toàn khi dắt thú cưng đi dạo buổi tối.',
            'thumbnail' => 'products/vong-co.png',
            'is_active' => true,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'VC-001',
            'variant_name' => 'Size M',
            'price' => 120000,
            'stock_quantity' => 10,
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('<meta property="og:type" content="website">', false);
        $homeResponse->assertSee('<meta property="og:site_name" content="PetStation">', false);
        $homeResponse->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        $productResponse = $this->get(route('shop.show', $product->slug));
        $productResponse->assertOk();
        $productResponse->assertSee('<meta property="og:type" content="product">', false);
        $productResponse->assertSee('<meta property="og:title" content="Vòng cổ phản quang PetStation | PetStation">', false);
        $productResponse->assertSee('products/vong-co.png', false);
        $productResponse->assertSee('<link rel="canonical" href="'.route('shop.show', $product->slug).'">', false);
    }
}
