<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicContentRevision extends Model { protected $fillable=['clinic_content_id','content','status','created_by']; protected function casts(): array {return ['content'=>'array'];} }
