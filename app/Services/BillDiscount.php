<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillDiscount
{
    public static function eligible(Organization $org, string $kind): bool
    {
        $rules = $org->settings['loyalty'] ?? [];
        $today = now($org->settings['billing_timezone'] ?? 'Asia/Kolkata')->toDateString();

        return ! empty($rules[$kind]) && (empty($rules['starts']) || $today >= $rules['starts']) && (empty($rules['ends']) || $today <= $rules['ends']);
    }

    public static function apply($org, $visit, string $kind, int $gross, string $reference): array
    {
        $points = (int) request('discount_points', 0);
        if (! $points) {
            return ['discount_points' => 0, 'discount_paise' => 0];
        }
        abort_unless(auth()->user()->hasPermissionInOrganization('loyalty.manage', $org->id), 403);
        $rules = $org->settings['loyalty'] ?? [];
        $value = $points * (int) ($rules['redemption_paise_per_point'] ?? 0);
        if (! self::eligible($org, $kind) || $value <= 0 || $value > intdiv($gross * ($rules['cap_bps'] ?? 0), 10000) || $value >= $gross) {
            throw ValidationException::withMessages(['discount_points' => 'Discount outside the configured period, bill type or limit.']);
        }
        $scope = ['organization_id' => $org->id, 'clinic_id' => $visit->clinic_id, 'patient_id' => $visit->patient_id];
        $patient = DB::table('patients')->where('id', $visit->patient_id)->where('organization_id', $org->id)->where('clinic_id', $visit->clinic_id)->where('status', 'active')->lockForUpdate()->firstOrFail();
        if (! DB::table('loyalty_accounts')->where($scope)->where('points', '>=', $points)->decrement('points', $points, ['updated_at' => now()])) {
            throw ValidationException::withMessages(['discount_points' => 'Insufficient loyalty balance.']);
        }
        $id = DB::table('loyalty_redemptions')->insertGetId($scope + ['points' => $points, 'value_paise' => $value, 'redeemed_by' => auth()->id(), 'reason' => $kind.' '.$reference, 'created_at' => now(), 'updated_at' => now()]);
        self::log($org->id, $patient->id, 'redemption', $id, -$points, $reference, $value);

        return ['discount_points' => $points, 'discount_paise' => $value];
    }

    public static function restore($invoice): void
    {
        if (! $invoice->discount_points) {
            return;
        }
        abort_unless(DB::table('loyalty_accounts')->where(['organization_id' => $invoice->organization_id, 'clinic_id' => $invoice->clinic_id, 'patient_id' => $invoice->patient_id])->increment('points', $invoice->discount_points, ['updated_at' => now()]), 409);
        self::log($invoice->organization_id, $invoice->patient_id, 'product_refund', $invoice->id, $invoice->discount_points, $invoice->reference, $invoice->discount_paise);
    }

    private static function log($org, $patient, $type, $id, $points, $ref, $value): void
    {
        DB::table('loyalty_transactions')->insert(['organization_id' => $org, 'patient_id' => $patient, 'source_type' => $type, 'source_id' => $id, 'points' => $points, 'reason' => $ref, 'created_at' => now(), 'updated_at' => now()]);
        SecurityAuditLog::create(['organization_id' => $org, 'actor_user_id' => auth()->id(), 'action' => 'loyalty.'.$type, 'subject_type' => 'Patient', 'subject_id' => (string) $patient, 'metadata' => ['reference' => $ref, 'points' => $points, 'discount_paise' => $value]]);
    }

    public static function confirm(int $net): void
    {
        if (request('discount_points') && (string) request('cash_inr') !== intdiv($net, 100).'.'.sprintf('%02d', $net % 100)) {
            throw ValidationException::withMessages(['cash_inr' => 'Confirm the discounted cash total of INR '.intdiv($net,100).'.'.sprintf('%02d',$net % 100).' before posting.']);
        }
    }
}
