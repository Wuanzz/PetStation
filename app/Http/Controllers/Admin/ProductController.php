<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $products = Product::query()
            ->with('category')
            ->withCount('variants')
            ->withSum('variants as total_stock', 'stock_quantity')
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$keyword}%")
                ->orWhereLike('slug', "%{$keyword}%")))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories', 'filters'));
    }

    public function create()
    {
        return view('admin.products.create', ['categories' => $this->categoryOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $thumbnail = null;

        if ($request->hasFile('thumbnail')) {
            $thumbnail = $request->file('thumbnail')->store('products', 'public');
        }

        $createdProduct = null;

        try {
            DB::transaction(function () use ($data, $request, $thumbnail, &$createdProduct) {
                $product = Product::create($this->productPayload($data, $request, null, $thumbnail));
                foreach ($data['variants'] as $variant) {
                    $product->variants()->create($this->variantPayload($variant));
                }
                $createdProduct = $product;
            });
        } catch (\Throwable $exception) {
            if ($thumbnail) {
                Storage::disk('public')->delete($thumbnail);
            }
            throw $exception;
        }

        if ($createdProduct instanceof Product) {
            ActivityLogger::log(
                action: 'product.created',
                description: "Thêm sản phẩm mới: {$createdProduct->name}",
                subject: $createdProduct,
                properties: [
                    'new' => [
                        'name' => $createdProduct->name,
                        'category_id' => $createdProduct->category_id,
                        'is_active' => (bool) $createdProduct->is_active,
                        'is_featured' => (bool) $createdProduct->is_featured,
                        'variants_count' => count($data['variants']),
                    ],
                ],
                actor: $request->user(),
            );
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã tạo sản phẩm và các biến thể thành công.');
    }

    public function edit(Product $product)
    {
        $product->load('variants');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validatedData($request, $product);
        $newThumbnail = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('products', 'public')
            : null;
        $oldThumbnail = $product->thumbnail;
        $archivedVariantCount = 0;
        $oldSnapshot = [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'is_active' => (bool) $product->is_active,
            'is_featured' => (bool) $product->is_featured,
            'variants_count' => $product->variants()->count(),
        ];

        try {
            DB::transaction(function () use ($data, $request, $product, $newThumbnail, &$archivedVariantCount) {
                $product->update($this->productPayload($data, $request, $product, $newThumbnail));

                $keptIds = [];
                foreach ($data['variants'] as $variant) {
                    if (! empty($variant['id'])) {
                        $existing = $product->variants()->whereKey($variant['id'])->firstOrFail();
                        $existing->update($this->variantPayload($variant));
                        $keptIds[] = $existing->id;
                    } else {
                        $created = $product->variants()->create($this->variantPayload($variant));
                        $keptIds[] = $created->id;
                    }
                }

                $removedVariants = $product->variants()->whereNotIn('id', $keptIds)->get();
                foreach ($removedVariants as $removedVariant) {
                    if ($removedVariant->orderItems()->exists()) {
                        $removedVariant->update(['is_active' => false]);
                        $archivedVariantCount++;
                    } else {
                        $removedVariant->delete();
                    }
                }
            });
        } catch (\Throwable $exception) {
            if ($newThumbnail) {
                Storage::disk('public')->delete($newThumbnail);
            }
            throw $exception;
        }

        if ($newThumbnail && $oldThumbnail && $oldThumbnail !== $newThumbnail) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        $product->refresh();

        ActivityLogger::log(
            action: 'product.updated',
            description: "Cập nhật sản phẩm: {$product->name}",
            subject: $product,
            properties: [
                'old' => $oldSnapshot,
                'new' => [
                    'name' => $product->name,
                    'category_id' => $product->category_id,
                    'is_active' => (bool) $product->is_active,
                    'is_featured' => (bool) $product->is_featured,
                    'variants_count' => $product->variants()->count(),
                    'archived_variants' => $archivedVariantCount,
                ],
            ],
            actor: $request->user(),
        );

        $message = $archivedVariantCount > 0
            ? "Đã cập nhật sản phẩm. Có {$archivedVariantCount} biến thể từng phát sinh đơn hàng nên đã được chuyển sang “Ngừng kinh doanh” thay vì xóa."
            : 'Đã cập nhật sản phẩm và đồng bộ biến thể.';

        return redirect()->route('admin.products.index')->with($archivedVariantCount > 0 ? 'warning' : 'success', $message);
    }

    public function destroy(Product $product)
    {
        if ($product->variants()->whereHas('orderItems')->exists()) {
            $oldActive = (bool) $product->is_active;

            DB::transaction(function () use ($product): void {
                $product->update(['is_active' => false]);
                $product->variants()->update(['is_active' => false]);
            });

            ActivityLogger::log(
                action: 'product.archived',
                description: "Ngừng kinh doanh sản phẩm (đã có đơn hàng): {$product->name}",
                subject: $product,
                properties: [
                    'old' => ['is_active' => $oldActive],
                    'new' => ['is_active' => false],
                ],
            );

            return redirect()->route('admin.products.index')->with(
                'warning',
                'Sản phẩm đã phát sinh đơn hàng nên không thể xóa. PetStation đã chuyển sản phẩm và toàn bộ biến thể sang “Ngừng kinh doanh” để bảo toàn lịch sử đơn hàng.'
            );
        }

        $thumbnail = $product->thumbnail;
        $snapshot = [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'is_active' => (bool) $product->is_active,
        ];

        DB::transaction(fn () => $product->delete());

        if ($thumbnail) {
            Storage::disk('public')->delete($thumbnail);
        }

        ActivityLogger::log(
            action: 'product.deleted',
            description: "Xóa sản phẩm: {$snapshot['name']}",
            subject: $product,
            properties: ['old' => $snapshot],
        );

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa sản phẩm thành công.');
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        $request->merge([
            'variants' => collect($request->input('variants', []))
                ->map(function ($variant) {
                    if (is_array($variant)) {
                        $variant['sku'] = Str::upper(trim((string) ($variant['sku'] ?? '')));
                    }

                    return $variant;
                })
                ->all(),
        ]);

        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'target_species' => ['required', 'in:dog,cat,all'],
            'target_age' => ['required', 'in:junior,adult,senior,all'],
            'care_tag' => ['nullable', 'in:nutrition,hair_care,flea_control,toy_accessory'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.variant_name' => ['required', 'string', 'max:150'],
            'variants.*.sku' => ['required', 'string', 'max:100', 'distinct'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
        ], [
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'thumbnail.image' => 'Tệp ảnh đại diện không hợp lệ.',
            'variants.required' => 'Sản phẩm phải có ít nhất một biến thể.',
            'variants.min' => 'Sản phẩm phải có ít nhất một biến thể.',
            'variants.*.variant_name.required' => 'Vui lòng nhập tên cho mọi biến thể.',
            'variants.*.sku.required' => 'Vui lòng nhập mã SKU cho mọi biến thể.',
            'variants.*.sku.distinct' => 'Mã SKU trong biểu mẫu không được trùng nhau.',
            'variants.*.price.required' => 'Vui lòng nhập giá gốc cho mọi biến thể.',
            'variants.*.stock_quantity.required' => 'Vui lòng nhập tồn kho cho mọi biến thể.',
        ]);

        foreach ($data['variants'] as $index => $variant) {
            if (isset($variant['sale_price']) && $variant['sale_price'] !== null && (float) $variant['sale_price'] > (float) $variant['price']) {
                throw ValidationException::withMessages([
                    "variants.{$index}.sale_price" => 'Giá khuyến mãi không được cao hơn giá gốc.',
                ]);
            }

            $skuExists = ProductVariant::query()
                ->where('sku', $variant['sku'])
                ->when(! empty($variant['id']), fn ($query) => $query->whereKeyNot($variant['id']))
                ->exists();

            if ($skuExists) {
                throw ValidationException::withMessages([
                    "variants.{$index}.sku" => "Mã SKU {$variant['sku']} đã tồn tại.",
                ]);
            }

            if (! empty($variant['id']) && (! $product || ! $product->variants()->whereKey($variant['id'])->exists())) {
                abort(422, 'Biến thể không thuộc sản phẩm đang chỉnh sửa.');
            }
        }

        return $data;
    }

    private function productPayload(array $data, Request $request, ?Product $product, ?string $thumbnail): array
    {
        $payload = [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $product),
            'description' => $data['description'] ?? null,
            'target_species' => $data['target_species'],
            'target_age' => $data['target_age'],
            'care_tag' => $data['care_tag'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($thumbnail) {
            $payload['thumbnail'] = $thumbnail;
        }

        return $payload;
    }

    private function variantPayload(array $variant): array
    {
        return [
            'variant_name' => $variant['variant_name'],
            'sku' => Str::upper(trim($variant['sku'])),
            'price' => $variant['price'],
            'sale_price' => isset($variant['sale_price']) && $variant['sale_price'] !== '' ? $variant['sale_price'] : null,
            'stock_quantity' => $variant['stock_quantity'],
            'is_active' => true,
        ];
    }

    private function categoryOptions()
    {
        return Category::with('parent')->where('is_active', true)->orderBy('name')->get();
    }

    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::slug($name) ?: 'san-pham';
        $slug = $base;
        $counter = 2;

        while (Product::where('slug', $slug)->when($product, fn ($query) => $query->whereKeyNot($product->id))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
