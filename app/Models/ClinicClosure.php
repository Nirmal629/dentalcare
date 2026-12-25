<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicClosure extends Model { protected $fillable=['organization_id','clinic_id','closed_on','reason']; protected function casts():array{return ['closed_on'=>'date'];} }
