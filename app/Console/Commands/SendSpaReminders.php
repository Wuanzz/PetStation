<?php

namespace App\Console\Commands;

use App\Services\SpaReminderService;
use Illuminate\Console\Command;

class SendSpaReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'spa:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gửi thông báo nội bộ và email nhắc lịch Spa cho các lịch hẹn đã xác nhận theo 2 mốc (24 giờ và 2 giờ trước giờ hẹn)';

    public function handle(SpaReminderService $reminderService): int
    {
        $summary = $reminderService->sendUpcomingReminders();

        if ($summary['sent'] === 0) {
            $this->info('Đã gửi nhắc lịch Spa cho 0 lịch hẹn (không có lịch hẹn phù hợp ở mốc 24h hoặc 2h).');

            return self::SUCCESS;
        }

        $codes = implode(', ', $summary['booking_codes']);
        $this->info("Đã gửi nhắc lịch Spa cho {$summary['sent']} lịch hẹn ({$codes}) — Mốc 24h: {$summary['sent_24h']}, Mốc 2h: {$summary['sent_2h']} — Thông báo nội bộ: {$summary['notified']}, Email: {$summary['emailed']}.");

        if ($summary['mail_failed'] > 0) {
            $this->warn("Có {$summary['mail_failed']} email gửi không thành công; thông báo nội bộ và dấu nhắc lịch vẫn đã được ghi nhận.");
        }

        return self::SUCCESS;
    }
}
