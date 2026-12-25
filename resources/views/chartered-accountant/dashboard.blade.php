@extends('dashboard.layout')
@section('title', 'Chartered Accountant')
@section('heading', 'Financial workspace')
@section('intro')Organization reporting access for {{ $organization->name }}.@endsection
@section('content')
<div class="dashboard-metrics admin-metrics-three"><article><span>Clinic locations</span><strong>{{ $clinicCount }}</strong><small>Configured for this organization</small></article><article><span>Ledger</span><strong>—</strong><small>Not connected</small></article><article><span>Exports</span><strong>—</strong><small>Not available yet</small></article></div>
<section class="dashboard-card finance-empty-card"><div class="role-workspace-icon finance-workspace-icon"><span>₹</span></div><div class="role-workspace-copy"><p class="eyebrow">Accounts and filing</p><h2>Financial records are not connected</h2><p>This workspace does not yet contain invoices, payments, reconciliation reports, or filing exports. No financial totals are shown until those records are available.</p><span class="module-status"><i></i>Finance module setup pending</span></div></section>
<div class="dashboard-content-grid role-support-grid"><section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Available organization context</p><h2>Clinic locations</h2></div></div>@forelse($clinics as $clinic)<div class="role-resource-row role-resource-static"><span class="role-resource-mark">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span><strong>{{ $clinic->name }}</strong><small>{{ ucfirst($clinic->status) }}</small></span></div>@empty<div class="dashboard-empty"><strong>No clinics configured</strong></div>@endforelse</section><section class="dashboard-card role-status-card"><p class="eyebrow">Reporting readiness</p><h2>What will appear here</h2><ul class="role-check-list"><li>Clinic-level transaction ledger</li><li>Daily reconciliation and receipts</li><li>Authorized filing exports</li></ul><p class="workspace-note">These financial workflows are not active. This list is informational; it does not represent available reports.</p></section></div>
@if(auth()->user()->hasPermissionInOrganization('payments.export', $organization->id))
<section class="dashboard-card admin-section">
    <h2>Cash receipt export</h2>
    <p>Download a date range for your authorized clinics. The export includes recorded cash receipts and an exact total.</p>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form method="get" action="{{ route('payments.export', $organization->slug) }}">
        <label>From <input type="date" name="from" required></label>
        <label>To <input type="date" name="to" required></label>
        <button class="button button-primary button-small">Download CSV</button>
    </form>
</section>
@endif
@endsection
