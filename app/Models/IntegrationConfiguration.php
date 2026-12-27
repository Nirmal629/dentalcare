<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegrationConfiguration extends Model
{
    protected $fillable = [
        'organization_id',
        'clinic_id',
        'scope_key',
        'integration_key',
        'mode',
        'enabled',
        'settings',
        'created_by',
        'updated_by',
        'last_executed_at',
        'last_success_at',
        'last_simulation_at',
        'last_failure_at',
    ];

    protected $hidden = ['settings'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'settings' => 'encrypted:array',
            'last_executed_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_simulation_at' => 'datetime',
            'last_failure_at' => 'datetime',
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

    public function executions(): HasMany
    {
        return $this->hasMany(IntegrationExecution::class);
    }
}
