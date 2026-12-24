@extends('dashboard.layout')
@section('title', 'SEO Executive')
@section('heading', 'Search visibility')
@section('intro')Review the public service pages for {{ $organization->name }}.@endsection
@section('content')
<div class="dashboard-metrics admin-metrics-three"><article><span>Public service pages</span><strong>{{ $servicePages->count() }}</strong><small>Currently published pages</small></article><article><span>Keyword tracking</span><strong>—</strong><small>Not connected</small></article><article><span>Reach reporting</span><strong>—</strong><small>Not connected</small></article></div>
<div class="dashboard-content-grid seo-content-grid">
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Website content</p><h2>Service pages</h2></div><a href="{{ route('services') }}">Open services <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
        <div class="seo-page-list">@forelse($servicePages as $page)<a class="seo-page-row" href="{{ route('service.show', $page['slug']) }}"><span class="seo-page-symbol">S</span><span class="seo-page-copy"><strong>{{ $page['name'] }}</strong><small>{{ $page['title'] }}</small>@if($page['description'])<small class="seo-description">{{ $page['description'] }}</small>@endif</span><span class="seo-page-action">View page <svg class="icon"><use href="#icon-arrow-up-right"/></svg></span></a>@empty<div class="dashboard-empty"><strong>No service pages configured</strong></div>@endforelse</div>
    </section>
    <section class="dashboard-card role-status-card"><p class="eyebrow">SEO tools</p><h2>Optimization workspace</h2><p>Keyword assignments, editorial approvals, competitor tracking, and reach metrics are not connected. This dashboard shows the current public content only.</p><span class="module-status"><i></i>SEO workflow setup pending</span><a class="button button-secondary" href="{{ route('home') }}">Open public website <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></section>
</div>
@endsection
