<?php

namespace App\Http\Controllers\SeoExecutive;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        $servicePages = collect(config('pages.services', []))->map(fn (array $page, string $slug) => [
            'slug' => $slug,
            'name' => $page['nav_title'] ?? $page['title'] ?? str($slug)->replace('-', ' ')->title()->toString(),
            'title' => $page['seo']['title'] ?? $page['title'] ?? $slug,
            'description' => $page['seo']['description'] ?? null,
        ])->values();

        return view('seo-executive.dashboard', [
            'organization' => $organization,
            'servicePages' => $servicePages,
            'navItems' => [['label' => 'Overview', 'url' => route('seo.home'), 'active' => request()->routeIs('seo.dashboard', 'seo.home')], ['label' => 'SEO pipeline', 'url' => route('seo.pipeline.index', $organization->slug), 'active' => request()->routeIs('seo.pipeline.*')], ['label' => 'Public website', 'url' => route('home')]],
        ]);
    }
}
