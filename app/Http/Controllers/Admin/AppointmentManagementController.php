<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        if (! empty($data['staff_id']) && ! User::whereKey($data['staff_id'])->where('role', 'staff')->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['staff_id' => 'Chỉ có thể phân công nhân viên đang hoạt động.']);
        }
        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['staff_id' => 'Không thể phân công lại lịch đã kết thúc.']);
        }
        $appointment->update(['staff_id' => $data['staff_id'] ?? null]);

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
            if ($data['status'] === 'completed') {
                $payload['payment_status'] = 'paid';
            }
            $locked->update($payload);
        });

        return back()->with('success', 'Đã cập nhật trạng thái lịch hẹn.');
    }
}
