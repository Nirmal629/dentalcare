<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GatewayLink extends Model
{
    protected $fillable = [
        'organization_id',
        'clinic_id',
        'patient_id',
        'appointment_request_id',
        'initiator_id',
        'amount_paise',
        'account',
        'link_id',
        'payment_id',
        'reference',
        'url',
        'status',
        'mode',
        'is_simulated',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'is_simulated' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointmentRequest(): BelongsTo
    {
        return $this->belongsTo(AppointmentRequest::class);
    }

    public function simulatedTransaction(): HasOne
    {
        return $this->hasOne(SimulatedPaymentTransaction::class);
    }
}
