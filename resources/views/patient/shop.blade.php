@extends('dashboard.layout')
@section('title', isset($products) ? 'Shopping cart' : 'Product orders')
@section('heading', isset($products) ? 'Shopping cart' : 'Product orders')
@section('content')
<section class="dashboard-card admin-section">
@if($errors->any() || session('stockError'))<p role="alert">{{ $errors->first() ?: session('stockError') }}</p>@endif
@isset($products)
<h2>Choose products</h2>
@forelse($products as $product)
<form method="post" class="desk-filters" action="{{ route('patient.cart') }}">
@csrf
<input type="hidden" name="product_id" value="{{ $product->id }}">
<label>{{ $product->name }} · INR {{ number_format($product->price_paise / 100, 2) }}
<input aria-label="Quantity for {{ $product->name }}" type="number" min="0" max="100" name="quantity" value="{{ $cart[$product->id] ?? 1 }}" required></label>
<button class="desk-primary">{{ isset($cart[$product->id]) ? 'Update quantity' : 'Add to cart' }}</button>
@if(isset($cart[$product->id]))<button name="quantity" value="0">Remove</button>@endif
</form>
@empty<p>No products are available.</p>@endforelse
@if($cart && $quote)
<h2>Review order</h2>
@foreach($quote[0] as $item)<p>{{ $item['product_name'] }} × {{ $item['quantity'] }} · INR {{ number_format($item['total_paise']/100,2) }}</p>@endforeach
<p>Tax INR {{ number_format($quote[1]['tax_paise']/100,2) }} · Total INR {{ number_format($quote[1]['total_paise']/100,2) }}</p>
<form method="post" action="{{ route('patient.orders.store') }}">@csrf
<input type="hidden" name="clinic_id" value="{{ $patient->clinic_id }}"><input type="hidden" name="request_key" value="{{ $key }}">
<button class="desk-primary">Confirm order</button></form>
@endif
@endisset
@isset($orders)
@forelse($orders as $entry)<p><a href="{{ route('patient.orders.show',$entry->reference) }}">{{ $entry->reference }}</a> · {{ ucwords(str_replace('_',' ',$entry->status)) }} · INR {{ number_format($entry->total_paise/100,2) }}</p>@empty<p>No product orders yet.</p>@endforelse
{{ $orders->links() }}
@endisset
@isset($order)
<h2>Order {{ $order->reference }}</h2><p>{{ ucwords(str_replace('_',' ',$order->status)) }}</p>
<p>Payment status: {{ ucwords(str_replace('_',' ',$order->payment_status)) }}</p>
@foreach($order->items as $item)<p>{{ $item->product_name }} × {{ $item->quantity }} · INR {{ number_format($item->total_paise/100,2) }}</p>@endforeach
<p>Total including tax · INR {{ number_format($order->total_paise/100,2) }}</p>
@if($order->invoice_number)<p>Simulated invoice {{ $order->invoice_number }} · no payment was settled</p>@endif
@if($order->credit_number)<p>Simulated credit note {{ $order->credit_number }} · no refund was settled</p>@endif
@foreach(['cancel'=>'Cancel order','pay'=>'Simulate payment','refund'=>'Simulate refund'] as $action=>$label)
@if(($action==='cancel' && $order->status==='pending') || ($sandbox && (($action==='pay' && $order->status==='pending') || ($action==='refund' && in_array($order->status,['paid','simulated_paid'],true)))))
<form method="post" action="{{ route('patient.orders.change',[$order->reference,$action]) }}">@csrf<button class="button button-small">{{ $label }}</button></form>
@endif
@endforeach
@endisset
</section>
@endsection
