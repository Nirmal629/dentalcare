@extends('dashboard.layout')
@section('title', 'Lead Executive')
@section('heading', 'Lead workspace')
@section('intro')Website enquiries and clinic follow-up for {{ $organization->name }}.@endsection
@section('content')
<section class="dashboard-card role-workspace-card">
    <div class="role-workspace-icon lead-workspace-icon"><span>↗</span></div>
    <div class="role-workspace-copy"><p class="eyebrow">Lead operations</p><h2>Lead capture is not active yet</h2><p>There are no lead records or assignments in this workspace. When lead capture is enabled, your assigned enquiries and follow-up history will be listed here.</p><a class="button button-secondary" href="{{ route('contact') }}">View public contact page <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
</section>
<div class="dashboard-content-grid role-support-grid">
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Current tools</p><h2>Public enquiry entry points</h2></div></div><a class="role-resource-row" href="{{ route('contact') }}"><span class="role-resource-mark">01</span><span><strong>Contact page</strong><small>Public enquiry information</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a><a class="role-resource-row" href="{{ route('locations') }}"><span class="role-resource-mark">02</span><span><strong>Clinic locations</strong><small>Help a caller choose where to visit</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></section>
    <section class="dashboard-card role-status-card"><p class="eyebrow">Workspace status</p><h2>Lead records are not connected</h2><p>This account cannot view or update patient enquiries yet. No lead data is being displayed in this panel.</p><span class="module-status"><i></i>Module setup pending</span></section>
</div>
@endsection
