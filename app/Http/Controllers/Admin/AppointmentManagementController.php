<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Services\SpaScheduleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentManagementController extends Controller
{
    public function index(Request $request): View
    {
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
        $staff = User::where('role', 'staff')->where('is_active', true)->orderBy('name')->get();

        return view('admin.appointments.index', compact('appointments', 'staff', 'filters'));
    }

    public function assign(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['staff_id' => ['nullable', 'integer', 'exists:users,id']], [
            'staff_id.exists' => 'Nhân viên được chọn không tồn tại.',
        ]);
        DB::transaction(function () use ($data, $appointment): void {
            app(SpaScheduleService::class)->lockCoordinator();
            $locked = Appointment::with('spaService')->lockForUpdate()->findOrFail($appointment->id);
            if (in_array($locked->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['staff_id' => 'Không thể phân công lại lịch đã kết thúc.']);
            }

            $staffId = $data['staff_id'] ?? null;
            if ($staffId === null) {
                if ($locked->status === 'in_progress') {
                    throw ValidationException::withMessages(['staff_id' => 'Cần bàn giao nhân viên khi dịch vụ đang thực hiện.']);
                }
                $locked->update(['staff_id' => null]);

                return;
            }

            $staff = User::whereKey($staffId)->where('role', 'staff')->where('is_active', true)->lockForUpdate()->first();
            if (! $staff) {
                throw ValidationException::withMessages(['staff_id' => 'Chỉ có thể phân công nhân viên đang hoạt động.']);
            }

            $start = Carbon::parse($locked->appointment_date->format('Y-m-d').' '.$locked->time_slot);
            $conflicts = Appointment::with('spaService')
                ->where('staff_id', $staffId)
                ->whereDate('appointment_date', $locked->appointment_date)
                ->whereKeyNot($locked->id)
                ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
                ->lockForUpdate()
                ->get();

            $overlap = $conflicts->first(fn ($other) => app(SpaScheduleService::class)->overlaps($other, $start, $locked->duration_minutes ?? $locked->spaService->duration_minutes));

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
            if ($data['status'] === 'in_progress'
                && ! User::whereKey($locked->staff_id)->where('role', 'staff')->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['staff_id' => 'Nhân viên phụ trách không còn hoạt động.']);
            }
            $locked->update($payload);
        });

        return back()->with('success', 'Đã cập nhật trạng thái lịch hẹn.');
    }

    public function confirmPayment(Appointment $appointment): RedirectResponse
    {
        DB::transaction(function () use ($appointment) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'completed' || $locked->payment_status === 'paid') {
                throw ValidationException::withMessages(['payment_status' => 'Chỉ xác nhận thu đủ tiền cho lịch đã hoàn thành.']);
            }
            $locked->paymentEvents()->create(['actor_id' => Auth::id(), 'event_type' => 'balance_reconciled',
                'from_status' => $locked->payment_status, 'to_status' => 'paid', 'note' => 'Nhân viên xác nhận đã thu đủ tiền.']);
            $locked->update(['payment_status' => 'paid']);
        });

        return back()->with('success', 'Đã xác nhận thu đủ tiền dịch vụ.');
    }

    public function reconcileDeposit(Appointment $appointment): RedirectResponse
    {
        DB::transaction(function () use ($appointment): void {
            $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
            if ($locked->payment_method !== 'vietqr' || $locked->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['payment_status' => 'Lịch hẹn này không ở trạng thái chờ đối soát VietQR.']);
            }
            if (in_array($locked->status, ['cancelled', 'completed'], true)) {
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
