@extends('dashboard.layout')
@section('title', 'Product invoices')
@section('heading', 'Product sales')
@section('intro', 'Record cash received for a product during a completed visit.')
@section('content')
@if($errors->any())<p role="alert" class="workspace-error">{{ $errors->first() }}</p>@endif
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><h2>Billing summary</h2><span>{{ $billingSummary->invoice_count ?? 0 }} invoices</span></div><div class="metric-grid"><div><small>Paid sales</small><strong>INR {{ number_format(($billingSummary->paid_total ?? 0)/100,2) }}</strong></div><div><small>Tax collected</small><strong>INR {{ number_format(($billingSummary->tax_total ?? 0)/100,2) }}</strong></div><div><small>Credit notes</small><strong>INR {{ number_format(($billingSummary->credit_total ?? 0)/100,2) }}</strong></div></div></section>
@if(auth()->user()->hasPermissionInOrganization('payments.collect', $organization->id))
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Product invoices</h2><button type="button" class="desk-primary" data-open-sale>+ New product sale</button></div>
    <dialog class="desk-dialog sale-inline-dialog" id="product-sale-dialog"><form class="workspace-form product-sale-form" method="post" action="{{ route('product-invoices.store', $organization->slug) }}"><header><strong>New product invoice</strong><button  type="button" data-close aria-label="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
        @csrf
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Completed visit <select name="visit_id" required><option value="">Select visit</option>
            @foreach($visits as $visit)<option value="{{ $visit->id }}">{{ $visit->reference }} · {{ $visit->patient_name }}</option>@endforeach
        </select></label>
        <label>Product <select name="product_id" required><option value="">Select product</option>
            @foreach($products as $product)<option data-price="{{ $product->price_paise }}" value="{{ $product->id }}">{{ $product->name }} · INR {{ intdiv($product->price_paise,100) }}.{{ sprintf('%02d',$product->price_paise%100) }}</option>@endforeach
        </select></label>
        <label>Quantity <input name="quantity" type="number" min="1" max="100" value="1" required></label>
        @include('payments.discount',['kind'=>'product'])
<label class="cash-confirm"><input type="checkbox" name="received" value="1" required> <span>I received the net product total including tax in cash.</span></label>
        <button class="button button-primary button-small sale-submit">Record sale and open invoice</button>
    </form></dialog>
</section>
@endif
<section class="dashboard-card admin-section">
    <h2>Product invoices</h2>
    <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Date</th><th>Product</th><th>Quantity</th><th>Total</th><th>Invoice</th></tr></thead><tbody>
        @forelse($invoices as $invoice)<tr><td>{{ $invoice->paid_at }}</td><td>{{ $invoice->product_name }}</td><td>{{ $invoice->quantity }}</td>
            <td>INR {{ intdiv($invoice->total_paise,100) }}.{{ sprintf('%02d',$invoice->total_paise%100) }}</td>
            <td><a href="{{ route('product-invoices.show', [$organization->slug, $invoice->reference]) }}">Open</a></td></tr>
        @empty<tr><td colspan="5">No product invoices recorded.</td></tr>@endforelse
    </tbody></table></div>{{ $invoices->links() }}
</section>
@endsection
