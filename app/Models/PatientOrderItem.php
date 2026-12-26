<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientOrderItem extends Model
{
    protected $fillable = [
        'organization_id', 'patient_order_id', 'product_id', 'product_name',
        'product_sku', 'quantity', 'unit_paise', 'total_paise',
    ];
}
