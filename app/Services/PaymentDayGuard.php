<?php

namespace App\Services;

use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentDayGuard
{
    public function lockClinic(Organization $organization, int $clinicId): CarbonImmutable
    {
        $organization->clinics()->lockForUpdate()->findOrFail($clinicId);

        return CarbonImmutable::now('UTC');
    }

    public function assertOpen(Organization $organization, int $clinicId, CarbonImmutable $postedAt): void
    {
        $zone = $organization->settings['billing_timezone'] ?? 'Asia/Kolkata';
        $date = $postedAt->setTimezone($zone)->toDateString();

        $closed = DB::table('payment_day_closings')
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $clinicId)
            ->where('closing_date', $date)
            ->exists();
        if ($closed) {
            throw ValidationException::withMessages(['payment_day' => 'This payment day is closed. Record the transaction on an open day.']);
        }
    }
}
