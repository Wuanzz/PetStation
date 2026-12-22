<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignAppointmentStaffRequest;
use App\Models\Appointment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use App\Services\SpaReminderService;
use App\Support\ActivityLogger;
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
        $audit = null;

        DB::transaction(function () use ($data, $appointment, &$audit): void {
            $locked = Appointment::with(['spaService', 'staff'])->lockForUpdate()->findOrFail($appointment->id);
            if (in_array($locked->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['staff_id' => 'Không thể phân công lại lịch đã kết thúc.']);
            }

            $oldStaffId = $locked->staff_id;
            $oldStaffName = $locked->staff?->name;

            $staffId = $data['staff_id'] ?? null;
            if ($staffId === null) {
                if ($locked->status === 'in_progress') {
                    throw ValidationException::withMessages(['staff_id' => 'Không thể bỏ phân công nhân viên khi lịch đang trong quá trình chăm sóc.']);
                }
                $locked->update(['staff_id' => null]);
                $audit = [
                    'booking_code' => $locked->booking_code,
                    'old_staff_id' => $oldStaffId,
                    'old_staff_name' => $oldStaffName,
                    'new_staff_id' => null,
                    'new_staff_name' => null,
                ];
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
            $audit = [
                'booking_code' => $locked->booking_code,
                'old_staff_id' => $oldStaffId,
                'old_staff_name' => $oldStaffName,
                'new_staff_id' => $staff->id,
                'new_staff_name' => $staff->name,
            ];
        }, 3);

        if ($audit !== null && $audit['old_staff_id'] !== $audit['new_staff_id']) {
            $description = $audit['new_staff_id'] !== null
                ? "Phân công nhân viên {$audit['new_staff_name']} phụ trách lịch hẹn {$audit['booking_code']}"
                : "Bỏ phân công nhân viên cho lịch hẹn {$audit['booking_code']}";

            ActivityLogger::log(
                action: 'appointment.staff_assigned',
                description: $description,
                subject: $appointment,
                properties: [
                    'booking_code' => $audit['booking_code'],
                    'old' => [
                        'staff_id' => $audit['old_staff_id'],
                        'staff_name' => $audit['old_staff_name'],
                    ],
                    'new' => [
                        'staff_id' => $audit['new_staff_id'],
                        'staff_name' => $audit['new_staff_name'],
                    ],
                ],
                actor: $request->user(),
            );
        }

        return back()->with('success', 'Đã cập nhật nhân viên phụ trách.');
    }

    public function updateStatus(Request $request, Appointment $appointment, LoyaltyPointService $loyaltyPoints): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');

        $data = $request->validate(['status' => ['required', 'in:confirmed,in_progress,completed,cancelled']], [
            'status.required' => 'Vui lòng chọn trạng thái mới.',
        ]);
        $audit = null;
        $earnedPointTx = null;

        DB::transaction(function () use ($appointment, $data, $loyaltyPoints, &$audit, &$earnedPointTx) {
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
            $oldStatus = $locked->status;
            $oldPaymentStatus = $locked->payment_status;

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

            if ($oldStatus !== 'completed' && $locked->status === 'completed') {
                $earnedPointTx = $loyaltyPoints->awardForAppointment($locked);
            }

            $audit = [
                'booking_code' => $locked->booking_code,
                'old_status' => $oldStatus,
                'old_payment_status' => $oldPaymentStatus,
                'new_status' => $locked->status,
                'new_payment_status' => $locked->payment_status,
            ];
        });

        if ($audit !== null) {
            $statusLabels = [
                'pending' => 'Chờ xác nhận',
                'confirmed' => 'Đã xác nhận',
                'in_progress' => 'Đang chăm sóc',
                'completed' => 'Hoàn tất',
                'cancelled' => 'Đã hủy',
            ];
            $fromLabel = $statusLabels[$audit['old_status']] ?? $audit['old_status'];
            $toLabel = $statusLabels[$audit['new_status']] ?? $audit['new_status'];

            ActivityLogger::log(
                action: 'appointment.status_updated',
                description: "Cập nhật trạng thái lịch hẹn {$audit['booking_code']}: {$fromLabel} -> {$toLabel}",
                subject: $appointment,
                properties: [
                    'booking_code' => $audit['booking_code'],
                    'old' => [
                        'status' => $audit['old_status'],
                        'payment_status' => $audit['old_payment_status'],
                    ],
                    'new' => [
                        'status' => $audit['new_status'],
                        'payment_status' => $audit['new_payment_status'],
                    ],
                ],
                actor: $request->user(),
            );
        }

        if ($earnedPointTx !== null) {
            ActivityLogger::log(
                action: 'loyalty.points_earned',
                description: "Cộng {$earnedPointTx->points} điểm thành viên từ lịch hẹn Spa {$audit['booking_code']}",
                subject: $appointment,
                properties: [
                    'booking_code' => $audit['booking_code'],
                    'user_id' => $earnedPointTx->user_id,
                    'points' => $earnedPointTx->points,
                    'balance_after' => $earnedPointTx->balance_after,
                ],
                actor: $request->user(),
            );
        }

        return back()->with('success', 'Đã cập nhật trạng thái lịch hẹn.');
    }

    public function reconcileDeposit(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');
        $audit = null;

        DB::transaction(function () use ($appointment, &$audit): void {
            $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
            if ($locked->payment_method !== 'vietqr' || $locked->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['payment_status' => 'Lịch hẹn này không ở trạng thái chờ đối soát VietQR.']);
            }
            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['payment_status' => 'Không thể xác nhận cọc cho lịch đã hủy.']);
            }

            $oldPaymentStatus = $locked->payment_status;

            $locked->paymentEvents()->create([
                'actor_id' => Auth::id(),
                'event_type' => 'deposit_reconciled',
                'from_status' => 'unpaid',
                'to_status' => 'deposited',
                'note' => 'Nhân viên đã đối soát và xác nhận nhận tiền cọc VietQR.',
            ]);
            $locked->update(['payment_status' => 'deposited']);

            $audit = [
                'booking_code' => $locked->booking_code,
                'deposit_amount' => (int) $locked->deposit_amount,
                'old_payment_status' => $oldPaymentStatus,
                'new_payment_status' => $locked->payment_status,
            ];
        }, 3);

        if ($audit !== null) {
            ActivityLogger::log(
                action: 'payment.vietqr_deposit_reconciled',
                description: "Đối soát thủ công cọc VietQR lịch hẹn {$audit['booking_code']}",
                subject: $appointment,
                properties: [
                    'booking_code' => $audit['booking_code'],
                    'deposit_amount' => $audit['deposit_amount'],
                    'old' => ['payment_status' => $audit['old_payment_status']],
                    'new' => ['payment_status' => $audit['new_payment_status']],
                ],
                actor: $request->user(),
            );
        }

        return back()->with('success', 'Đã đối soát và xác nhận tiền cọc VietQR.');
    }

    public function sendReminders(Request $request, SpaReminderService $reminderService): RedirectResponse
    {
        Gate::authorize('manage-spa-appointments');

        $summary = $reminderService->sendUpcomingReminders();

        $description = $summary['sent'] > 0
            ? "Kích hoạt gửi nhắc lịch Spa thủ công cho {$summary['sent']} lịch hẹn (Mốc 24h: {$summary['sent_24h']}, Mốc 2h: {$summary['sent_2h']} — ".implode(', ', $summary['booking_codes']).')'
            : 'Kích hoạt kiểm tra nhắc lịch Spa thủ công: không có lịch hẹn cần nhắc ở mốc 24h hoặc 2h';

        ActivityLogger::log(
            action: 'appointment.reminders_sent',
            description: $description,
            properties: [
                'sent_count' => $summary['sent'],
                'sent_24h_count' => $summary['sent_24h'],
                'sent_2h_count' => $summary['sent_2h'],
                'notified_count' => $summary['notified'],
                'emailed_count' => $summary['emailed'],
                'mail_failed_count' => $summary['mail_failed'],
                'booking_codes' => $summary['booking_codes'],
                'booking_codes_24h' => $summary['booking_codes_24h'],
                'booking_codes_2h' => $summary['booking_codes_2h'],
            ],
            actor: $request->user(),
        );

        if ($summary['sent'] === 0) {
            return back()->with('success', 'Đã kiểm tra lịch hẹn: hiện không có lịch Spa đã xác nhận nào cần nhắc ở mốc 24h hoặc 2h.');
        }

        return back()->with('success', "Đã gửi nhắc lịch Spa cho {$summary['sent']} lịch hẹn (Mốc 24h: {$summary['sent_24h']}, Mốc 2h: {$summary['sent_2h']}).");
    }
}
