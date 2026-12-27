<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientOrder extends Model
{
    protected $fillable = [
        'organization_id', 'clinic_id', 'patient_id', 'reference', 'status',
        'subtotal_paise', 'tax_paise', 'tax_rate_bps', 'total_paise',
        'checkout_key', 'reserved_until', 'invoice_number', 'credit_number', 'payment_status', 'payment_reference',
        'paid_at', 'refunded_at', 'refund_reason', 'payment_attempts', 'refund_attempts',
    ];

    protected function casts(): array
    {
        return ['reserved_until' => 'datetime', 'paid_at' => 'datetime', 'refunded_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PatientOrderItem::class);
    }
}
