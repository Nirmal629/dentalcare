<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consultation extends Model
{
    protected $fillable = ['organization_id', 'clinic_id', 'appointment_request_id', 'doctor_user_id', 'diagnosis', 'treatment_items', 'recommendations', 'medicines', 'prescription_items', 'follow_up_date', 'follow_up_time', 'follow_up_consented_at', 'status', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'follow_up_date' => 'date', 'follow_up_consented_at' => 'datetime', 'prescription_items' => 'array', 'treatment_items' => 'array'];
    }

    public function appointmentRequest(): BelongsTo { return $this->belongsTo(AppointmentRequest::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(User::class, 'doctor_user_id'); }
    public function clinic(): BelongsTo { return $this->belongsTo(Clinic::class); }
}
