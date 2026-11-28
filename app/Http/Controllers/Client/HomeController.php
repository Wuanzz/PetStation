<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\SpaService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('name')
            ->limit(8)
            ->get();

        $products = Product::query()
            ->with([
                'category:id,name,slug',
                'variants' => fn ($query) => $query->where('is_active', true)->orderByRaw('COALESCE(sale_price, price)')->orderBy('price'),
            ])
            ->withAvg(['reviews as approved_reviews_avg_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(8)
            ->get();

        $spaServices = SpaService::query()
            ->with(['prices' => fn ($query) => $query->orderBy('price')])
            ->where('is_active', true)
            ->latest()
            ->limit(3)
            ->get();

        $ratingSummary = Review::query()
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        return view('client.home', compact('categories', 'products', 'spaServices', 'ratingSummary'));
    }
}
