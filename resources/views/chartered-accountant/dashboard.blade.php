@extends('dashboard.layout')
@section('title', 'Chartered Accountant')
@section('heading', 'Financial workspace')
@section('intro')Organization reporting access for {{ $organization->name }}.@endsection
@section('content')
@if(auth()->user()->hasPermissionInOrganization('payments.view',$organization->id))
<a class="button button-primary" href="{{ route('finance.summary',$organization->slug) }}">Daily receipts, credits and provider shares</a>
@endif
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
