<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentRequest extends Model
{
    protected $attributes = ['reminder_token_version' => 0];

    protected $fillable = ['organization_id', 'clinic_id', 'patient_id', 'doctor_user_id', 'reference', 'request_type', 'parent_appointment_request_id', 'reminder_action', 'reminder_action_at', 'reminder_token_version', 'patient_name', 'patient_email', 'patient_phone', 'service_key', 'preferred_date', 'preferred_time', 'booking_duration_minutes', 'booking_timezone', 'status', 'contact_consent_at', 'confirmed_at', 'checked_in_at', 'handled_by'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'confirmed_at' => 'datetime', 'checked_in_at' => 'datetime', 'contact_consent_at' => 'datetime', 'reminder_action_at' => 'datetime'];
    }

    public function payment(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(VisitPayment::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function clinic(): BelongsTo { return $this->belongsTo(Clinic::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function doctor(): BelongsTo { return $this->belongsTo(User::class, 'doctor_user_id'); }
    public function parentRequest(): BelongsTo { return $this->belongsTo(self::class, 'parent_appointment_request_id'); }
}
