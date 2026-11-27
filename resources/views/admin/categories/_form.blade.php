@php $editing = isset($category); @endphp

@if($errors->any())
    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700"><p class="font-bold mb-1">Vui lòng kiểm tra lại thông tin:</p><ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="grid lg:grid-cols-[minmax(0,2fr)_320px] gap-6">
    <div class="bg-white border border-gray-200 rounded-2xl p-6 space-y-5">
        <div><label for="name" class="block text-sm font-semibold mb-1.5">Tên danh mục <span class="text-red-500">*</span></label><input id="name" name="name" value="{{ old('name', $category->name ?? '') }}" required class="w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"><p class="text-xs text-gray-500 mt-1">Slug sẽ tự động tạo theo chuẩn không dấu khi lưu.</p></div>
        <div><label for="parent_id" class="block text-sm font-semibold mb-1.5">Danh mục cha</label><select id="parent_id" name="parent_id" class="w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"><option value="">— Đây là danh mục cấp cao nhất —</option>@foreach($parentCategories as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id ?? '') == $parent->id)>{{ $parent->name }}</option>@endforeach</select><p class="text-xs text-gray-500 mt-1">Hệ thống hỗ trợ cấu trúc cha – con một cấp.</p></div>
        <div><label for="image" class="block text-sm font-semibold mb-1.5">Ảnh danh mục</label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-orange-700 file:font-semibold"><p class="text-xs text-gray-500 mt-1">JPG, PNG hoặc WebP; tối đa 2 MB.</p></div>
        <label class="flex items-center gap-3"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500"><span class="text-sm font-semibold">Hiển thị danh mục trên cửa hàng</span></label>
    </div>
    <aside class="bg-white border border-gray-200 rounded-2xl p-5 h-fit"><p class="font-bold mb-3">Ảnh hiện tại</p><div class="aspect-square rounded-xl overflow-hidden border border-gray-200">@if($editing)<x-category-image :category="$category" class="w-full h-full object-cover"/>@else<div class="w-full h-full bg-gradient-to-br from-orange-100 to-amber-50 flex items-center justify-center text-6xl">🐾</div>@endif</div></aside>
</div>

<div class="mt-6 flex items-center gap-3"><button :disabled="submitting" class="rounded-xl bg-orange-500 px-5 py-2.5 font-bold text-white hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60"><span x-show="!submitting">{{ $editing ? 'Lưu thay đổi' : 'Tạo danh mục' }}</span><span x-cloak x-show="submitting">Đang lưu...</span></button><a href="{{ route('admin.categories.index') }}" class="rounded-xl border border-gray-300 px-5 py-2.5 hover:bg-gray-50">Hủy</a></div>
