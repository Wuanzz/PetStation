@extends('layouts.client')
@section('title', 'Đặt lịch Spa thú cưng - PetStation')
@section('meta_description', 'Đặt lịch Spa PetStation theo cân nặng, kiểm tra khung giờ trống theo thời gian thực và nhận gợi ý chăm sóc phù hợp cho bé.')
@section('canonical_url', route('spa.index'))
@section('content')
<section class="bg-gradient-to-br from-teal-700 via-teal-600 to-emerald-500 text-white py-14">
    <div class="max-w-7xl mx-auto px-4"><span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">SPA & GROOMING 5 SAO</span><h1 class="mt-4 text-4xl md:text-5xl font-black max-w-3xl">Chăm bé sạch thơm, đúng giờ, đúng giá theo cân nặng</h1><p class="mt-4 max-w-2xl text-teal-50">Chọn hồ sơ của bé để hệ thống tính đúng mức giá và khóa khung giờ theo năng lực phục vụ thực tế.</p></div>
</section>

<div class="max-w-7xl mx-auto px-4 py-10 space-y-12">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-700"><p class="font-bold">Vui lòng kiểm tra lại:</p><ul class="list-disc pl-5 mt-1 text-sm">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section id="spa-services"><div class="mb-6"><p class="text-teal-600 font-bold text-sm">BẢNG DỊCH VỤ</p><h2 class="text-3xl font-black">Gói chăm sóc cho bé</h2></div><div class="grid md:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse($services as $service)<article class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden"><x-spa-service-image :service="$service" class="w-full h-52 object-cover"/><div class="p-5"><div class="flex justify-between gap-3"><h3 class="font-black text-lg">{{ $service->name }}</h3><span class="shrink-0 text-xs rounded-full bg-teal-50 text-teal-700 px-2.5 py-1 h-fit">{{ $service->duration_minutes }} phút</span></div><p class="text-sm text-gray-600 mt-2">{{ $service->description }}</p><div class="mt-4 border-t pt-3 space-y-2">@foreach($service->prices as $price)<div class="flex justify-between text-sm"><span>{{ number_format((float)$price->min_weight_kg, 2, ',', '.') }}–{{ number_format((float)$price->max_weight_kg, 2, ',', '.') }} kg</span><strong class="text-orange-600">{{ number_format((float)$price->price, 0, ',', '.') }}₫</strong></div>@endforeach</div></div></article>
        @empty<div class="col-span-full rounded-2xl bg-white border p-10 text-center text-gray-500">Hiện chưa có gói Spa đang hoạt động.</div>@endforelse
    </div></section>

    @auth
    <section id="booking" class="grid xl:grid-cols-[minmax(0,1.3fr)_minmax(320px,.7fr)] gap-7 items-start" x-data="spaBooking({{ Js::from(old('pet_id')) }}, {{ Js::from(old('spa_service_id')) }}, {{ Js::from(old('appointment_date', today()->format('Y-m-d'))) }}, {{ Js::from(old('time_slot')) }})">
        <form method="POST" action="{{ route('spa.store') }}" class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">@csrf
            <div><p class="text-teal-600 text-xs font-bold">ĐẶT LỊCH TRỰC TUYẾN</p><h2 class="text-2xl font-black">Chọn lịch phù hợp cho bé</h2></div>
            @if($pets->isEmpty())<div class="rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">Bạn chưa có hồ sơ thú cưng. <a href="{{ route('my-pets.create') }}" class="font-bold underline">Tạo hồ sơ cho bé</a> để hệ thống tính giá theo cân nặng.</div>@endif
            <div class="grid md:grid-cols-2 gap-5">
                <div><label class="block text-sm font-bold mb-1.5">1. Chọn thú cưng</label><select name="pet_id" x-model="petId" @change="refresh()" required class="w-full rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500"><option value="">Chọn bé</option>@foreach($pets as $pet)<option value="{{ $pet->id }}">{{ $pet->name }} — {{ number_format((float)$pet->weight_kg, 2, ',', '.') }} kg</option>@endforeach</select></div>
                <div><label class="block text-sm font-bold mb-1.5">2. Chọn gói Spa</label><select name="spa_service_id" x-model="serviceId" @change="refresh()" required class="w-full rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500"><option value="">Chọn dịch vụ</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></div>
                <div><label class="block text-sm font-bold mb-1.5">3. Chọn ngày</label><input type="date" name="appointment_date" x-model="date" @change="refresh()" min="{{ today()->format('Y-m-d') }}" required class="w-full rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500"></div>
                <div class="rounded-xl bg-orange-50 p-4"><p class="text-xs font-bold text-orange-700">GIÁ THEO CÂN NẶNG</p><p class="text-2xl font-black text-orange-600 mt-1" x-text="price || 'Chọn bé và dịch vụ'"></p><p x-show="deposit" class="text-xs text-gray-600 mt-1">Đặt cọc 30%: <strong x-text="deposit"></strong></p></div>
            </div>
            <div><div class="flex items-center justify-between mb-3"><label class="text-sm font-bold">4. Chọn khung giờ</label><span x-show="loading" class="text-xs text-teal-600">Đang kiểm tra...</span></div><div class="grid grid-cols-2 sm:grid-cols-4 gap-3"><template x-for="slot in slots" :key="slot.time"><button type="button" @click="if(!slot.full) selectedSlot = slot.time" :disabled="slot.full" :class="selectedSlot === slot.time ? 'border-teal-600 bg-teal-600 text-white' : (slot.full ? 'border-gray-200 bg-gray-100 text-gray-400 cursor-not-allowed' : 'border-teal-200 bg-teal-50 text-teal-800 hover:border-teal-500')" class="rounded-xl border p-3 text-sm font-bold"><span x-text="slot.time"></span><small class="block font-normal mt-0.5" x-text="slot.full ? (slot.past ? 'Đã qua' : (slot.same_pet ? 'Bé đã có lịch' : 'Đã kín')) : 'Còn ' + slot.remaining + ' chỗ'"></small></button></template><p x-show="!loading && !slots.length" class="col-span-full text-sm text-gray-500 rounded-xl border border-dashed p-4 text-center">Chọn đủ bé, dịch vụ và ngày để xem giờ trống.</p></div><input type="hidden" name="time_slot" :value="selectedSlot"></div>
            <fieldset><legend class="text-sm font-bold mb-3">5. Hình thức thanh toán</legend><div class="grid sm:grid-cols-2 gap-3"><label class="rounded-xl border p-4 cursor-pointer has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50"><input type="radio" name="payment_method" value="counter" @checked(old('payment_method', 'counter') === 'counter') class="text-teal-600 focus:ring-teal-500"><span class="ml-2 font-bold">Thanh toán tại quầy</span><p class="text-xs text-gray-500 ml-6 mt-1">Giữ lịch, thanh toán khi sử dụng dịch vụ.</p></label><label class="rounded-xl border p-4 cursor-pointer has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50"><input type="radio" name="payment_method" value="vietqr" @checked(old('payment_method') === 'vietqr') class="text-teal-600 focus:ring-teal-500"><span class="ml-2 font-bold">Đặt cọc 30% VietQR</span><p class="text-xs text-gray-500 ml-6 mt-1">QR động kèm đúng mã lịch hẹn.</p></label></div></fieldset>
            <button :disabled="!selectedSlot || loading" class="w-full rounded-xl bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 text-white py-3 font-black">Xác nhận đặt lịch</button>
        </form>
        <aside class="space-y-5"><div class="rounded-2xl bg-slate-900 text-white p-6"><h3 class="font-black text-lg">Cam kết PetStation</h3><ul class="mt-4 text-sm text-slate-300 space-y-3"><li>✓ Giá được tính đúng theo cân nặng hồ sơ</li><li>✓ Khung giờ cập nhật theo sức chứa thực tế</li><li>✓ Mỗi bé không bị xếp trùng cùng một giờ</li><li>✓ Có thể hủy lịch đang chờ hoặc đã xác nhận</li></ul></div>
            @foreach($services as $service)<div x-show="serviceId == '{{ $service->id }}'" x-cloak class="bg-white border rounded-2xl p-5"><h3 class="font-black">Gợi ý chăm sóc sau Spa</h3><p class="text-xs text-gray-500 mt-1">Sản phẩm phù hợp với gói {{ $service->name }}</p><div class="mt-4 space-y-3">@forelse(($crossSellProducts[$service->related_care_tag] ?? collect()) as $product)@php($variant=$product->variants->first())<div class="flex gap-3 items-center"><x-product-image :product="$product" class="w-14 h-14 rounded-lg object-cover shrink-0"/><div class="min-w-0 flex-1"><a href="{{ route('shop.show',$product->slug) }}" class="font-bold text-sm line-clamp-2 hover:text-orange-600">{{ $product->name }}</a><p class="text-xs text-orange-600 font-bold">{{ number_format((float)($variant->sale_price ?? $variant->price),0,',','.') }}₫</p></div><form method="POST" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="product_variant_id" value="{{ $variant->id }}"><input type="hidden" name="quantity" value="1"><button title="Thêm vào giỏ" class="w-9 h-9 rounded-full bg-orange-50 text-orange-600 hover:bg-orange-100">＋</button></form></div>@empty<p class="text-sm text-gray-500">Chưa có sản phẩm phù hợp.</p>@endforelse</div></div>@endforeach
        </aside>
    </section>
    @else
    <section id="booking" class="rounded-2xl border border-orange-200 bg-orange-50 p-8 text-center"><h2 class="text-2xl font-black">Đăng nhập để đặt lịch cho bé</h2><p class="text-gray-600 mt-2">Hệ thống cần hồ sơ thú cưng để tính giá chính xác theo cân nặng.</p><div class="mt-5 flex justify-center gap-3"><a href="{{ route('login') }}" class="rounded-xl bg-orange-500 text-white px-5 py-2.5 font-bold">Đăng nhập</a><a href="{{ route('register') }}" class="rounded-xl border border-orange-300 bg-white px-5 py-2.5 font-bold text-orange-700">Tạo tài khoản</a></div></section>
    @endauth
</div>

@auth
<script>
document.addEventListener('alpine:init', () => Alpine.data('spaBooking', (pet, service, day, oldSlot) => ({
    petId: pet || '', serviceId: service || '', date: day || '', selectedSlot: oldSlot || '', slots: [], price: '', deposit: '', loading: false,
    init() { if (this.petId && this.serviceId && this.date) this.refresh() },
    async refresh() {
        this.selectedSlot = ''; this.slots = []; this.price = ''; this.deposit = '';
        if (!this.petId || !this.serviceId || !this.date) return;
        this.loading = true;
        try {
            const query = new URLSearchParams({ pet_id: this.petId, spa_service_id: this.serviceId, appointment_date: this.date });
            const response = await fetch(`{{ route('spa.availability') }}?${query}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'Không thể kiểm tra lịch.');
            this.slots = data.slots; this.price = data.formatted_price; this.deposit = new Intl.NumberFormat('vi-VN').format(data.deposit_amount) + '₫';
            if (oldSlot && this.slots.some(slot => slot.time === oldSlot && !slot.full)) this.selectedSlot = oldSlot;
        } catch (error) { window.alert(error.message); } finally { this.loading = false; }
    }
})))
</script>
@endauth
@endsection
