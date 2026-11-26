@php
    $petTypes = config('pets.types');
    $selectedSpecies = old('species', $pet->species ?: 'dog');
    $selectedSpecies = in_array($selectedSpecies, ['dog', 'cat'], true) ? $selectedSpecies : 'dog';
    $selectedType = old('virtual_pet_type', $pet->virtual_pet_type);
    if (! isset($petTypes[$selectedType]) || $petTypes[$selectedType]['species'] !== $selectedSpecies) {
        $selectedType = array_key_first(array_filter($petTypes, fn ($type) => $type['species'] === $selectedSpecies));
    }
@endphp

<div x-data="{
        species: @js($selectedSpecies),
        petType: @js($selectedType),
        previewOk: true,
        types: @js($petTypes),
        chooseSpecies(value) {
            this.species = value;
            if (!this.types[this.petType] || this.types[this.petType].species !== value) {
                this.petType = Object.keys(this.types).find(key => this.types[key].species === value);
            }
            this.previewOk = true;
        }
    }" class="space-y-6">
    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-semibold text-gray-700">Tên của bé <span class="text-red-500">*</span></label>
            <input id="name" name="name" value="{{ old('name', $pet->name) }}" required maxlength="100"
                   class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="species" class="block text-sm font-semibold text-gray-700">Loài <span class="text-red-500">*</span></label>
            <select id="species" name="species" x-model="species" x-on:change="chooseSpecies($event.target.value)"
                    class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                <option value="dog">Chó</option>
                <option value="cat">Mèo</option>
            </select>
            @error('species') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="breed" class="block text-sm font-semibold text-gray-700">Giống</label>
            <input id="breed" name="breed" value="{{ old('breed', $pet->breed) }}" maxlength="100" placeholder="Ví dụ: Chó Phú Quốc"
                   class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
            @error('breed') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="age_months" class="block text-sm font-semibold text-gray-700">Tuổi (tháng)</label>
                <input id="age_months" type="number" name="age_months" min="0" max="600" value="{{ old('age_months', $pet->age_months) }}"
                       class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                @error('age_months') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="weight_kg" class="block text-sm font-semibold text-gray-700">Cân nặng (kg) <span class="text-red-500">*</span></label>
                <input id="weight_kg" type="number" step="0.01" name="weight_kg" min="0.01" max="999.99" required value="{{ old('weight_kg', $pet->weight_kg) }}"
                       class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                @error('weight_kg') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div>
        <label for="health_note" class="block text-sm font-semibold text-gray-700">Lưu ý sức khỏe / dị ứng</label>
        <textarea id="health_note" name="health_note" rows="3" maxlength="2000" placeholder="Thông tin giúp PetStation chăm sóc bé an toàn hơn..."
                  class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">{{ old('health_note', $pet->health_note) }}</textarea>
        @error('health_note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <div class="flex items-end justify-between gap-4">
            <div class="flex-1">
                <label for="virtual_pet_type" class="block text-sm font-semibold text-gray-700">Nhân vật thú cưng ảo <span class="text-red-500">*</span></label>
                <select id="virtual_pet_type" name="virtual_pet_type" x-model="petType" x-on:change="previewOk = true"
                        class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    @foreach($petTypes as $key => $type)
                        <option value="{{ $key }}" x-show="species === '{{ $type['species'] }}'">
                            {{ $type['name'] }} — {{ $type['origin'] }}
                        </option>
                    @endforeach
                </select>
                @error('virtual_pet_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="h-28 w-36 shrink-0 overflow-hidden rounded-2xl border-2 border-dashed border-orange-300 bg-orange-50 p-2 text-center">
                <img x-show="previewOk" :src="`{{ asset('images/pets') }}/${petType}/idle.gif`" x-on:load="previewOk = true" x-on:error="previewOk = false"
                     alt="Xem trước thú cưng ảo" class="h-20 w-full object-contain">
                <div x-show="!previewOk" class="flex h-full flex-col items-center justify-center text-orange-700">
                    <span class="text-3xl" x-text="types[petType]?.emoji || '🐾'"></span>
                    <span class="mt-1 text-[10px] font-semibold" x-text="`[${petType} - idle]`"></span>
                </div>
            </div>
        </div>
        <p class="mt-2 text-xs text-gray-500">Ảnh xem trước sẽ tự xuất hiện khi GIF được bổ sung đúng thư mục.</p>
    </div>

    <div class="flex flex-wrap gap-3 border-t pt-5">
        <button class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-orange-600">
            {{ $submitLabel }}
        </button>
        <a href="{{ route('my-pets.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Hủy</a>
    </div>
</div>