<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'approved' => ['nullable', Rule::in(['0', '1'])],
        ]);

        $reviews = Review::query()
            ->with(['user', 'product'])
            ->when($filters['q'] ?? null, function ($query, $keyword) {
                $query->where(function ($nested) use ($keyword) {
                    $nested->where('comment', 'like', "%{$keyword}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->when(($filters['approved'] ?? null) !== null, fn ($query) => $query->where('is_approved', (bool) $filters['approved']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggle(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('success', $review->is_approved ? 'Đã hiển thị đánh giá.' : 'Đã ẩn đánh giá.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Đã xóa bình luận vi phạm.');
    }
}
