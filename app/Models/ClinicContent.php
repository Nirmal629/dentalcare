<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicContent extends Model { protected $table='clinic_content'; protected $fillable=['organization_id','clinic_id','content_key','content','status','updated_by']; protected function casts(): array { return ['content'=>'array']; } public function revisions(){return $this->hasMany(ClinicContentRevision::class,'clinic_content_id');} }
