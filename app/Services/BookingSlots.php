<?php

namespace App\Services;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\ClinicClosure;
use App\Models\DoctorAvailability;
use App\Models\Organization;
use Carbon\CarbonImmutable;

class BookingSlots
{
    public function available(Organization $organization, Clinic $clinic, string $date, int $doctorId, ?int $excludeId = null): array
    {
        if (ClinicClosure::where('organization_id', $organization->id)->where('clinic_id', $clinic->id)->whereDate('closed_on', $date)->exists()) {
            return [];
        }

        $timezone = data_get($clinic->settings, 'booking_timezone', config('app.timezone'));
        $day = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $windows = DoctorAvailability::query()
            ->join('organization_user as membership', function ($join) {
                $join->on('membership.user_id', '=', 'doctor_availability.doctor_user_id')
                    ->on('membership.organization_id', '=', 'doctor_availability.organization_id');
            })
            ->join('roles', 'roles.id', '=', 'membership.role_id')
            ->whereColumn('roles.organization_id', 'doctor_availability.organization_id')
            ->where('roles.key', 'doctor')
            ->where('membership.is_active', true)
            ->where(fn ($query) => $query->whereNull('membership.clinic_id')->orWhere('membership.clinic_id', $clinic->id))
            ->where('doctor_availability.organization_id', $organization->id)
            ->where('doctor_availability.clinic_id', $clinic->id)
            ->where('doctor_availability.doctor_user_id', $doctorId)
            ->where('doctor_availability.weekday', $day->dayOfWeek)
            ->where('doctor_availability.is_active', true)
            ->select('doctor_availability.*')->get();
        $held = AppointmentRequest::where('organization_id', $organization->id)
            ->where(fn ($query) => $query->where('doctor_user_id', $doctorId)
                ->orWhere(fn ($legacy) => $legacy->whereNull('doctor_user_id')->where('clinic_id', $clinic->id)))
            ->whereBetween('preferred_date', [$day->subDays(2)->toDateString(), $day->addDays(2)->toDateString()])
            ->whereIn('status', ['pending', 'confirmed', 'present'])
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->with('clinic')->get();
        $slots = [];
        foreach ($windows as $window) {
            $cursor = CarbonImmutable::parse($date.' '.substr($window->starts_at, 0, 5), $timezone);
            $end = CarbonImmutable::parse($date.' '.substr($window->ends_at, 0, 5), $timezone);
            while ($cursor->addMinutes(30)->lte($end)) {
                $time = $cursor->format('H:i');
                $conflict = $held->contains(function ($appointment) use ($cursor) {
                    $zone = data_get($appointment->clinic->settings, 'booking_timezone', config('app.timezone'));
                    $start = CarbonImmutable::parse($appointment->preferred_date->toDateString().' '.substr($appointment->preferred_time, 0, 5), $zone);

                    return $start->lessThan($cursor->addMinutes(30)) && $start->addMinutes(30)->greaterThan($cursor);
                });
                if ($cursor->isFuture() && ! $conflict) {
                    $slots[$time] = true;
                }
                $cursor = $cursor->addMinutes(30);
            }
        }
        $times = array_keys($slots);
        sort($times);

        return $times;
    }
}
