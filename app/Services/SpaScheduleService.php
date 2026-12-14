<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;

class SpaScheduleService
{
    public function overlaps(Appointment $appointment, Carbon $start, int $duration): bool
    {
        $other = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->time_slot);

        return $start->lt($other->copy()->addMinutes($appointment->duration_minutes ?? $appointment->spaService->duration_minutes))
            && $start->copy()->addMinutes($duration)->gt($other);
    }

    public function availability(Carbon $start, int $duration, int $petId, bool $lock = false): array
    {
        $query = Appointment::with('spaService')->whereDate('appointment_date', $start->toDateString())
            ->whereIn('status', ['pending', 'confirmed', 'in_progress']);
        if ($lock) {
            $query->lockForUpdate();
        }
        $overlaps = $query->get()->filter(fn ($a) => $this->overlaps($a, $start, $duration));
        $staff = User::where('role', 'staff')->where('is_active', true)->pluck('id');
        $free = $staff->diff($overlaps->pluck('staff_id')->filter())->count();
        $end = $start->copy()->addMinutes($duration)->timestamp;
        $events = [];
        foreach ($overlaps->whereNull('staff_id') as $a) {
            $begin = Carbon::parse($a->appointment_date->format('Y-m-d').' '.$a->time_slot);
            $events[] = [max($start->timestamp, $begin->timestamp), 1];
            $events[] = [min($end, $begin->copy()->addMinutes($a->duration_minutes ?? $a->spaService->duration_minutes)->timestamp), -1];
        }
        sort($events);
        $peak = $count = 0;
        foreach ($events as [, $delta]) {
            $count += $delta;
            $peak = max($peak, $count);
        }
        $remaining = max(0, $free - $peak);
        $samePet = $overlaps->contains('pet_id', $petId);

        return ['full' => $start->lte(now()) || $samePet || $remaining === 0,
            'past' => $start->lte(now()), 'same_pet' => $samePet, 'remaining' => $remaining];
    }

    public function lockCoordinator(): void
    {
        User::orderBy('id')->lockForUpdate()->firstOrFail(['id']);
    }
}
