<?php
namespace App\Services;

use App\Models\AppointmentRequest;

class VisitRevenueSplit
{
    public static function snapshot(AppointmentRequest $visit, int $amount): array
    {
        $provider = $visit->doctor_user_id;
        $rate = $provider ? data_get($visit->organization->settings, "billing.provider_rates.$provider") : null;
        if ($rate === null) {
            return ['provider_user_id' => $provider];
        }
        abort_unless(is_int($rate) && $rate >= 0 && $rate <= 10000, 422, 'Invalid provider rate.');
        return [
            'provider_user_id' => $provider,
            'provider_rate_bps' => $rate,
            'provider_share_paise' => intdiv($amount * $rate + 5000, 10000),
        ];
    }
}
