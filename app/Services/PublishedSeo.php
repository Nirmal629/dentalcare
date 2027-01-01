<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\SeoPageProposal;
use Illuminate\Support\Facades\Schema;

class PublishedSeo
{
    public function forPage(?Organization $organization, string $pageKey): ?SeoPageProposal
    {
        if (! $organization || ! isset(SeoPageProposal::PAGE_LABELS[$pageKey]) || ! Schema::hasTable('seo_page_proposals')) {
            return null;
        }

        return SeoPageProposal::query()->where('organization_id', $organization->id)
            ->where('page_key', $pageKey)->where('status', 'published')
            ->latest('published_at')->latest('id')->first();
    }
}
