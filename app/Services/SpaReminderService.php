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
    public const MILESTONE_24H = '24h';

    public const MILESTONE_2H = '2h';

    /**
     * Quét các lịch hẹn Spa đã xác nhận trong vòng 24 giờ tới (chưa qua giờ hẹn)
     * theo 2 mốc nhắc lịch:
     * - Mốc 2h (ưu tiên): còn <= 2 giờ và chưa gửi reminder_2h_sent_at.
     * - Mốc 24h: còn > 2 giờ đến <= 24 giờ và chưa gửi reminder_sent_at.
     *
     * @return array{
     *     sent: int,
     *     sent_24h: int,
     *     sent_2h: int,
     *     notified: int,
     *     emailed: int,
     *     mail_failed: int,
     *     booking_codes: list<string>,
     *     booking_codes_24h: list<string>,
     *     booking_codes_2h: list<string>
     * }
     */
    public function sendUpcomingReminders(?Carbon $referenceTime = null): array
    {
        $now = $referenceTime?->copy() ?? now();
        $twoHourEnd = $now->copy()->addHours(2);
        $windowEnd = $now->copy()->addHours(24);

        $candidates = Appointment::query()
            ->where('status', 'confirmed')
            ->where(function ($query): void {
                $query->whereNull('reminder_sent_at')
                    ->orWhereNull('reminder_2h_sent_at');
            })
            ->whereDate('appointment_date', '>=', $now->toDateString())
            ->whereDate('appointment_date', '<=', $windowEnd->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('time_slot')
            ->orderBy('id')
            ->get(['id', 'appointment_date', 'time_slot', 'reminder_sent_at', 'reminder_2h_sent_at']);

        $summary = [
            'sent' => 0,
            'sent_24h' => 0,
            'sent_2h' => 0,
            'notified' => 0,
            'emailed' => 0,
            'mail_failed' => 0,
            'booking_codes' => [],
            'booking_codes_24h' => [],
            'booking_codes_2h' => [],
        ];

        foreach ($candidates as $candidate) {
            if ($this->determineMilestone($candidate, $now, $twoHourEnd, $windowEnd) === null) {
                continue;
            }

            $dispatched = DB::transaction(function () use ($candidate, $now, $twoHourEnd, $windowEnd): ?array {
                $appointment = Appointment::query()
                    ->with(['user', 'pet', 'spaService'])
                    ->whereKey($candidate->id)
                    ->where('status', 'confirmed')
                    ->lockForUpdate()
                    ->first();

                if (! $appointment) {
                    return null;
                }

                $milestone = $this->determineMilestone($appointment, $now, $twoHourEnd, $windowEnd);
                if ($milestone === null) {
                    return null;
                }

                $payload = $this->buildNotificationPayload($appointment, $milestone);

                UserNotification::create([
                    'user_id' => $appointment->user_id,
                    'appointment_id' => $appointment->id,
                    'type' => $payload['type'],
                    'title' => $payload['title'],
                    'message' => $payload['message'],
                    'created_at' => $now,
                ]);

                $appointment->update([
                    $payload['column'] => $now,
                ]);

                return [
                    'appointment' => $appointment,
                    'milestone' => $milestone,
                ];
            }, 3);

            if ($dispatched === null) {
                continue;
            }

            /** @var Appointment $dispatchedAppointment */
            $dispatchedAppointment = $dispatched['appointment'];
            /** @var string $milestone */
            $milestone = $dispatched['milestone'];

            $summary['sent']++;
            $summary['notified']++;
            $summary['booking_codes'][] = $dispatchedAppointment->booking_code;

            if ($milestone === self::MILESTONE_2H) {
                $summary['sent_2h']++;
                $summary['booking_codes_2h'][] = $dispatchedAppointment->booking_code;
            } else {
                $summary['sent_24h']++;
                $summary['booking_codes_24h'][] = $dispatchedAppointment->booking_code;
            }

            $recipientEmail = $dispatchedAppointment->user?->email;
            if (filled($recipientEmail)) {
                try {
                    Mail::to($recipientEmail)->send(new SpaAppointmentReminderMail($dispatchedAppointment, $milestone));
                    $summary['emailed']++;
                } catch (\Throwable $exception) {
                    $summary['mail_failed']++;
                    Log::warning('Spa reminder email delivery failed', [
                        'appointment_id' => $dispatchedAppointment->id,
                        'booking_code' => $dispatchedAppointment->booking_code,
                        'milestone' => $milestone,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        return $summary;
    }

    /**
     * Xác định mốc nhắc lịch cần gửi cho lịch hẹn tại thời điểm hiện tại.
     */
    private function determineMilestone(Appointment $appointment, Carbon $now, Carbon $twoHourEnd, Carbon $windowEnd): ?string
    {
        try {
            $appointmentAt = $appointment->appointmentAt();
        } catch (\Throwable) {
            return null;
        }

        if (! $appointmentAt->gt($now) || ! $appointmentAt->lte($windowEnd)) {
            return null;
        }

        if ($appointmentAt->lte($twoHourEnd)) {
            return $appointment->reminder_2h_sent_at === null ? self::MILESTONE_2H : null;
        }

        return $appointment->reminder_sent_at === null ? self::MILESTONE_24H : null;
    }

    /**
     * Tạo nội dung thông báo nội bộ và tên cột timestamp tương ứng với mốc nhắc lịch.
     *
     * @return array{type: string, title: string, message: string, column: string}
     */
    private function buildNotificationPayload(Appointment $appointment, string $milestone): array
    {
        $petName = $appointment->pet?->name ?? 'bé thú cưng';
        $serviceName = $appointment->spaService?->name ?? 'dịch vụ Spa';
        $formattedTime = substr((string) $appointment->time_slot, 0, 5);
        $formattedDate = $appointment->appointment_date->format('d/m/Y');

        if ($milestone === self::MILESTONE_2H) {
            return [
                'type' => UserNotification::TYPE_SPA_REMINDER_2H,
                'title' => "Còn chưa đầy 2 giờ đến lịch Spa ({$appointment->booking_code})",
                'message' => "Còn chưa đầy 2 giờ nữa đến lịch hẹn {$serviceName} cho bé {$petName} lúc {$formattedTime} ngày {$formattedDate}. Quý khách vui lòng chuẩn bị đưa bé đến trước 10–15 phút để PetStation tiếp nhận chu đáo nhé.",
                'column' => 'reminder_2h_sent_at',
            ];
        }

        return [
            'type' => UserNotification::TYPE_SPA_REMINDER,
            'title' => "Nhắc lịch Spa sắp tới ({$appointment->booking_code})",
            'message' => "Bé {$petName} có lịch {$serviceName} lúc {$formattedTime} ngày {$formattedDate}. Quý khách vui lòng đưa bé đến trước 10–15 phút để PetStation tiếp nhận chu đáo nhé.",
            'column' => 'reminder_sent_at',
        ];
    }
}
