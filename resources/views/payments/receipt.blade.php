@extends('dashboard.layout')
@section('title', 'Cash receipt')
@section('heading', 'Payment received')
@section('content')
@if($payment->discount_points)<p>Loyalty discount INR {{ number_format($payment->discount_paise/100,2) }} ({{ $payment->discount_points }} points)</p>@endif

<section class="dashboard-card admin-section">
    <p class="eyebrow">Cash receipt ? {{ $payment->receipt }}</p>
    <h2>{{ $payment->clinic_name }}</h2>
    <p>Received from {{ $payment->patient_name }} for the visit on {{ $payment->slot }}</p>
    <h2>INR {{ intdiv($payment->amount_paise,100) }}.{{ sprintf('%02d',$payment->amount_paise%100) }}</h2>
    <p>Paid in cash ? {{ \Carbon\Carbon::parse($payment->paid_at,'UTC')->setTimezone($organization->settings['billing_timezone'] ?? 'Asia/Kolkata')->format('d M Y H:i T') }}</p>
    <button class="button button-primary button-small" onclick="window.print()">Print receipt</button>
    <a href="{{ route('payments.index',$organization->slug) }}">Back to payments</a>
</section>
<style>@media print{.dashboard-sidebar,.dashboard-topbar,button,a{display:none!important}.dashboard-body *{box-shadow:none!important}.dashboard-body main{margin:0!important;padding:0!important}}</style>
@endsection