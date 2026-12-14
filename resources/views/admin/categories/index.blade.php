@extends('layouts.admin')

@section('title', 'Quản lý danh mục - PetStation')
@section('header_title', 'Danh mục sản phẩm')

@section('content')
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div><h2 class="text-xl font-black">Danh mục cha – con</h2><p class="mt-1 text-sm text-gray-500">Đường dẫn tối ưu tìm kiếm được tạo tự động từ tên tiếng Việt.</p></div>
    <a href="{{ route('admin.categories.create') }}" class="w-fit shrink-0 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">+ Thêm danh mục</a>
</div>

<form method="GET" action="{{ route('admin.categories.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_190px_190px_auto_auto]">
    <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm tên hoặc đường dẫn danh mục..." class="rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
    <select name="level" class="rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Mọi cấp danh mục</option><option value="parent" @selected(($filters['level'] ?? '')==='parent')>Danh mục cha</option><option value="child" @selected(($filters['level'] ?? '')==='child')>Danh mục con</option></select>
    <select name="status" class="rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Mọi trạng thái</option><option value="active" @selected(($filters['status'] ?? '')==='active')>Đang hiển thị</option><option value="inactive" @selected(($filters['status'] ?? '')==='inactive')>Đang ẩn</option></select>
    <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-black text-white hover:bg-slate-800">Áp dụng</button>
    @if(array_filter($filters))<a href="{{ route('admin.categories.index') }}" class="rounded-xl border border-stone-300 px-4 py-2.5 text-center text-sm font-bold text-slate-600 hover:bg-stone-50">Xóa lọc</a>@endif
</form>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr><th class="px-5 py-3">Danh mục</th><th class="px-5 py-3">Cấp</th><th class="px-5 py-3">Đường dẫn</th><th class="px-5 py-3 text-center">Danh mục con</th><th class="px-5 py-3 text-center">Sản phẩm</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Thao tác</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($categories as $category)
                    <tr class="transition hover:bg-orange-50/40">
                        <td class="px-5 py-3"><div class="flex items-center gap-3"><x-pet-image :path="$category->image" :alt="$category->name" type="category" class="h-12 w-12 shrink-0 rounded-xl"/><div><p class="font-semibold">{{ $category->name }}</p>@if($category->parent)<p class="text-xs text-gray-500">Thuộc {{ $category->parent->name }}</p>@endif</div></div></td>
                        <td class="px-5 py-3"><span class="rounded-full px-2 py-1 text-xs {{ $category->parent_id ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">{{ $category->parent_id ? 'Danh mục con' : 'Danh mục cha' }}</span></td>
                        <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ $category->slug }}</td>
                        <td class="px-5 py-3 text-center">{{ $category->children_count }}</td>
                        <td class="px-5 py-3 text-center">{{ $category->products_count }}</td>
                        <td class="px-5 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-black {{ $category->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $category->is_active ? 'Đang hiển thị' : 'Đang ẩn' }}</span></td>
                        <td class="px-5 py-3"><div class="flex items-center justify-end gap-2"><a title="Chỉnh sửa danh mục" href="{{ route('admin.categories.edit', $category) }}" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-black text-blue-700 hover:bg-blue-100">Sửa</a><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa danh mục này?')">@csrf @method('DELETE')<button title="Xóa danh mục" class="rounded-lg bg-red-50 px-3 py-2 text-xs font-black text-red-600 hover:bg-red-100">Xóa</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state icon="🏷️" title="Chưa có danh mục phù hợp" description="Tạo danh mục đầu tiên hoặc đặt lại bộ lọc để xem dữ liệu." :href="route('admin.categories.create')" action="Thêm danh mục" compact /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())<div class="p-5 border-t">{{ $categories->links() }}</div>@endif
</div>
@endsection
