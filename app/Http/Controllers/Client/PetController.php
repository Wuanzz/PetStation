<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetController extends Controller
{
    public function index(Request $request): View
    {
        $pets = $request->user()->pets()->latest()->get();

        return view('client.pets.index', compact('pets'));
    }

    public function create(): View
    {
        return view('client.pets.create', ['pet' => new Pet()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePet($request);

        DB::transaction(function () use ($request, $validated): void {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            $hasActivePet = $request->user()->pets()->where('is_active_pet', true)->lockForUpdate()->exists();
            $request->user()->pets()->create($validated + ['is_active_pet' => ! $hasActivePet]);
        });

        return redirect()->route('my-pets.index')->with('success', 'Đã thêm hồ sơ thú cưng thành công.');
    }

    public function edit(Request $request, Pet $pet): View
    {
        $pet = $this->ownedPet($request, $pet);

        return view('client.pets.edit', compact('pet'));
    }

    public function update(Request $request, Pet $pet): RedirectResponse
    {
        $pet = $this->ownedPet($request, $pet);
        $pet->update($this->validatePet($request));

        return redirect()->route('my-pets.index')->with('success', 'Đã cập nhật hồ sơ của bé.');
    }

    public function destroy(Request $request, Pet $pet): RedirectResponse
    {
        $pet = $this->ownedPet($request, $pet);

        $outcome = DB::transaction(function () use ($request, $pet): string {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            $lockedPet = $request->user()->pets()->whereKey($pet->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedPet->appointments()->whereIn('status', ['pending', 'confirmed', 'in_progress'])->lockForUpdate()->exists()) {
                return 'blocked_active_appointments';
            }

            $wasActive = (bool) $lockedPet->is_active_pet;
            $hasHistory = $lockedPet->appointments()->lockForUpdate()->exists();

            if ($hasHistory) {
                $lockedPet->update(['is_active_pet' => false]);
                $lockedPet->delete();
            } else {
                $lockedPet->forceDelete();
            }

            if ($wasActive) {
                $request->user()->pets()->oldest()->lockForUpdate()->first()?->update(['is_active_pet' => true]);
            }

            return $hasHistory ? 'archived_with_history' : 'deleted';
        });

        if ($outcome === 'blocked_active_appointments') {
            return redirect()->route('my-pets.index')->with(
                'warning',
                'Bé đang có lịch hẹn Spa chưa hoàn tất nên chưa thể xóa hồ sơ. Vui lòng hủy hoặc hoàn tất lịch hẹn trước.'
            );
        }

        return redirect()->route('my-pets.index')->with(
            'success',
            $outcome === 'archived_with_history'
                ? 'Đã xóa hồ sơ thú cưng. Lịch sử lịch hẹn Spa của bé vẫn được bảo toàn.'
                : 'Đã xóa hồ sơ thú cưng.'
        );
    }

    public function activate(Request $request, Pet $pet): RedirectResponse
    {
        $pet = $this->ownedPet($request, $pet);

        DB::transaction(function () use ($request, $pet): void {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            $lockedPet = $request->user()->pets()->whereKey($pet->getKey())->lockForUpdate()->firstOrFail();
            $request->user()->pets()->whereKeyNot($lockedPet->getKey())->lockForUpdate()->update(['is_active_pet' => false]);
            $lockedPet->update(['is_active_pet' => true]);
        });

        return redirect()->route('my-pets.index')->with('success', "{$pet->name} đã trở thành bé đại diện trên màn hình.");
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+().\s-]{8,20}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.string' => 'Số điện thoại phải là chuỗi ký tự hợp lệ.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'address.string' => 'Địa chỉ phải là chuỗi ký tự hợp lệ.',
            'address.max' => 'Địa chỉ không được vượt quá 1.000 ký tự.',
        ]);

        $request->user()->update($validated);

        return redirect()->route('my-pets.index')->with('success', 'Đã cập nhật thông tin liên hệ.');
    }

    private function ownedPet(Request $request, Pet $pet): Pet
    {
        return $request->user()->pets()->whereKey($pet->getKey())->firstOrFail();
    }

    private function validatePet(Request $request): array
    {
        $types = config('pets.types', []);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(['dog', 'cat'])],
            'breed' => ['nullable', 'string', 'max:100'],
            'age_months' => ['nullable', 'integer', 'min:0', 'max:600'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'health_note' => ['nullable', 'string', 'max:2000'],
            'virtual_pet_type' => ['required', Rule::in(array_keys($types))],
        ], [
            'name.required' => 'Vui lòng nhập tên của bé.',
            'name.string' => 'Tên của bé phải là chuỗi ký tự hợp lệ.',
            'name.max' => 'Tên của bé không được vượt quá 100 ký tự.',
            'species.required' => 'Vui lòng chọn loài.',
            'species.in' => 'Loài thú cưng không hợp lệ.',
            'breed.string' => 'Tên giống phải là chuỗi ký tự hợp lệ.',
            'breed.max' => 'Tên giống không được vượt quá 100 ký tự.',
            'age_months.required' => 'Vui lòng nhập tuổi của bé.',
            'age_months.integer' => 'Tuổi phải được tính bằng số tháng nguyên.',
            'age_months.min' => 'Tuổi của bé không được là số âm.',
            'age_months.max' => 'Tuổi của bé không hợp lệ.',
            'weight_kg.required' => 'Vui lòng nhập cân nặng của bé.',
            'weight_kg.numeric' => 'Cân nặng phải là một số.',
            'weight_kg.min' => 'Cân nặng phải tối thiểu 0,01 kg.',
            'weight_kg.max' => 'Cân nặng không được vượt quá 999,99 kg.',
            'health_note.string' => 'Lưu ý sức khỏe phải là chuỗi ký tự hợp lệ.',
            'health_note.max' => 'Lưu ý sức khỏe không được vượt quá 2.000 ký tự.',
            'virtual_pet_type.required' => 'Vui lòng chọn nhân vật thú cưng ảo.',
            'virtual_pet_type.in' => 'Nhân vật thú cưng ảo không hợp lệ.',
        ]);

        if (($types[$validated['virtual_pet_type']]['species'] ?? null) !== $validated['species']) {
            throw ValidationException::withMessages([
                'virtual_pet_type' => 'Nhân vật thú cưng ảo phải phù hợp với loài đã chọn.',
            ]);
        }

        return $validated;
    }
}
