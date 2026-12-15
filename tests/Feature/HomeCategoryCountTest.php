<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeCategoryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_featured_categories_on_home_count_only_active_products_across_active_children_and_match_shop(): void
    {
        $accessoryParent = Category::create([
            'name' => 'Phụ kiện & Đồ chơi',
            'slug' => 'phu-kien-do-choi',
            'is_active' => true,
        ]);
        $collarChild = Category::create([
            'parent_id' => $accessoryParent->id,
            'name' => 'Vòng cổ & Dây dắt',
            'slug' => 'vong-co-day-dat',
            'is_active' => true,
        ]);
        $toyChild = Category::create([
            'parent_id' => $accessoryParent->id,
            'name' => 'Đồ chơi vận động',
            'slug' => 'do-choi-van-dong',
            'is_active' => true,
        ]);
        $inactiveChild = Category::create([
            'parent_id' => $accessoryParent->id,
            'name' => 'Danh mục con tạm ẩn',
            'slug' => 'danh-muc-con-tam-an',
            'is_active' => false,
        ]);

        $this->createProduct($collarChild, 'Vòng cổ 1', true);
        $this->createProduct($collarChild, 'Vòng cổ 2', true);
        $this->createProduct($collarChild, 'Vòng cổ ngừng bán', false);

        $this->createProduct($toyChild, 'Bóng cao su 1', true);
        $this->createProduct($toyChild, 'Bóng cao su 2', true);
        $this->createProduct($toyChild, 'Bóng cao su 3', true);

        $this->createProduct($inactiveChild, 'Sản phẩm thuộc danh mục con ẩn', true);

        $careParent = Category::create([
            'name' => 'Chăm sóc & Vệ sinh',
            'slug' => 'cham-soc-ve-sinh',
            'is_active' => true,
        ]);
        $shampooChild = Category::create([
            'parent_id' => $careParent->id,
            'name' => 'Sữa tắm',
            'slug' => 'sua-tam',
            'is_active' => true,
        ]);

        $this->createProduct($careParent, 'Sản phẩm trực thuộc cha', true);
        $this->createProduct($careParent, 'Sản phẩm trực thuộc cha ngừng bán', false);
        $this->createProduct($shampooChild, 'Sữa tắm thảo mộc', true);
        $this->createProduct($shampooChild, 'Sữa tắm yến mạch', true);

        $inactiveParent = Category::create([
            'name' => 'Danh mục cha tạm ẩn',
            'slug' => 'danh-muc-cha-tam-an',
            'is_active' => false,
        ]);
        $this->createProduct($inactiveParent, 'Sản phẩm thuộc cha ẩn', true);

        $homeResponse = $this->get(route('home'))->assertOk();
        $homeCategories = $homeResponse->viewData('categories')->keyBy('slug');

        $this->assertSame(5, (int) $homeCategories['phu-kien-do-choi']->products_count);
        $this->assertSame(3, (int) $homeCategories['cham-soc-ve-sinh']->products_count);
        $this->assertSame(2, (int) $homeCategories['vong-co-day-dat']->products_count);
        $this->assertSame(3, (int) $homeCategories['do-choi-van-dong']->products_count);
        $this->assertFalse($homeCategories->has('danh-muc-cha-tam-an'));
        $this->assertFalse($homeCategories->has('danh-muc-con-tam-an'));

        $homeResponse
            ->assertSee('Phụ kiện &amp; Đồ chơi', false)
            ->assertSee('5 sản phẩm', false)
            ->assertSee('Chăm sóc &amp; Vệ sinh', false)
            ->assertSee('3 sản phẩm', false)
            ->assertDontSee('Danh mục cha tạm ẩn', false);

        $accessoryShop = $this->get(route('shop.index', ['category' => $accessoryParent->id]))->assertOk();
        $this->assertSame(5, $accessoryShop->viewData('products')->total());
        $accessoryShop->assertSee('Phụ kiện &amp; Đồ chơi (5)', false)
            ->assertSee('— Vòng cổ &amp; Dây dắt (2)', false)
            ->assertSee('— Đồ chơi vận động (3)', false);

        $careShop = $this->get(route('shop.index', ['category' => $careParent->id]))->assertOk();
        $this->assertSame(3, $careShop->viewData('products')->total());

        $collarShop = $this->get(route('shop.index', ['category' => $collarChild->id]))->assertOk();
        $this->assertSame(2, $collarShop->viewData('products')->total());

        $inactiveShop = $this->get(route('shop.index', ['category' => $inactiveParent->id]))->assertOk();
        $this->assertSame(0, $inactiveShop->viewData('products')->total());
    }

    private function createProduct(Category $category, string $name, bool $isActive): Product
    {
        $product = Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug()->append('-'.uniqid())->toString(),
            'target_species' => 'all',
            'target_age' => 'all',
            'is_active' => $isActive,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.strtoupper(uniqid()),
            'variant_name' => 'Mặc định',
            'price' => 100000,
            'stock_quantity' => 10,
            'is_active' => $isActive,
        ]);

        return $product;
    }
}
