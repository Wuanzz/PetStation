<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $categoryValue = $request->input('category');
        $currentCategory = filled($categoryValue) && is_scalar($categoryValue)
            ? Category::where('slug', (string) $categoryValue)->first() : null;
        if (! $currentCategory && is_scalar($categoryValue) && ctype_digit((string) $categoryValue)) {
            $currentCategory = Category::find($categoryValue);
            if ($currentCategory) {
                $request->merge(['category' => $currentCategory->slug]);
            }
        }
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'species' => ['nullable', 'in:dog,cat,all'],
            'age' => ['nullable', 'in:junior,adult,senior'],
            'care_tag' => ['nullable', 'in:nutrition,hair_care,flea_control,toy_accessory'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', ...($request->filled('min_price') ? ['gte:min_price'] : [])],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,rating'],
            'recommended' => ['nullable', 'boolean'],
        ], [
            'category.exists' => 'Danh mục đã chọn không tồn tại.',
            'max_price.gte' => 'Giá cao nhất phải lớn hơn hoặc bằng giá thấp nhất.',
        ]);

        $activePet = Auth::check() ? Auth::user()->activePet : null;
        $isRecommended = (bool) ($filters['recommended'] ?? false) && $activePet;
        $prioritizeHairCare = false;

        if ($isRecommended) {
            $filters['species'] = in_array($activePet->species, ['dog', 'cat'], true)
                ? $activePet->species
                : 'all';
            if ($activePet->age_months !== null) {
                $filters['age'] = $this->ageGroup($activePet->age_months);
            }
            $healthNote = Str::lower(Str::ascii((string) $activePet->health_note));
            $prioritizeHairCare = Str::contains($healthNote, [
                'da', 'long', 'rụng', 'rung', 'gàu', 'gau', 'ngứa', 'ngua', 'viêm', 'viem',
            ]);
        }

        $query = Product::query()
            ->with(['category', 'variants' => fn ($query) => $query->where('is_active', true)->orderBy('price')])
            ->withAvg(['reviews as approved_reviews_avg_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));

        if (! empty($filters['q'])) {
            $keyword = trim($filters['q']);
            $query->where(function (Builder $query) use ($keyword) {
                $query->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if (! empty($filters['category'])) {
            $category = Category::with('children:id,parent_id')->where('slug', $filters['category'])->first();
            $categoryIds = $category ? $category->children->pluck('id')->push($category->id) : collect();
            $query->whereIn('category_id', $categoryIds);
        }

        if (! empty($filters['species']) && $filters['species'] !== 'all') {
            $query->whereIn('target_species', [$filters['species'], 'all']);
        }

        if (! empty($filters['age'])) {
            $query->whereIn('target_age', [$filters['age'], 'all']);
        }

        if (! empty($filters['care_tag'])) {
            $query->where('care_tag', $filters['care_tag']);
        }

        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas('variants', function (Builder $query) use ($filters) {
                $query->where('is_active', true);
                if (isset($filters['min_price'])) {
                    $query->whereRaw('COALESCE(sale_price, price) >= ?', [$filters['min_price']]);
                }
                if (isset($filters['max_price'])) {
                    $query->whereRaw('COALESCE(sale_price, price) <= ?', [$filters['max_price']]);
                }
            });
        }

        if ($prioritizeHairCare) {
            $query->orderByRaw("CASE WHEN care_tag = 'hair_care' THEN 0 ELSE 1 END");
        }

        $minimumPrice = '(SELECT MIN(COALESCE(product_variants.sale_price, product_variants.price)) FROM product_variants WHERE product_variants.product_id = products.id AND product_variants.is_active = 1)';
        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderByRaw("{$minimumPrice} ASC"),
            'price_desc' => $query->orderByRaw("{$minimumPrice} DESC"),
            'rating' => $query->orderByDesc('approved_reviews_avg_rating')->orderByDesc('approved_reviews_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::query()
            ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('client.shop.index', compact(
            'products', 'categories', 'filters', 'activePet', 'isRecommended', 'prioritizeHairCare', 'currentCategory'
        ));
    }

    public function show(string $slug)
    {
        $product = Product::query()
            ->with([
                'category',
                'variants' => fn ($query) => $query->where('is_active', true)->orderBy('price'),
                'reviews' => fn ($query) => $query->where('is_approved', true)->with('user')->latest(),
            ])
            ->withAvg(['reviews as approved_reviews_avg_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->with(['variants' => fn ($query) => $query->where('is_active', true)])
            ->withAvg(['reviews as approved_reviews_avg_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('client.shop.show', compact('product', 'relatedProducts'));
    }

    private function ageGroup(int $ageMonths): string
    {
        if ($ageMonths < 12) {
            return 'junior';
        }

        return $ageMonths <= 84 ? 'adult' : 'senior';
    }
}
