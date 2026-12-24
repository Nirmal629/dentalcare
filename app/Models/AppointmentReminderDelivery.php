<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentReminderDelivery extends Model
{
    protected $fillable = ['organization_id', 'appointment_request_id', 'reminder_type', 'channel', 'scheduled_for', 'status', 'attempts', 'queued_at', 'last_attempt_at', 'sent_at', 'last_error_code'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'date', 'queued_at' => 'datetime', 'last_attempt_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function appointmentRequest(): BelongsTo { return $this->belongsTo(AppointmentRequest::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
