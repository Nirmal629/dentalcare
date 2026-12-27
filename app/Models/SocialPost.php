<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SocialPost extends Model
{
    protected $fillable = [
        'organization_id',
        'clinic_id',
        'created_by',
        'approved_by',
        'title',
        'slug',
        'caption',
        'accessibility_description',
        'video_path',
        'video_mime_type',
        'status',
        'consent_confirmed_at',
        'submitted_at',
        'approved_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_confirmed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(SocialPublicationTarget::class);
    }

    public function websiteTarget(): HasOne
    {
        return $this->hasOne(SocialPublicationTarget::class)
            ->where('target', 'website')
            ->where('status', 'published');
    }
}
