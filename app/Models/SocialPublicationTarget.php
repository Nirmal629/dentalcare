<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPublicationTarget extends Model
{
    protected $fillable = [
        'organization_id',
        'clinic_id',
        'social_post_id',
        'target',
        'status',
        'attempt_count',
        'is_simulated',
        'execution_reference',
        'destination_url',
        'published_path',
        'error_summary',
        'attempted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_simulated' => 'boolean',
            'attempted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(SocialPost::class, 'social_post_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
