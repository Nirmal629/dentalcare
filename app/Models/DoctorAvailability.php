<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DoctorAvailability extends Model
{
    protected $table = 'doctor_availability';
    protected $fillable = ['organization_id','clinic_id','doctor_user_id','weekday','starts_at','ends_at','is_active'];
    protected function casts(): array { return ['weekday' => 'integer', 'is_active' => 'boolean']; }
    public function clinic(): BelongsTo { return $this->belongsTo(Clinic::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(User::class, 'doctor_user_id'); }
}
