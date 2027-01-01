@extends('dashboard.layout')
@section('title', 'Product invoice')
@section('heading', 'Product invoice')
@section('content')
@if($invoice->discount_points)<p>Loyalty discount INR {{ number_format($invoice->discount_paise/100,2) }} ({{ $invoice->discount_points }} points)</p>@endif
<p>Subtotal INR {{ number_format($invoice->subtotal_paise/100,2) }} ? Tax INR {{ number_format($invoice->tax_paise/100,2) }} at {{ $invoice->tax_rate_bps/100 }}%</p>
@if($errors->any())<p role="alert" class="workspace-error">{{ $errors->first() }}</p>@endif
<section class="dashboard-card admin-section">
    <p class="eyebrow">Invoice {{ $invoice->reference }}</p>
    <h2>{{ $invoice->product_name }}</h2>
    <p>SKU {{ $invoice->product_sku }} · Quantity {{ $invoice->quantity }}</p>
    <p>Unit price INR {{ intdiv($invoice->unit_paise,100) }}.{{ sprintf('%02d',$invoice->unit_paise%100) }}</p>
    @if($items->isNotEmpty())<table class="audit-table"><thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead><tbody>@foreach($items as $item)<tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td>INR {{ number_format($item->unit_paise/100,2) }}</td><td>INR {{ number_format($item->total_paise/100,2) }}</td></tr>@endforeach</tbody></table>@endif
    <h2>Total INR {{ intdiv($invoice->total_paise,100) }}.{{ sprintf('%02d',$invoice->total_paise%100) }}</h2>
    <p>Visit {{ $invoice->appointment_request_id }} · Paid in cash</p>
    <button class="button button-primary button-small" onclick="window.print()">Print invoice</button>
    @if(auth()->user()->hasPermissionInOrganization('payments.collect',$organization->id) && ($invoice->status ?? 'paid') === 'paid')<button class="button button-secondary button-small" type="button" data-open-refund>Refund invoice</button><dialog class="desk-dialog refund-dialog" id="refund-dialog"><form method="post" action="{{ route('product-invoices.refund',[$organization->slug,$invoice->reference]) }}">@csrf<header><strong>Refund product invoice</strong><button  type="button" data-close-refund title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header><div><label>Reason<textarea name="reason" required maxlength="200" rows="3"></textarea></label></div><footer><button type="button" data-close-refund>Cancel</button><button class="desk-primary">Confirm refund</button></footer></form></dialog>@endif
    <a href="{{ route('product-invoices.index', $organization->slug) }}">Back to product sales</a>
</section>
<style>@media print{.dashboard-sidebar,.dashboard-topbar,button,a{display:none!important}.dashboard-body main{margin:0!important;padding:0!important}}</style>
@endsection
