<?php

namespace App\Services;

use App\Models\AppointmentRequest;

class VisitRevenueSplit
{
    public static function snapshot(AppointmentRequest $visit, int $amount): array
    {
        abort_unless($amount >= 0 && $amount <= 9999999999, 422);
        $provider = $visit->doctor_user_id;
        $rate = $provider ? data_get($visit->organization->settings, "billing.provider_rates.$provider") : null;
        if ($rate === null) {
            return ['provider_user_id' => $provider];
        }
        abort_unless($visit->organization->users()->whereKey($provider)->join('roles', 'roles.id', '=', 'organization_user.role_id')->where('roles.organization_id', $visit->organization_id)->where('roles.key', 'doctor')->when($visit->clinic_id, fn ($q, $id) => $q->where(fn ($q) => $q->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $id)))->exists(), 422, 'Review provider assignment before allocating revenue.');
        abort_unless(is_int($rate) && $rate >= 0 && $rate <= 10000, 422, 'Invalid provider rate.');

        return [
            'provider_user_id' => $provider,
            'provider_rate_bps' => $rate,
            'provider_share_paise' => intdiv($amount * $rate + 5000, 10000),
        ];
    }
}
