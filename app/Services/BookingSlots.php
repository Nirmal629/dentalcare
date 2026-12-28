<?php

namespace App\Services;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\ClinicClosure;
use App\Models\DoctorAvailability;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use DateTimeZone;

class BookingSlots
{
    public function duration(Clinic $clinic): int
    {
        $duration = (int) data_get($clinic->settings, 'booking_duration_minutes', 30);
        if ($duration < 5 || $duration > 180) {
            throw new \LogicException('Invalid clinic booking duration.');
        }

        return $duration;
    }

    public function timezone(Clinic $clinic): string
    {
        return data_get($clinic->settings, 'booking_timezone', config('app.timezone'));
    }

    public function publicDateBounds(Clinic $clinic): array
    {
        $today = CarbonImmutable::now($this->timezone($clinic))->startOfDay();
        $months = (int) data_get($clinic->settings, 'booking_horizon_months', 6);
        if ($months < 1 || $months > 24) {
            throw new \LogicException('Invalid clinic booking horizon.');
        }

        return [$today->toDateString(), $today->addMonthsNoOverflow($months)->toDateString()];
    }

    public function followUpDateBounds(Clinic $clinic): array
    {
        $today = CarbonImmutable::now($this->timezone($clinic))->startOfDay();

        return [$today->toDateString(), $today->addMonthsNoOverflow(12)->toDateString()];
    }

    public function available(Organization $organization, Clinic $clinic, string $date, int $doctorId, ?int $excludeId = null, ?int $duration = null): array
    {
        if (ClinicClosure::where('organization_id', $organization->id)->where('clinic_id', $clinic->id)->whereDate('closed_on', $date)->exists()) {
            return [];
        }

        $timezone = $this->timezone($clinic);
        $duration ??= $this->duration($clinic);
        if ($duration < 5 || $duration > 180) {
            throw new \LogicException('Invalid appointment booking duration.');
        }
        $day = CarbonImmutable::parse($date, 'UTC')->startOfDay();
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
            $cursor = CarbonImmutable::parse($date.' '.substr($window->starts_at, 0, 5), 'UTC');
            $end = CarbonImmutable::parse($date.' '.substr($window->ends_at, 0, 5), 'UTC');
            while ($cursor->addMinutes($duration)->lte($end)) {
                $time = $cursor->format('H:i');
                $starts = $this->localInstants($cursor->format('Y-m-d H:i'), $timezone);
                $ends = $this->localInstants($cursor->addMinutes($duration)->format('Y-m-d H:i'), $timezone);
                if (count($starts) !== 1 || count($ends) !== 1 || $starts[0]->addMinutes($duration)->notEqualTo($ends[0])) {
                    $cursor = $cursor->addMinutes($duration);

                    continue;
                }
                $start = $starts[0];
                $conflict = $held->contains(function ($appointment) use ($start, $duration) {
                    $zone = $appointment->booking_timezone ?? $this->timezone($appointment->clinic);
                    $existingStarts = $this->localInstants($appointment->preferred_date->toDateString().' '.substr($appointment->preferred_time, 0, 5), $zone);
                    if ($existingStarts === []) {
                        return true;
                    }
                    foreach ($existingStarts as $existingStart) {
                        if ($existingStart->lessThan($start->addMinutes($duration)) && $existingStart->addMinutes($appointment->booking_duration_minutes ?? 30)->greaterThan($start)) {
                            return true;
                        }
                    }

                    return false;
                });
                if ($start->isFuture() && ! $conflict) {
                    $slots[$time] = true;
                }
                $cursor = $cursor->addMinutes($duration);
            }
        }
        $times = array_keys($slots);
        sort($times);

        return $times;
    }

    private function localInstants(string $local, string $timezone): array
    {
        $zone = new DateTimeZone($timezone);
        $wall = CarbonImmutable::createFromFormat('!Y-m-d H:i', $local, 'UTC');
        $transitions = $zone->getTransitions($wall->timestamp - 172800, $wall->timestamp + 172800);
        $offsets = array_unique(array_column($transitions, 'offset'));
        $instants = [];
        foreach ($offsets as $offset) {
            $instant = CarbonImmutable::createFromTimestampUTC($wall->timestamp - $offset)->setTimezone($zone);
            if ($instant->format('Y-m-d H:i') === $local) {
                $instants[] = $instant;
            }
        }

        return $instants;
    }
}
