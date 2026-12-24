<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCallLog extends Model
{
    protected $fillable = ['organization_id', 'lead_id', 'actor_user_id', 'selected_clinic_id', 'outcome', 'notes', 'called_at'];

    protected function casts(): array
    {
        return ['called_at' => 'datetime'];
    }

    public function lead(): BelongsTo { return $this->belongsTo(Lead::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
    public function selectedClinic(): BelongsTo { return $this->belongsTo(Clinic::class, 'selected_clinic_id'); }
}
