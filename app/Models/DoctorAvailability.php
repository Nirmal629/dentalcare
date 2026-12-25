<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DoctorAvailability extends Model
{
    protected $table = 'doctor_availability';
    protected $fillable = ['organization_id','clinic_id','doctor_user_id','weekday','starts_at','ends_at','is_active'];
    protected function casts(): array { return ['weekday' => 'integer', 'is_active' => 'boolean']; }
}
