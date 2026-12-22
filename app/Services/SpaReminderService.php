<?php

namespace App\Services;

use App\Mail\SpaAppointmentReminderMail;
use App\Models\Appointment;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SpaReminderService
{
    /**
     * Quét các lịch hẹn Spa đã xác nhận trong vòng 24 giờ tới (chưa qua giờ hẹn)
     * và chưa được gửi nhắc lịch, sau đó tạo thông báo nội bộ, gửi email và đánh dấu reminder_sent_at.
     *
     * @return array{
     *     sent: int,
     *     notified: int,
     *     emailed: int,
     *     mail_failed: int,
     *     booking_codes: list<string>
     * }
     */
    public function sendUpcomingReminders(?Carbon $referenceTime = null): array
    {
        $now = $referenceTime?->copy() ?? now();
        $windowEnd = $now->copy()->addHours(24);

        $candidates = Appointment::query()
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->whereDate('appointment_date', '>=', $now->toDateString())
            ->whereDate('appointment_date', '<=', $windowEnd->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('time_slot')
            ->orderBy('id')
            ->get(['id', 'appointment_date', 'time_slot']);

        $summary = [
            'sent' => 0,
            'notified' => 0,
            'emailed' => 0,
            'mail_failed' => 0,
            'booking_codes' => [],
        ];

        foreach ($candidates as $candidate) {
            if (! $this->isWithinWindow($candidate, $now, $windowEnd)) {
                continue;
            }

            $dispatchedAppointment = DB::transaction(function () use ($candidate, $now, $windowEnd): ?Appointment {
                $appointment = Appointment::query()
                    ->with(['user', 'pet', 'spaService'])
                    ->whereKey($candidate->id)
                    ->where('status', 'confirmed')
                    ->whereNull('reminder_sent_at')
                    ->lockForUpdate()
                    ->first();

                if (! $appointment || ! $this->isWithinWindow($appointment, $now, $windowEnd)) {
                    return null;
                }

                $petName = $appointment->pet?->name ?? 'bé thú cưng';
                $serviceName = $appointment->spaService?->name ?? 'dịch vụ Spa';
                $formattedTime = substr((string) $appointment->time_slot, 0, 5);
                $formattedDate = $appointment->appointment_date->format('d/m/Y');

                UserNotification::create([
                    'user_id' => $appointment->user_id,
                    'appointment_id' => $appointment->id,
                    'type' => UserNotification::TYPE_SPA_REMINDER,
                    'title' => "Nhắc lịch Spa sắp tới ({$appointment->booking_code})",
                    'message' => "Bé {$petName} có lịch {$serviceName} lúc {$formattedTime} ngày {$formattedDate}. Quý khách vui lòng đưa bé đến trước 10–15 phút để PetStation tiếp nhận chu đáo nhé.",
                    'created_at' => $now,
                ]);

                $appointment->update([
                    'reminder_sent_at' => $now,
                ]);

                return $appointment;
            }, 3);

            if (! $dispatchedAppointment) {
                continue;
            }

            $summary['sent']++;
            $summary['notified']++;
            $summary['booking_codes'][] = $dispatchedAppointment->booking_code;

            $recipientEmail = $dispatchedAppointment->user?->email;
            if (filled($recipientEmail)) {
                try {
                    Mail::to($recipientEmail)->send(new SpaAppointmentReminderMail($dispatchedAppointment));
                    $summary['emailed']++;
                } catch (\Throwable $exception) {
                    $summary['mail_failed']++;
                    Log::warning('Spa reminder email delivery failed', [
                        'appointment_id' => $dispatchedAppointment->id,
                        'booking_code' => $dispatchedAppointment->booking_code,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        return $summary;
    }

    private function isWithinWindow(Appointment $appointment, Carbon $now, Carbon $windowEnd): bool
    {
        try {
            $appointmentAt = $appointment->appointmentAt();
        } catch (\Throwable) {
            return false;
        }

        return $appointmentAt->gt($now) && $appointmentAt->lte($windowEnd);
    }
}
