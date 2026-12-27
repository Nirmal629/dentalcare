<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulatedPaymentTransaction extends Model
{
    protected $fillable = [
        'organization_id',
        'clinic_id',
        'patient_id',
        'appointment_request_id',
        'gateway_link_id',
        'integration_execution_id',
        'reference',
        'amount_paise',
        'status',
        'simulated_at',
    ];

    protected function casts(): array
    {
        return ['simulated_at' => 'datetime'];
    }

    public function gatewayLink(): BelongsTo
    {
        return $this->belongsTo(GatewayLink::class);
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'integration_execution_id');
    }
}
