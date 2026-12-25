@extends('dashboard.layout')
@section('title', 'Product invoice')
@section('heading', 'Product invoice')
@section('content')
<section class="dashboard-card admin-section">
    <p class="eyebrow">Invoice {{ $invoice->reference }}</p>
    <h2>{{ $invoice->product_name }}</h2>
    <p>SKU {{ $invoice->product_sku }} · Quantity {{ $invoice->quantity }}</p>
    <p>Unit price INR {{ intdiv($invoice->unit_paise,100) }}.{{ sprintf('%02d',$invoice->unit_paise%100) }}</p>
    <h2>Total INR {{ intdiv($invoice->total_paise,100) }}.{{ sprintf('%02d',$invoice->total_paise%100) }}</h2>
    <p>Visit {{ $invoice->appointment_request_id }} · Paid in cash</p>
    <button class="button button-primary button-small" onclick="window.print()">Print invoice</button>
    <a href="{{ route('product-invoices.index', $organization->slug) }}">Back to product sales</a>
</section>
<style>@media print{.dashboard-sidebar,.dashboard-topbar,button,a{display:none!important}.dashboard-body main{margin:0!important;padding:0!important}}</style>
@endsection
