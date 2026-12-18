<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignAppointmentStaffRequest;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-spa-appointments');

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:pending,confirmed,in_progress,completed,cancelled'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $filters['date'] = $filters['date'] ?? today()->format('Y-m-d');

        $appointments = Appointment::with(['user', 'pet', 'spaService', 'staff'])
            ->whereDate('appointment_date', $filters['date'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['staff_id'] ?? null, fn ($query, $staffId) => $query->where('staff_id', $staffId))
            ->orderBy('time_slot')->paginate(20)->withQueryString();
        $staff = User::spaStaff()->where('is_active', true)->orderBy('name')->get();

        return view('admin.appointments.index', compact('appointments', 'staff', 'filters'));
    }

    public function assign(AssignAppointmentStaffRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');

        $data = $request->validated();
        DB::transaction(function () use ($data, $appointment): void {
            $locked = Appointment::with('spaService')->lockForUpdate()->findOrFail($appointment->id);
            if (in_array($locked->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['staff_id' => 'Không thể phân công lại lịch đã kết thúc.']);
            }

            $staffId = $data['staff_id'] ?? null;
            if ($staffId === null) {
                if ($locked->status === 'in_progress') {
                    throw ValidationException::withMessages(['staff_id' => 'Không thể bỏ phân công nhân viên khi lịch đang trong quá trình chăm sóc.']);
                }
                $locked->update(['staff_id' => null]);
                return;
            }

            $staff = User::spaStaff()->whereKey($staffId)->where('is_active', true)->lockForUpdate()->first();
            if (! $staff) {
                throw ValidationException::withMessages(['staff_id' => 'Chỉ có thể phân công nhân viên Spa đang hoạt động.']);
            }

            $start = Carbon::parse($locked->appointment_date->format('Y-m-d').' '.$locked->time_slot);
            $end = $start->copy()->addMinutes($locked->spaService->duration_minutes);
            $conflicts = Appointment::with('spaService')
                ->where('staff_id', $staffId)
                ->whereDate('appointment_date', $locked->appointment_date)
                ->whereKeyNot($locked->id)
                ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
                ->lockForUpdate()
                ->get();

            $overlap = $conflicts->first(function (Appointment $other) use ($start, $end): bool {
                $otherStart = Carbon::parse($other->appointment_date->format('Y-m-d').' '.$other->time_slot);
                $otherEnd = $otherStart->copy()->addMinutes($other->spaService->duration_minutes);

                return $start->lt($otherEnd) && $end->gt($otherStart);
            });

            if ($overlap) {
                throw ValidationException::withMessages([
                    'staff_id' => "Nhân viên đã có lịch {$overlap->booking_code} từ {$overlap->time_slot}; thời lượng dịch vụ bị chồng lấn.",
                ]);
            }

            $locked->update(['staff_id' => $staffId]);
        }, 3);

        return back()->with('success', 'Đã cập nhật nhân viên phụ trách.');
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');

        $data = $request->validate(['status' => ['required', 'in:confirmed,in_progress,completed,cancelled']], [
            'status.required' => 'Vui lòng chọn trạng thái mới.',
        ]);
        DB::transaction(function () use ($appointment, $data) {
            $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
            $allowed = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['in_progress', 'cancelled'],
                'in_progress' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ];
            if (! in_array($data['status'], $allowed[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Không thể chuyển trạng thái theo bước đã chọn.']);
            }
            if ($data['status'] === 'in_progress' && ! $locked->staff_id) {
                throw ValidationException::withMessages(['status' => 'Vui lòng phân công nhân viên trước khi bắt đầu chăm sóc.']);
            }
            $payload = ['status' => $data['status']];
            if ($data['status'] === 'cancelled' && $locked->payment_status === 'deposited') {
                $note = 'Lịch hẹn đã bị nhân viên hủy. Tiền cọc đã đối soát đang chờ xử lý hoàn cọc; hệ thống không tự động hoàn tiền.';
                $payload['refund_status'] = 'pending';
                $payload['refund_note'] = $note;
                $locked->paymentEvents()->create([
                    'actor_id' => Auth::id(),
                    'event_type' => 'refund_requested_on_cancel',
                    'from_status' => 'deposited',
                    'to_status' => 'refund_pending',
                    'note' => $note,
                ]);
            }
            if ($data['status'] === 'completed') {
                $payload['payment_status'] = 'paid';
            }
            $locked->update($payload);
        });

        return back()->with('success', 'Đã cập nhật trạng thái lịch hẹn.');
    }

    public function reconcileDeposit(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');

        DB::transaction(function () use ($appointment): void {
            $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
            if ($locked->payment_method !== 'vietqr' || $locked->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['payment_status' => 'Lịch hẹn này không ở trạng thái chờ đối soát VietQR.']);
            }
            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['payment_status' => 'Không thể xác nhận cọc cho lịch đã hủy.']);
            }

            $locked->paymentEvents()->create([
                'actor_id' => Auth::id(),
                'event_type' => 'deposit_reconciled',
                'from_status' => 'unpaid',
                'to_status' => 'deposited',
                'note' => 'Nhân viên đã đối soát và xác nhận nhận tiền cọc VietQR.',
            ]);
            $locked->update(['payment_status' => 'deposited']);
        }, 3);

        return back()->with('success', 'Đã đối soát và xác nhận tiền cọc VietQR.');
    }
}
