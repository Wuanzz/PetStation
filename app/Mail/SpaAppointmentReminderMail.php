<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SpaAppointmentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $milestone;

    public function __construct(public Appointment $appointment, string $milestone = '24h')
    {
        $this->milestone = $milestone === '2h' ? '2h' : '24h';
        $this->appointment->loadMissing(['user', 'pet', 'spaService']);
    }

    public function envelope(): Envelope
    {
        $subject = $this->milestone === '2h'
            ? "[PetStation] Còn chưa đầy 2 giờ đến lịch Spa - {$this->appointment->booking_code}"
            : "[PetStation] Nhắc lịch Spa sắp tới - {$this->appointment->booking_code}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.spa-appointment-reminder',
            with: [
                'appointment' => $this->appointment,
                'milestone' => $this->milestone,
                'isUrgent2h' => $this->milestone === '2h',
                'customerName' => $this->appointment->user?->name ?? 'Quý khách',
                'petName' => $this->appointment->pet?->name ?? 'Thú cưng của bạn',
                'serviceName' => $this->appointment->spaService?->name ?? 'Dịch vụ Spa PetStation',
                'formattedTime' => substr((string) $this->appointment->time_slot, 0, 5),
                'formattedDate' => $this->appointment->appointment_date->format('d/m/Y'),
                'appointmentsUrl' => route('my-appointments.index'),
            ],
        );
    }
}
