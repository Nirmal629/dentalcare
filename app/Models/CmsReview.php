<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CmsReview extends Model { protected $table='cms_reviews'; protected $fillable=['organization_id','clinic_id','display_name','rating','review_text','reviewed_on','source_label','source_url','photo_path','consent_confirmed','moderation_status','publication_status','sort_order','updated_by']; protected function casts(): array {return ['reviewed_on'=>'date','consent_confirmed'=>'boolean'];} }
