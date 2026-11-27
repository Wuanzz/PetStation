@extends('layouts.admin')

@section('title', 'Quản lý danh mục - PetStation')
@section('header_title', 'Danh mục sản phẩm')

@section('content')
<div class="flex items-center justify-between mb-5">
    <div><h2 class="text-xl font-black">Danh mục cha – con</h2><p class="text-sm text-gray-500 mt-1">Slug SEO được tạo tự động từ tên tiếng Việt.</p></div>
    <a href="{{ route('admin.categories.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">+ Thêm danh mục</a>
</div>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr><th class="px-5 py-3">Danh mục</th><th class="px-5 py-3">Cấp</th><th class="px-5 py-3">Slug</th><th class="px-5 py-3 text-center">Danh mục con</th><th class="px-5 py-3 text-center">Sản phẩm</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Thao tác</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($categories as $category)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3"><div class="flex items-center gap-3"><x-category-image :category="$category" class="w-11 h-11 rounded-lg object-cover shrink-0"/><div><p class="font-semibold">{{ $category->name }}</p>@if($category->parent)<p class="text-xs text-gray-500">Thuộc {{ $category->parent->name }}</p>@endif</div></div></td>
                        <td class="px-5 py-3"><span class="rounded-full px-2 py-1 text-xs {{ $category->parent_id ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">{{ $category->parent_id ? 'Danh mục con' : 'Danh mục cha' }}</span></td>
                        <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ $category->slug }}</td>
                        <td class="px-5 py-3 text-center">{{ $category->children_count }}</td>
                        <td class="px-5 py-3 text-center">{{ $category->products_count }}</td>
                        <td class="px-5 py-3"><span class="text-xs font-semibold {{ $category->is_active ? 'text-emerald-600' : 'text-gray-400' }}">{{ $category->is_active ? 'Đang hiển thị' : 'Đang ẩn' }}</span></td>
                        <td class="px-5 py-3"><div class="flex items-center justify-end gap-2"><a href="{{ route('admin.categories.edit', $category) }}" class="text-blue-600 hover:underline">Sửa</a><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa danh mục này?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Xóa</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-gray-500">Chưa có danh mục nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())<div class="p-5 border-t">{{ $categories->links() }}</div>@endif
</div>
@endsection
