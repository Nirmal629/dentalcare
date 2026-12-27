<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationExecution extends Model
{
    protected $fillable = [
        'integration_configuration_id',
        'organization_id',
        'clinic_id',
        'actor_user_id',
        'integration_key',
        'operation',
        'mode',
        'status',
        'is_simulated',
        'retryable',
        'execution_reference',
        'attempt_count',
        'request_metadata',
        'response_metadata',
        'error_summary',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_simulated' => 'boolean',
            'retryable' => 'boolean',
            'request_metadata' => 'array',
            'response_metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(IntegrationConfiguration::class, 'integration_configuration_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
