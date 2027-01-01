<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoPageProposal extends Model
{
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected $fillable = [
        'organization_id', 'page_key', 'meta_title', 'meta_description', 'public_heading',
        'public_intro', 'rationale', 'review_note', 'status', 'created_by', 'reviewed_by',
        'published_by', 'outcome_evidence', 'outcome_recorded_by', 'outcome_recorded_at',
        'submitted_at', 'reviewed_at', 'published_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'published_at' => 'datetime', 'outcome_recorded_at' => 'datetime'];
    }

    public const PAGE_LABELS = [
        'home' => 'Homepage',
        'about' => 'About',
        'services' => 'Services',
        'gallery' => 'Gallery',
        'locations' => 'Locations',
        'blog' => 'Blog',
        'contact' => 'Contact',
    ];
}
