<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\VietQrService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpaBookingController extends Controller
{
    public const TIME_SLOTS = ['08:30', '10:00', '11:30', '13:30', '15:00', '16:30', '18:00'];

    private const HOLDING_STATUSES = ['pending', 'confirmed', 'in_progress'];

    public function index(): View
    {
        $services = SpaService::with(['prices' => fn ($query) => $query->orderBy('min_weight_kg')])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $pets = Auth::check()
            ? Pet::where('user_id', Auth::id())->orderByDesc('is_active_pet')->orderBy('name')->get()
            : collect();
        $crossSellProducts = Product::with(['variants' => fn ($query) => $query->where('is_active', true)->where('stock_quantity', '>', 0)->orderByRaw('COALESCE(sale_price, price)')])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereNotNull('care_tag')
            ->whereHas('variants', fn ($query) => $query->where('is_active', true)->where('stock_quantity', '>', 0))
            ->get()
            ->groupBy('care_tag')
            ->map(fn ($products) => $products->take(4));
        $heroService = $services->firstWhere('slug', 'combo-spa-toan-dien-7-buoc') ?? $services->first();

        return view('client.spa.index', compact('services', 'pets', 'crossSellProducts', 'heroService'));
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pet_id' => ['required', 'integer'],
            'spa_service_id' => ['required', 'integer', 'exists:spa_services,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], $this->validationMessages());

        $pet = Pet::where('user_id', Auth::id())->find($data['pet_id']);
        if (! $pet) {
            throw ValidationException::withMessages(['pet_id' => 'Thú cưng không thuộc tài khoản của bạn.']);
        }

        $service = SpaService::where('is_active', true)->find($data['spa_service_id']);
        if (! $service) {
            throw ValidationException::withMessages(['spa_service_id' => 'Gói Spa không còn hoạt động.']);
        }

        $price = $this->priceFor($service->id, (float) $pet->weight_kg);
        $date = Carbon::createFromFormat('Y-m-d', $data['appointment_date'])->startOfDay();

        return response()->json([
            'price' => (float) $price->price,
            'formatted_price' => number_format((float) $price->price, 0, ',', '.').'₫',
            'deposit_amount' => round((float) $price->price * 0.3),
            'slots' => $this->slotAvailability($date, $pet->id, (int) $service->duration_minutes),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pet_id' => ['required', 'integer'],
            'spa_service_id' => ['required', 'integer', 'exists:spa_services,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_slot' => ['required', 'in:'.implode(',', self::TIME_SLOTS)],
            'payment_method' => ['required', 'in:counter,vietqr'],
        ], $this->validationMessages());

        $appointment = DB::transaction(function () use ($data) {
            // Dòng điều phối chung luôn tồn tại (ít nhất là người đang đăng nhập), kể cả khi chưa có staff.
            // Nhờ đó mọi yêu cầu giữ chỗ được tuần tự hóa trước khi đếm lại sức chứa.
            User::orderBy('id')->lockForUpdate()->first(['id']);
            $activeStaff = User::spaStaff()->where('is_active', true)->lockForUpdate()->get(['id']);
            $maxCapacity = max(1, $activeStaff->count());

            $pet = Pet::where('user_id', Auth::id())->lockForUpdate()->find($data['pet_id']);
            if (! $pet) {
                throw ValidationException::withMessages(['pet_id' => 'Thú cưng không thuộc tài khoản của bạn.']);
            }

            $service = SpaService::where('is_active', true)->lockForUpdate()->find($data['spa_service_id']);
            if (! $service) {
                throw ValidationException::withMessages(['spa_service_id' => 'Gói Spa không còn hoạt động.']);
            }

            $appointmentAt = Carbon::createFromFormat('Y-m-d H:i', $data['appointment_date'].' '.$data['time_slot']);
            if ($appointmentAt->lte(now())) {
                throw ValidationException::withMessages(['time_slot' => 'Khung giờ này đã qua. Vui lòng chọn giờ khác.']);
            }

            $holdingAppointments = Appointment::with('spaService:id,duration_minutes')
                ->whereDate('appointment_date', $data['appointment_date'])
                ->whereIn('status', self::HOLDING_STATUSES)
                ->lockForUpdate()
                ->get();

            $candidateEnd = $appointmentAt->copy()->addMinutes((int) $service->duration_minutes);
            $occupancy = $this->evaluateSlotOccupancy($holdingAppointments, $appointmentAt, $candidateEnd, $pet->id);

            if ($occupancy['same_pet']) {
                throw ValidationException::withMessages(['time_slot' => 'Bé đã có lịch hẹn trong khung giờ này.']);
            }

            if ($occupancy['peak_concurrent'] >= $maxCapacity) {
                throw ValidationException::withMessages(['time_slot' => 'Khung giờ vừa được đặt kín. Vui lòng chọn giờ khác.']);
            }

            $price = $this->priceFor($service->id, (float) $pet->weight_kg, true);
            $isDeposit = $data['payment_method'] === 'vietqr';

            return Appointment::create([
                'booking_code' => $this->newBookingCode($data['appointment_date']),
                'user_id' => Auth::id(),
                'pet_id' => $pet->id,
                'spa_service_id' => $service->id,
                'staff_id' => null,
                'appointment_date' => $data['appointment_date'],
                'time_slot' => $data['time_slot'],
                'total_price' => $price->price,
                'deposit_amount' => $isDeposit ? round((float) $price->price * 0.3) : 0,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'status' => 'pending',
            ]);
        }, 3);

        return redirect()->route('spa.confirmation', $appointment->booking_code)
            ->with('success', 'Đặt lịch Spa thành công. Mã lịch hẹn của bạn là '.$appointment->booking_code.'.');
    }

    public function confirmation(string $bookingCode, VietQrService $vietQr): View
    {
        $appointment = Appointment::with(['pet', 'spaService'])
            ->where('user_id', Auth::id())
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $qrUrl = $appointment->payment_method === 'vietqr'
            ? $vietQr->imageUrl((float) $appointment->deposit_amount, $appointment->booking_code)
            : null;

        $products = $appointment->spaService?->related_care_tag
            ? Product::with(['variants' => fn ($query) => $query->where('is_active', true)->where('stock_quantity', '>', 0)])
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->where('care_tag', $appointment->spaService->related_care_tag)
                ->whereHas('variants', fn ($query) => $query->where('is_active', true)->where('stock_quantity', '>', 0))
                ->take(4)
                ->get()
            : collect();

        return view('client.spa.confirmation', compact('appointment', 'products', 'qrUrl'));
    }

    public function appointments(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,confirmed,in_progress,completed,cancelled']])['status'] ?? null;
        $appointments = Appointment::with(['pet', 'spaService', 'staff'])
            ->where('user_id', Auth::id())
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('appointment_date')->orderByDesc('time_slot')
            ->paginate(10)->withQueryString();

        $notifications = UserNotification::query()
            ->where('user_id', Auth::id())
            ->latest('created_at')
            ->latest('id')
            ->take(10)
            ->get();

        $unreadNotificationCount = UserNotification::query()
            ->where('user_id', Auth::id())
            ->unread()
            ->count();

        return view('client.spa.appointments', compact('appointments', 'status', 'notifications', 'unreadNotificationCount'));
    }

    public function cancel(string $bookingCode): RedirectResponse
    {
        DB::transaction(function () use ($bookingCode) {
            $appointment = Appointment::where('user_id', Auth::id())
                ->where('booking_code', $bookingCode)->lockForUpdate()->firstOrFail();
            if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages(['appointment' => 'Chỉ có thể hủy lịch đang chờ hoặc đã xác nhận.']);
            }
            if (Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->time_slot)->lte(now())) {
                throw ValidationException::withMessages(['appointment' => 'Lịch đã đến giờ và không thể tự hủy. Vui lòng liên hệ PetStation.']);
            }
            $payload = ['status' => 'cancelled'];
            if ($appointment->payment_status === 'deposited') {
                $note = 'Lịch hẹn đã hủy. Tiền cọc đã đối soát đang chờ nhân viên xử lý hoàn cọc; hệ thống không tự động hoàn tiền.';
                $payload['refund_status'] = 'pending';
                $payload['refund_note'] = $note;
                $appointment->paymentEvents()->create([
                    'actor_id' => Auth::id(),
                    'event_type' => 'refund_requested_on_cancel',
                    'from_status' => 'deposited',
                    'to_status' => 'refund_pending',
                    'note' => $note,
                ]);
            }
            $appointment->update($payload);
        });

        return back()->with('success', 'Đã hủy lịch hẹn và giải phóng khung giờ.');
    }

    public function confirmVietQr(string $bookingCode): RedirectResponse
    {
        DB::transaction(function () use ($bookingCode): void {
            $appointment = Appointment::query()
                ->where('user_id', Auth::id())
                ->where('booking_code', $bookingCode)
                ->where('payment_method', 'vietqr')
                ->lockForUpdate()
                ->firstOrFail();

            if ($appointment->status === 'cancelled') {
                throw ValidationException::withMessages(['appointment' => 'Lịch hẹn đã bị hủy nên không thể báo chuyển khoản.']);
            }

            if ($appointment->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['appointment' => 'Khoản thanh toán của lịch hẹn này đã được đối soát hoặc hoàn tất.']);
            }

            if (! $appointment->payment_claimed_at) {
                $appointment->update(['payment_claimed_at' => now()]);
                $appointment->paymentEvents()->create([
                    'actor_id' => Auth::id(),
                    'event_type' => 'customer_claimed_transfer',
                    'from_status' => $appointment->payment_status,
                    'to_status' => $appointment->payment_status,
                    'note' => 'Khách hàng báo đã chuyển khoản VietQR; chờ nhân viên đối soát.',
                ]);
            }
        });

        return back()->with('success', 'Đã ghi nhận thông báo chuyển khoản. Trạng thái đặt cọc chỉ được cập nhật sau khi nhân viên đối soát.');
    }

    public function paymentStatus(Appointment $appointment): JsonResponse
    {
        abort_unless($appointment->user_id === Auth::id(), 403);

        return response()
            ->json([
                'booking_code' => $appointment->booking_code,
                'payment_method' => $appointment->payment_method,
                'payment_status' => $appointment->payment_status,
                'status' => $appointment->status,
                'is_paid' => in_array($appointment->payment_status, ['deposited', 'paid'], true),
                'payment_claimed_at' => $appointment->payment_claimed_at?->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function slotAvailability(Carbon $date, int $petId, int $durationMinutes): array
    {
        $maxCapacity = max(1, User::spaStaff()->where('is_active', true)->count());
        $appointments = Appointment::with('spaService:id,duration_minutes')
            ->whereDate('appointment_date', $date->format('Y-m-d'))
            ->whereIn('status', self::HOLDING_STATUSES)
            ->get(['id', 'spa_service_id', 'appointment_date', 'time_slot', 'pet_id']);

        return collect(self::TIME_SLOTS)->map(function (string $slot) use ($date, $petId, $durationMinutes, $appointments, $maxCapacity) {
            $candidateStart = Carbon::createFromFormat('Y-m-d H:i', $date->format('Y-m-d').' '.$slot);
            $candidateEnd = $candidateStart->copy()->addMinutes($durationMinutes);
            $past = $date->isToday() && $candidateStart->lte(now());

            $occupancy = $this->evaluateSlotOccupancy($appointments, $candidateStart, $candidateEnd, $petId);
            $remaining = max(0, $maxCapacity - $occupancy['peak_concurrent']);
            $full = $past || $occupancy['same_pet'] || $remaining <= 0;

            return ['time' => $slot, 'full' => $full, 'past' => $past, 'same_pet' => $occupancy['same_pet'], 'remaining' => $remaining];
        })->all();
    }

    /**
     * Tính mức độ chiếm dụng sức chứa trên toàn bộ khoảng thời gian [candidateStart, candidateEnd)
     * để ngăn đặt chồng lấn khi dịch vụ có thời lượng dài hơn khoảng cách giữa hai khung giờ.
     */
    private function evaluateSlotOccupancy($appointments, Carbon $candidateStart, Carbon $candidateEnd, int $petId): array
    {
        $intervals = $appointments->map(function (Appointment $appointment): array {
            $start = Carbon::createFromFormat(
                'Y-m-d H:i',
                $appointment->appointment_date->format('Y-m-d').' '.substr($appointment->time_slot, 0, 5)
            );
            $duration = max(1, (int) ($appointment->spaService?->duration_minutes ?? 60));

            return [
                'pet_id' => $appointment->pet_id,
                'start' => $start,
                'end' => $start->copy()->addMinutes($duration),
            ];
        })->filter(fn (array $interval) => $candidateStart->lt($interval['end']) && $candidateEnd->gt($interval['start']));

        $samePet = $intervals->contains(fn (array $interval) => (int) $interval['pet_id'] === $petId);

        $samplePoints = collect([$candidateStart]);
        foreach ($intervals as $interval) {
            if ($interval['start']->gt($candidateStart) && $interval['start']->lt($candidateEnd)) {
                $samplePoints->push($interval['start']);
            }
        }

        $peakConcurrent = 0;
        foreach ($samplePoints as $point) {
            $activeAtPoint = $intervals->filter(
                fn (array $interval) => $interval['start']->lte($point) && $interval['end']->gt($point)
            )->count();
            if ($activeAtPoint > $peakConcurrent) {
                $peakConcurrent = $activeAtPoint;
            }
        }

        return [
            'same_pet' => $samePet,
            'peak_concurrent' => $peakConcurrent,
        ];
    }

    private function priceFor(int $serviceId, float $weight, bool $lock = false): SpaServicePrice
    {
        $query = SpaServicePrice::where('spa_service_id', $serviceId)
            ->where('min_weight_kg', '<=', $weight)->where('max_weight_kg', '>=', $weight)
            ->orderBy('min_weight_kg');
        if ($lock) {
            $query->lockForUpdate();
        }
        $price = $query->first();
        if (! $price) {
            throw ValidationException::withMessages(['spa_service_id' => "Gói Spa chưa có mức giá phù hợp với cân nặng {$weight} kg của bé."]);
        }

        return $price;
    }

    private function newBookingCode(string $date): string
    {
        do {
            $code = 'SPA-'.str_replace('-', '', $date).'-'.random_int(1000, 9999);
        } while (Appointment::where('booking_code', $code)->exists());

        return $code;
    }

    private function validationMessages(): array
    {
        return [
            'pet_id.required' => 'Vui lòng chọn thú cưng.',
            'spa_service_id.required' => 'Vui lòng chọn gói Spa.',
            'appointment_date.required' => 'Vui lòng chọn ngày hẹn.',
            'appointment_date.after_or_equal' => 'Ngày hẹn không được ở trong quá khứ.',
            'time_slot.required' => 'Vui lòng chọn khung giờ còn trống.',
            'time_slot.in' => 'Khung giờ không hợp lệ.',
            'payment_method.required' => 'Vui lòng chọn hình thức thanh toán.',
        ];
    }
}
