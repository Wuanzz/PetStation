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

    public function __construct(public Appointment $appointment)
    {
        $this->appointment->loadMissing(['user', 'pet', 'spaService']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[PetStation] Nhắc lịch Spa sắp tới - {$this->appointment->booking_code}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.spa-appointment-reminder',
            with: [
                'appointment' => $this->appointment,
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
