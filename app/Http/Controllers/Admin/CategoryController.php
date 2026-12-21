<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'level' => ['nullable', 'in:parent,child'],
        ]);

        $categories = Category::query()
            ->with('parent')
            ->withCount(['children', 'products'])
            ->when($filters['q'] ?? null, function ($query, $keyword) {
                $query->where(fn ($nested) => $nested
                    ->whereLike('name', "%{$keyword}%")
                    ->orWhereLike('slug', "%{$keyword}%"));
            })
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when(($filters['level'] ?? null) === 'parent', fn ($query) => $query->whereNull('parent_id'))
            ->when(($filters['level'] ?? null) === 'child', fn ($query) => $query->whereNotNull('parent_id'))
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN id ELSE parent_id END')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.categories.index', compact('categories', 'filters'));
    }

    public function create()
    {
        return view('admin.categories.create', ['parentCategories' => $this->parentOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category = Category::create($data);

        ActivityLogger::log(
            action: 'category.created',
            description: "Thêm danh mục mới: {$category->name}",
            subject: $category,
            properties: [
                'new' => [
                    'name' => $category->name,
                    'parent_id' => $category->parent_id,
                    'is_active' => (bool) $category->is_active,
                ],
            ],
            actor: $request->user(),
        );

        return redirect()->route('admin.categories.index')->with('success', 'Đã tạo danh mục thành công.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parentCategories' => $this->parentOptions($category),
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validatedData($request, $category);
        $data['slug'] = $this->uniqueSlug($data['name'], $category);
        $data['is_active'] = $request->boolean('is_active');
        $oldImage = $category->image;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $oldSnapshot = [
            'name' => $category->name,
            'parent_id' => $category->parent_id,
            'is_active' => (bool) $category->is_active,
        ];

        $category->update($data);

        if (isset($data['image']) && $oldImage && $oldImage !== $data['image']) {
            Storage::disk('public')->delete($oldImage);
        }

        ActivityLogger::log(
            action: 'category.updated',
            description: "Cập nhật danh mục: {$category->name}",
            subject: $category,
            properties: [
                'old' => $oldSnapshot,
                'new' => [
                    'name' => $category->name,
                    'parent_id' => $category->parent_id,
                    'is_active' => (bool) $category->is_active,
                ],
            ],
            actor: $request->user(),
        );

        return redirect()->route('admin.categories.index')->with('success', 'Đã cập nhật danh mục thành công.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang chứa sản phẩm hoặc danh mục con.');
        }

        $image = $category->image;
        $snapshot = [
            'name' => $category->name,
            'parent_id' => $category->parent_id,
            'is_active' => (bool) $category->is_active,
        ];

        $category->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        ActivityLogger::log(
            action: 'category.deleted',
            description: "Xóa danh mục: {$snapshot['name']}",
            subject: $category,
            properties: ['old' => $snapshot],
        );

        return redirect()->route('admin.categories.index')->with('success', 'Đã xóa danh mục thành công.');
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'parent_id.exists' => 'Danh mục cha không hợp lệ.',
            'image.image' => 'Tệp tải lên phải là hình ảnh.',
            'image.max' => 'Ảnh danh mục không được vượt quá 2 MB.',
        ]);
    }

    private function parentOptions(?Category $excluded = null)
    {
        return Category::query()
            ->whereNull('parent_id')
            ->when($excluded, fn ($query) => $query->whereKeyNot($excluded->id))
            ->orderBy('name')
            ->get();
    }

    private function uniqueSlug(string $name, ?Category $category = null): string
    {
        $base = Str::slug($name) ?: 'danh-muc';
        $slug = $base;
        $counter = 2;

        while (Category::where('slug', $slug)->when($category, fn ($query) => $query->whereKeyNot($category->id))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
