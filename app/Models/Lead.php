<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = ['organization_id', 'clinic_id', 'reference', 'full_name', 'email', 'phone', 'message', 'source', 'source_url', 'contact_consent_at', 'status', 'assigned_to', 'selected_clinic_id', 'last_contacted_at'];

    protected function casts(): array
    {
        return ['contact_consent_at' => 'datetime', 'last_contacted_at' => 'datetime'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function clinic(): BelongsTo { return $this->belongsTo(Clinic::class); }
    public function selectedClinic(): BelongsTo { return $this->belongsTo(Clinic::class, 'selected_clinic_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function callLogs(): HasMany { return $this->hasMany(LeadCallLog::class); }
}
