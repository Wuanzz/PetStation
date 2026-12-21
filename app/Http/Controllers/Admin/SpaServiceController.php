<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpaService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpaServiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $services = SpaService::query()
            ->withCount(['prices', 'appointments'])
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query
                ->where(fn ($nested) => $nested->whereLike('name', "%{$keyword}%")
                    ->orWhereLike('slug', "%{$keyword}%")))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        return view('admin.spa-services.index', compact('services', 'filters'));
    }

    public function create(): View
    {
        return view('admin.spa-services.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $image = $request->hasFile('image') ? $request->file('image')->store('spa-services', 'public') : null;
        $createdService = null;

        try {
            DB::transaction(function () use ($data, $request, $image, &$createdService) {
                $service = SpaService::create($this->payload($data, $request, null, $image));
                foreach ($data['prices'] as $price) {
                    $service->prices()->create($price);
                }
                $createdService = $service;
            });
        } catch (\Throwable $exception) {
            if ($image) Storage::disk('public')->delete($image);
            throw $exception;
        }

        if ($createdService instanceof SpaService) {
            ActivityLogger::log(
                action: 'spa_service.created',
                description: "Thêm gói Spa mới: {$createdService->name}",
                subject: $createdService,
                properties: [
                    'new' => [
                        'name' => $createdService->name,
                        'duration_minutes' => $createdService->duration_minutes,
                        'is_active' => (bool) $createdService->is_active,
                        'prices_count' => count($data['prices']),
                    ],
                ],
                actor: $request->user(),
            );
        }

        return redirect()->route('admin.spa-services.index')->with('success', 'Đã tạo gói Spa và bảng giá.');
    }

    public function edit(SpaService $spaService): View
    {
        $spaService->load(['prices' => fn ($query) => $query->orderBy('min_weight_kg')]);
        return view('admin.spa-services.edit', compact('spaService'));
    }

    public function update(Request $request, SpaService $spaService): RedirectResponse
    {
        $data = $this->validatedData($request);
        $newImage = $request->hasFile('image') ? $request->file('image')->store('spa-services', 'public') : null;
        $oldImage = $spaService->image;
        $oldSnapshot = [
            'name' => $spaService->name,
            'duration_minutes' => $spaService->duration_minutes,
            'is_active' => (bool) $spaService->is_active,
            'prices_count' => $spaService->prices()->count(),
        ];

        try {
            DB::transaction(function () use ($data, $request, $spaService, $newImage) {
                $spaService->update($this->payload($data, $request, $spaService, $newImage));
                $spaService->prices()->delete();
                foreach ($data['prices'] as $price) {
                    $spaService->prices()->create($price);
                }
            });
        } catch (\Throwable $exception) {
            if ($newImage) Storage::disk('public')->delete($newImage);
            throw $exception;
        }
        if ($newImage && $oldImage && $oldImage !== $newImage) Storage::disk('public')->delete($oldImage);

        $spaService->refresh();

        ActivityLogger::log(
            action: 'spa_service.updated',
            description: "Cập nhật gói Spa: {$spaService->name}",
            subject: $spaService,
            properties: [
                'old' => $oldSnapshot,
                'new' => [
                    'name' => $spaService->name,
                    'duration_minutes' => $spaService->duration_minutes,
                    'is_active' => (bool) $spaService->is_active,
                    'prices_count' => count($data['prices']),
                ],
            ],
            actor: $request->user(),
        );

        return redirect()->route('admin.spa-services.index')->with('success', 'Đã cập nhật gói Spa và đồng bộ bảng giá.');
    }

    public function destroy(SpaService $spaService): RedirectResponse
    {
        if ($spaService->appointments()->exists()) {
            $oldActive = (bool) $spaService->is_active;

            DB::transaction(fn () => $spaService->update(['is_active' => false]));

            ActivityLogger::log(
                action: 'spa_service.archived',
                description: "Ngừng hoạt động gói Spa (đã có lịch hẹn): {$spaService->name}",
                subject: $spaService,
                properties: [
                    'old' => ['is_active' => $oldActive],
                    'new' => ['is_active' => false],
                ],
            );

            return back()->with(
                'warning',
                'Gói Spa đã phát sinh lịch hẹn nên không thể xóa. PetStation đã chuyển gói sang “Ngừng hoạt động” để bảo toàn lịch sử.'
            );
        }
        $image = $spaService->image;
        $snapshot = [
            'name' => $spaService->name,
            'duration_minutes' => $spaService->duration_minutes,
            'is_active' => (bool) $spaService->is_active,
        ];

        DB::transaction(fn () => $spaService->delete());
        if ($image) Storage::disk('public')->delete($image);

        ActivityLogger::log(
            action: 'spa_service.deleted',
            description: "Xóa gói Spa: {$snapshot['name']}",
            subject: $spaService,
            properties: ['old' => $snapshot],
        );

        return back()->with('success', 'Đã xóa gói Spa.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'related_care_tag' => ['nullable', 'in:nutrition,hair_care,flea_control,toy_accessory'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'prices' => ['required', 'array', 'min:1'],
            'prices.*.min_weight_kg' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'prices.*.max_weight_kg' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'prices.*.price' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Vui lòng nhập tên gói Spa.',
            'duration_minutes.required' => 'Vui lòng nhập thời lượng dịch vụ.',
            'image.image' => 'Tệp ảnh dịch vụ không hợp lệ.',
            'prices.required' => 'Phải có ít nhất một khoảng giá.',
            'prices.min' => 'Phải có ít nhất một khoảng giá.',
            'prices.*.min_weight_kg.required' => 'Vui lòng nhập cân nặng tối thiểu cho mọi khoảng.',
            'prices.*.max_weight_kg.required' => 'Vui lòng nhập cân nặng tối đa cho mọi khoảng.',
            'prices.*.price.required' => 'Vui lòng nhập giá cho mọi khoảng.',
        ]);
        $indexedRanges = collect($data['prices'])
            ->map(fn ($range, $key) => ['key' => $key, 'range' => $range])
            ->sortBy(fn ($item) => (float) $item['range']['min_weight_kg'])
            ->values();

        foreach ($indexedRanges as $index => $item) {
            $range = $item['range'];
            $key = $item['key'];
            if ((float) $range['min_weight_kg'] > (float) $range['max_weight_kg']) {
                throw ValidationException::withMessages(["prices.{$key}.max_weight_kg" => 'Cân nặng tối đa phải lớn hơn hoặc bằng mức tối thiểu.']);
            }
            if ($index > 0 && (float) $range['min_weight_kg'] <= (float) $indexedRanges[$index - 1]['range']['max_weight_kg']) {
                throw ValidationException::withMessages(["prices.{$key}.min_weight_kg" => 'Các khoảng cân nặng không được chồng lấn.']);
            }
        }
        $data['prices'] = $indexedRanges->pluck('range')->all();

        return $data;
    }

    private function payload(array $data, Request $request, ?SpaService $service, ?string $image): array
    {
        $payload = [
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $service),
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'related_care_tag' => $data['related_care_tag'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
        if ($image) $payload['image'] = $image;
        return $payload;
    }

    private function uniqueSlug(string $name, ?SpaService $service): string
    {
        $base = Str::slug($name) ?: 'goi-spa';
        $slug = $base;
        $counter = 2;
        while (SpaService::where('slug', $slug)->when($service, fn ($query) => $query->whereKeyNot($service->id))->exists()) {
            $slug = $base.'-'.$counter++;
        }
        return $slug;
    }
}
