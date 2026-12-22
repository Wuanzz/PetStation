<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Support\PublicMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_complete_seo_meta_tags_open_graph_and_single_h1(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/hat-royal-canin.webp', 'fake-image-bytes');

        $category = Category::create([
            'name' => 'Thức ăn cho chó',
            'slug' => 'thuc-an-cho-cho',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Hạt dinh dưỡng Royal Canin Mini Adult',
            'slug' => 'hat-dinh-duong-royal-canin-mini-adult',
            'description' => "Thức ăn hạt cân bằng dinh dưỡng cho chó trưởng thành.\nHỗ trợ tiêu hóa và lông mượt.",
            'thumbnail' => 'products/hat-royal-canin.webp',
            'target_species' => 'dog',
            'target_age' => 'adult',
            'is_featured' => true,
            'is_active' => true,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'RC-MINI-2KG',
            'variant_name' => 'Túi 2kg',
            'price' => 350000,
            'stock_quantity' => 15,
            'is_active' => true,
        ]);

        $spaService = SpaService::create([
            'name' => 'Combo Spa Toàn Diện',
            'slug' => 'combo-spa-toan-dien',
            'description' => 'Tắm sục thảo dược, vệ sinh tai móng và cắt tỉa tạo kiểu.',
            'duration_minutes' => 90,
            'is_active' => true,
        ]);

        SpaServicePrice::create([
            'spa_service_id' => $spaService->id,
            'min_weight_kg' => 0,
            'max_weight_kg' => 10,
            'price' => 250000,
        ]);

        $publicRoutes = [
            ['url' => route('home'), 'canonical' => route('home'), 'ogType' => 'website'],
            ['url' => route('shop.index'), 'canonical' => route('shop.index'), 'ogType' => 'website'],
            ['url' => route('shop.show', $product->slug), 'canonical' => route('shop.show', $product->slug), 'ogType' => 'product'],
            ['url' => route('spa.index'), 'canonical' => route('spa.index'), 'ogType' => 'website'],
        ];

        foreach ($publicRoutes as $page) {
            $response = $this->get($page['url'])->assertOk();
            $html = $response->getContent();

            $this->assertMatchesRegularExpression('/<title>[^<]+<\/title>/', $html);
            $this->assertMatchesRegularExpression('/<meta\s+name="description"\s+content="[^"]+"/i', $html);
            $this->assertMatchesRegularExpression('/<meta\s+name="robots"\s+content="index,\s*follow"/i', $html);
            $this->assertStringContainsString('<link rel="canonical" href="'.$page['canonical'].'">', $html);
            $this->assertStringContainsString('<meta property="og:type" content="'.$page['ogType'].'">', $html);
            $this->assertMatchesRegularExpression('/<meta\s+property="og:title"\s+content="[^"]+"/i', $html);
            $this->assertMatchesRegularExpression('/<meta\s+property="og:description"\s+content="[^"]+"/i', $html);
            $this->assertStringContainsString('<meta property="og:url" content="'.$page['canonical'].'">', $html);
            $this->assertMatchesRegularExpression('/<meta\s+property="og:image"\s+content="[^"]+"/i', $html);
            $this->assertMatchesRegularExpression('/<meta\s+name="twitter:card"\s+content="[^"]+"/i', $html);
            $this->assertMatchesRegularExpression('/<meta\s+name="twitter:title"\s+content="[^"]+"/i', $html);
            $this->assertMatchesRegularExpression('/<meta\s+name="twitter:description"\s+content="[^"]+"/i', $html);

            $h1Count = preg_match_all('/<h1\b[^>]*>/i', $html);
            $this->assertSame(1, $h1Count, "Expected exactly 1 <h1> on {$page['url']}, found {$h1Count}.");
        }

        $productHtml = $this->get(route('shop.show', $product->slug))->assertOk()->getContent();
        $expectedImage = PublicMedia::url($product->thumbnail);

        $this->assertNotNull($expectedImage);
        $this->assertStringContainsString($product->name.' | PetStation', $productHtml);
        $this->assertStringContainsString('Thức ăn hạt cân bằng dinh dưỡng cho chó trưởng thành.', $productHtml);
        $this->assertStringContainsString('<meta property="og:image" content="'.$expectedImage.'">', $productHtml);
    }

    public function test_private_and_admin_pages_render_noindex_nofollow_meta_robots(): void
    {
        $category = Category::create([
            'name' => 'Phụ kiện',
            'slug' => 'phu-kien',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Dây dắt thú cưng',
            'slug' => 'day-dat-thu-cung',
            'target_species' => 'dog',
            'target_age' => 'all',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DD-01',
            'variant_name' => 'Size M',
            'price' => 120000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs($customer);
        $this->post(route('cart.add'), [
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        foreach ([
            route('cart.index'),
            route('checkout.index'),
            route('profile.edit'),
            route('my-orders.index'),
            route('my-pets.index'),
            route('my-pets.create'),
            route('my-appointments.index'),
        ] as $privateUrl) {
            $this->get($privateUrl)
                ->assertOk()
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_dynamic_sitemap_returns_valid_xml_with_public_urls_and_only_active_products(): void
    {
        $activeCategory = Category::create([
            'name' => 'Đồ chơi',
            'slug' => 'do-choi',
            'is_active' => true,
        ]);

        $inactiveCategory = Category::create([
            'name' => 'Danh mục ẩn',
            'slug' => 'danh-muc-an',
            'is_active' => false,
        ]);

        $activeProduct = Product::create([
            'category_id' => $activeCategory->id,
            'name' => 'Bóng cao su cho chó',
            'slug' => 'bong-cao-su-cho-cho',
            'target_species' => 'dog',
            'target_age' => 'all',
            'is_active' => true,
        ]);

        $inactiveProduct = Product::create([
            'category_id' => $activeCategory->id,
            'name' => 'Sản phẩm tạm ẩn',
            'slug' => 'san-pham-tam-an',
            'target_species' => 'all',
            'target_age' => 'all',
            'is_active' => false,
        ]);

        $productInInactiveCategory = Product::create([
            'category_id' => $inactiveCategory->id,
            'name' => 'Sản phẩm trong danh mục ẩn',
            'slug' => 'san-pham-trong-danh-muc-an',
            'target_species' => 'all',
            'target_age' => 'all',
            'is_active' => true,
        ]);

        $response = $this->get(route('sitemap'))->assertOk();

        $contentType = (string) $response->headers->get('Content-Type');
        $this->assertStringContainsString('application/xml', $contentType);

        $xmlContent = $response->getContent();
        $xml = simplexml_load_string($xmlContent);
        $this->assertNotFalse($xml, 'Sitemap response is not valid XML.');

        $locations = [];
        foreach ($xml->url as $urlNode) {
            $locations[] = (string) $urlNode->loc;
            $this->assertNotEmpty((string) $urlNode->lastmod);
        }

        $this->assertContains(route('home'), $locations);
        $this->assertContains(route('shop.index'), $locations);
        $this->assertContains(route('spa.index'), $locations);
        $this->assertContains(route('shop.show', $activeProduct->slug), $locations);
        $this->assertNotContains(route('shop.show', $inactiveProduct->slug), $locations);
        $this->assertNotContains(route('shop.show', $productInInactiveCategory->slug), $locations);
    }

    public function test_robots_txt_exists_and_contains_disallow_rules_and_sitemap(): void
    {
        $robotsPath = public_path('robots.txt');
        $this->assertFileExists($robotsPath);

        $content = file_get_contents($robotsPath);
        $this->assertIsString($content);
        $this->assertStringContainsString('User-agent: *', $content);

        foreach ([
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /orders',
            'Disallow: /my-orders',
            'Disallow: /profile',
            'Disallow: /pets',
            'Disallow: /my-pets',
            'Disallow: /webhooks',
        ] as $rule) {
            $this->assertStringContainsString($rule, $content);
        }

        $this->assertMatchesRegularExpression('/^Sitemap:\s+\S+\/sitemap\.xml$/m', $content);
    }
}
