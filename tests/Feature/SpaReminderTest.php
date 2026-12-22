<?php

namespace Tests\Feature;

use App\Mail\SpaAppointmentReminderMail;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\SpaService;
use App\Models\SpaServicePrice;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\SpaReminderService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SpaReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_confirmed_appointment_within_24h_sends_mail_creates_notification_and_sets_reminder_sent_at(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Ho_Chi_Minh'));
        Mail::fake();

        $customer = User::factory()->create([
            'name' => 'Minh Anh',
            'email' => 'minhanh@example.com',
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $pet = $this->createPet($customer, 'Milo');
        $service = $this->createSpaService('Combo Spa Thư Giãn 7 Bước');

        $appointment = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-20261223-0830',
            'appointment_date' => '2026-12-23',
            'time_slot' => '08:30',
            'status' => 'confirmed',
        ]);

        $this->artisan('spa:send-reminders')
            ->expectsOutputToContain('Đã gửi nhắc lịch Spa cho 1 lịch hẹn (SPA-20261223-0830)')
            ->assertSuccessful();

        Mail::assertSent(SpaAppointmentReminderMail::class, function (SpaAppointmentReminderMail $mail) use ($customer, $appointment): bool {
            return $mail->hasTo($customer->email)
                && $mail->appointment->is($appointment);
        });

        $rendered = (new SpaAppointmentReminderMail($appointment->fresh(['user', 'pet', 'spaService'])))->render();
        $this->assertStringContainsString('Milo', $rendered);
        $this->assertStringContainsString('Combo Spa Thư Giãn 7 Bước', $rendered);
        $this->assertStringContainsString('08:30 · 23/12/2026', $rendered);
        $this->assertStringContainsString('SPA-20261223-0830', $rendered);
        $this->assertStringContainsString('10–15 phút', $rendered);

        $appointment->refresh();
        $this->assertNotNull($appointment->reminder_sent_at);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $customer->id,
            'appointment_id' => $appointment->id,
            'type' => UserNotification::TYPE_SPA_REMINDER,
            'read_at' => null,
        ]);
    }

    public function test_running_command_a_second_time_does_not_send_duplicate_reminders(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Ho_Chi_Minh'));
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet = $this->createPet($customer, 'Bông');
        $service = $this->createSpaService('Tắm Gội Chuyên Sâu');

        $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-20261222-1500',
            'appointment_date' => '2026-12-22',
            'time_slot' => '15:00',
            'status' => 'confirmed',
        ]);

        $this->artisan('spa:send-reminders')->assertSuccessful();
        $this->artisan('spa:send-reminders')
            ->expectsOutputToContain('Đã gửi nhắc lịch Spa cho 0 lịch hẹn')
            ->assertSuccessful();

        Mail::assertSentTimes(SpaAppointmentReminderMail::class, 1);
        $this->assertSame(1, UserNotification::count());
    }

    public function test_non_confirmed_past_or_beyond_24h_appointments_are_not_reminded(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Ho_Chi_Minh'));
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet = $this->createPet($customer, 'Coco');
        $service = $this->createSpaService('Cắt Tỉa Tạo Kiểu');

        $pending = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-PENDING',
            'appointment_date' => '2026-12-22',
            'time_slot' => '13:30',
            'status' => 'pending',
        ]);
        $cancelled = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-CANCELLED',
            'appointment_date' => '2026-12-22',
            'time_slot' => '15:00',
            'status' => 'cancelled',
        ]);
        $completed = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-COMPLETED',
            'appointment_date' => '2026-12-22',
            'time_slot' => '16:30',
            'status' => 'completed',
        ]);
        $inProgress = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-INPROGRESS',
            'appointment_date' => '2026-12-22',
            'time_slot' => '18:00',
            'status' => 'in_progress',
        ]);
        $pastConfirmed = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-PAST',
            'appointment_date' => '2026-12-22',
            'time_slot' => '08:30',
            'status' => 'confirmed',
        ]);
        $beyond24h = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-BEYOND24H',
            'appointment_date' => '2026-12-23',
            'time_slot' => '10:30',
            'status' => 'confirmed',
        ]);

        $this->artisan('spa:send-reminders')
            ->expectsOutputToContain('Đã gửi nhắc lịch Spa cho 0 lịch hẹn')
            ->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertSame(0, UserNotification::count());

        foreach ([$pending, $cancelled, $completed, $inProgress, $pastConfirmed, $beyond24h] as $appt) {
            $this->assertNull($appt->fresh()->reminder_sent_at);
        }
    }

    public function test_mail_failure_does_not_abort_notification_or_reminder_sent_at(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Ho_Chi_Minh'));

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet = $this->createPet($customer, 'Lu');
        $service = $this->createSpaService('Tắm Thư Giãn');

        $appointment = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-MAILFAIL',
            'appointment_date' => '2026-12-22',
            'time_slot' => '15:00',
            'status' => 'confirmed',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($customer->email)
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $summary = app(SpaReminderService::class)->sendUpcomingReminders();

        $this->assertSame(1, $summary['sent']);
        $this->assertSame(1, $summary['notified']);
        $this->assertSame(0, $summary['emailed']);
        $this->assertSame(1, $summary['mail_failed']);
        $this->assertNotNull($appointment->fresh()->reminder_sent_at);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $customer->id,
            'appointment_id' => $appointment->id,
            'type' => UserNotification::TYPE_SPA_REMINDER,
        ]);
    }

    public function test_customer_can_view_and_mark_notifications_as_read_and_cannot_mark_others(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $pet = $this->createPet($owner, 'Mochi');
        $service = $this->createSpaService('Vệ Sinh Tai & Móng');

        $appointment = $this->createAppointment($owner, $pet, $service, [
            'booking_code' => 'SPA-NOTIFY-01',
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '08:30',
            'status' => 'confirmed',
            'reminder_sent_at' => now(),
        ]);

        $first = UserNotification::create([
            'user_id' => $owner->id,
            'appointment_id' => $appointment->id,
            'type' => UserNotification::TYPE_SPA_REMINDER,
            'title' => 'Nhắc lịch Spa sắp tới (SPA-NOTIFY-01)',
            'message' => 'Bé Mochi có lịch hẹn vào ngày mai.',
        ]);

        $second = UserNotification::create([
            'user_id' => $owner->id,
            'appointment_id' => $appointment->id,
            'type' => UserNotification::TYPE_SPA_REMINDER,
            'title' => 'Nhắc lịch Spa bổ sung',
            'message' => 'Vui lòng đến trước 10-15 phút.',
        ]);

        $this->actingAs($owner)
            ->get(route('my-appointments.index'))
            ->assertOk()
            ->assertSee('Thông báo nhắc lịch Spa')
            ->assertSee('2 chưa đọc')
            ->assertSee('Nhắc lịch Spa sắp tới (SPA-NOTIFY-01)')
            ->assertSee('Đánh dấu đã đọc');

        $this->actingAs($otherCustomer)
            ->patch(route('my-notifications.read', $first))
            ->assertForbidden();
        $this->assertNull($first->fresh()->read_at);

        $this->actingAs($owner)
            ->patch(route('my-notifications.read', $first))
            ->assertRedirect();
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);

        $this->actingAs($owner)
            ->patch(route('my-notifications.read-all'))
            ->assertRedirect();
        $this->assertNotNull($second->fresh()->read_at);

        $this->actingAs($owner)
            ->get(route('my-appointments.index'))
            ->assertOk()
            ->assertSee('0 chưa đọc')
            ->assertDontSee('2 chưa đọc')
            ->assertDontSee('Đánh dấu tất cả đã đọc')
            ->assertDontSee('Đánh dấu đã đọc')
            ->assertSee('Đã đọc');
    }

    public function test_admin_and_spa_staff_can_trigger_reminders_manually_with_activity_log(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 10, 0, 0, 'Asia/Ho_Chi_Minh'));
        Mail::fake();

        $admin = User::factory()->create(['name' => 'Admin Spa', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $spaStaff = User::factory()->spaStaff()->create(['name' => 'Spa Staff', 'is_active' => true]);
        $warehouseStaff = User::factory()->warehouseStaff()->create(['is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $pet = $this->createPet($customer, 'Kiki');
        $service = $this->createSpaService('Tắm & Sấy Lông');
        $appointment = $this->createAppointment($customer, $pet, $service, [
            'booking_code' => 'SPA-ADMIN-TRIGGER',
            'appointment_date' => '2026-12-22',
            'time_slot' => '16:30',
            'status' => 'confirmed',
        ]);

        $this->actingAs($warehouseStaff)
            ->post(route('admin.appointments.send-reminders'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.appointments.send-reminders'))
            ->assertForbidden();

        $this->actingAs($spaStaff)
            ->get(route('admin.appointments.index'))
            ->assertOk()
            ->assertSee('Gửi nhắc lịch Spa (24h tới)');

        $this->actingAs($admin)
            ->post(route('admin.appointments.send-reminders'))
            ->assertRedirect();

        $this->assertNotNull($appointment->fresh()->reminder_sent_at);
        Mail::assertSent(SpaAppointmentReminderMail::class, 1);

        $log = ActivityLog::where('action', 'appointment.reminders_sent')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(1, $log->properties['sent_count'] ?? null);
        $this->assertContains('SPA-ADMIN-TRIGGER', $log->properties['booking_codes'] ?? []);
    }

    public function test_spa_send_reminders_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(fn ($item): bool => str_contains((string) $item->command, 'spa:send-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }

    private function createPet(User $owner, string $name = 'Bông'): Pet
    {
        return Pet::create([
            'user_id' => $owner->id,
            'name' => $name,
            'species' => 'dog',
            'breed' => 'Poodle',
            'age_months' => 18,
            'weight_kg' => 5.5,
            'virtual_pet_type' => 'poodle',
            'is_active_pet' => true,
        ]);
    }

    private function createSpaService(string $name = 'Tắm gội cơ bản'): SpaService
    {
        $service = SpaService::create([
            'name' => $name,
            'slug' => 'spa-'.uniqid(),
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        SpaServicePrice::create([
            'spa_service_id' => $service->id,
            'min_weight_kg' => 0,
            'max_weight_kg' => 25,
            'price' => 250000,
        ]);

        return $service;
    }

    private function createAppointment(User $customer, Pet $pet, SpaService $service, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'booking_code' => 'SPA-'.uniqid(),
            'user_id' => $customer->id,
            'pet_id' => $pet->id,
            'spa_service_id' => $service->id,
            'staff_id' => null,
            'appointment_date' => today()->addDay()->format('Y-m-d'),
            'time_slot' => '10:00',
            'total_price' => 250000,
            'deposit_amount' => 0,
            'payment_method' => 'counter',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ], $overrides));
    }
}
