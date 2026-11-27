@extends('layouts.admin')

@section('title', 'Quản lý sản phẩm - PetStation')
@section('header_title', 'Sản phẩm & biến thể SKU')

@section('content')
<div class="flex items-center justify-between mb-5"><div><h2 class="text-xl font-black">Kho sản phẩm</h2><p class="text-sm text-gray-500 mt-1">Quản lý thông tin, hình ảnh, trạng thái và tổng tồn kho.</p></div><a href="{{ route('admin.products.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">+ Thêm sản phẩm</a></div>

<form method="GET" class="bg-white border border-gray-200 rounded-2xl p-4 mb-5 grid md:grid-cols-[1fr_220px_180px_auto] gap-3">
    <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm theo tên hoặc đường dẫn..." class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
    <select name="category" class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Tất cả danh mục</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select>
    <select name="status" class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Mọi trạng thái</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Đang bán</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Đang ẩn</option></select>
    <button class="bg-slate-800 text-white rounded-xl px-5 py-2 font-semibold text-sm">Lọc</button>
</form>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-50 text-gray-600 text-left"><tr><th class="px-5 py-3">Sản phẩm</th><th class="px-5 py-3">Danh mục</th><th class="px-5 py-3 text-center">Biến thể</th><th class="px-5 py-3 text-center">Tổng tồn</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Thao tác</th></tr></thead>
        <tbody class="divide-y divide-gray-100">@forelse($products as $product)<tr class="transition hover:bg-orange-50/40"><td class="px-5 py-3"><div class="flex items-center gap-3"><x-pet-image :path="$product->thumbnail" :alt="$product->name" type="product" class="h-12 w-14 shrink-0 rounded-xl"/><div><p class="font-semibold max-w-md line-clamp-2">{{ $product->name }}</p><p class="font-mono text-xs text-gray-400 mt-0.5">{{ $product->slug }}</p></div></div></td><td class="px-5 py-3">{{ $product->category->name }}</td><td class="px-5 py-3 text-center">{{ $product->variants_count }}</td><td class="px-5 py-3 text-center"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-black {{ ($product->total_stock ?? 0) <= 5 ? 'bg-red-100 text-red-700' : 'bg-teal-100 text-teal-700' }}">{{ $product->total_stock ?? 0 }}</span></td><td class="px-5 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-black {{ $product->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $product->is_active ? 'Đang bán' : 'Đang ẩn' }}</span></td><td class="px-5 py-3"><div class="flex justify-end gap-2"><a title="Mở trang khách hàng" href="{{ route('shop.show', $product->slug) }}" target="_blank" class="rounded-lg bg-stone-100 px-3 py-2 text-xs font-black text-stone-600 hover:bg-stone-200">Xem</a><a title="Chỉnh sửa sản phẩm" href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-black text-blue-700 hover:bg-blue-100">Sửa</a><form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm sẽ xóa toàn bộ biến thể. Bạn có chắc chắn?')">@csrf @method('DELETE')<button title="Xóa sản phẩm" class="rounded-lg bg-red-50 px-3 py-2 text-xs font-black text-red-600 hover:bg-red-100">Xóa</button></form></div></td></tr>@empty<tr><td colspan="6"><x-empty-state icon="🛍️" title="Chưa có sản phẩm phù hợp" description="Thêm sản phẩm mới hoặc đặt lại bộ lọc để tiếp tục quản lý." :href="route('admin.products.create')" action="Thêm sản phẩm" compact /></td></tr>@endforelse</tbody>
    </table></div>
    @if($products->hasPages())<div class="p-5 border-t">{{ $products->links() }}</div>@endif
</div>
@endsection
