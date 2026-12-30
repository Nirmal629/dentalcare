@extends('dashboard.layout')
@section('title', 'Payments')
@section('heading', 'Cash counter')
@section('intro', 'Record cash received for completed visits and review daily receipts.')
@section('content')
<p><a class="button button-secondary button-small" href="{{ route('product-invoices.index', $organization->slug) }}">Product sales and invoices</a></p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="workspace-error" role="alert">{{ $errors->first() }}</p>@endif
@php($canClosePaymentDay = auth()->user()->hasPermissionInOrganization('payments.collect', $organization->id))
@if($clinics->isNotEmpty() && ($canClosePaymentDay || $closings->isNotEmpty()))
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><div><p class="eyebrow">Daily control</p><h2>{{ $canClosePaymentDay ? 'Close payment day' : 'Payment day closings' }}</h2></div><span>{{ $canClosePaymentDay ? 'Locks the clinic totals for reconciliation.' : 'Clinic totals recorded for reconciliation.' }}</span></div>
    @if($canClosePaymentDay)
    <form method="post" action="{{ route('payments.day-close', $organization->slug) }}" class="lead-assign-form">
        @csrf
        <label>Clinic <select name="clinic_id" required>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label>
        <label>Closing date <input type="date" name="closing_date" value="{{ $day->toDateString() }}" max="{{ now($zone)->toDateString() }}" required></label>
        <button class="button button-primary button-small" type="submit">Close and record totals</button>
    </form>
    @endif
    @if($closings->isNotEmpty())
        <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Date</th><th>Clinic</th><th>Cash</th><th>Gateway</th><th>Products</th><th>Refunds</th><th>Combined</th></tr></thead><tbody>
        @foreach($closings as $closing)<tr><td>{{ $closing->closing_date }}</td><td>{{ optional($clinics->firstWhere('id', $closing->clinic_id))->name ?? 'Clinic' }}</td><td>INR {{ number_format($closing->cash_paise / 100, 2) }}</td><td>INR {{ number_format($closing->gateway_paise / 100, 2) }}</td><td>INR {{ number_format($closing->product_paise / 100, 2) }}</td><td>INR {{ number_format($closing->refund_paise / 100, 2) }}</td><td><strong>INR {{ number_format($closing->combined_paise / 100, 2) }}</strong></td></tr>@endforeach
        </tbody></table></div>
    @endif
</section>
@endif
@if($openLinks->isNotEmpty())
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Open online checkouts</h2></div>
    <p>Check the gateway before accepting cash for these visits.</p>
    @foreach($openLinks as $link)
        <form method="post" action="{{ route('payments.reconcile', [$organization->slug, $link->appointment_request_id]) }}">
            @csrf
            <span>{{ $link->reference }}</span>
            <button class="button button-small button-secondary" type="submit">Check gateway status</button>
        </form>
    @endforeach
</section>
@endif
@if($simulations->isNotEmpty() || $counterSimulations->isNotEmpty())
<section class="dashboard-card admin-section" aria-labelledby="simulation-activity-heading">
    <div class="dashboard-card-heading"><h2 id="simulation-activity-heading">Simulated checkout activity</h2></div>
    <p role="note">Demonstration records only. These amounts are not payments, collections, receipts or day-close totals.</p>
    <div class="audit-table-wrap"><table class="audit-table admin-table">
        <thead><tr><th>Reference</th><th>Amount</th><th>Outcome</th><th>Recorded</th></tr></thead>
        <tbody>
        @foreach($simulations as $simulation)
            <tr><td>{{ $simulation->reference }}</td>
                <td>INR {{ intdiv($simulation->amount_paise, 100) }}.{{ sprintf('%02d', $simulation->amount_paise % 100) }}</td>
                <td>Simulation · {{ str_replace('_', ' ', $simulation->status) }}</td>
                <td>{{ \Carbon\Carbon::parse($simulation->created_at, 'UTC')->setTimezone($zone)->format('H:i') }}</td></tr>
        @endforeach
        @foreach($counterSimulations as $simulation)
            <tr><td>{{ $simulation->reference }}</td>
                <td>INR {{ intdiv($simulation->amount_paise, 100) }}.{{ sprintf('%02d', $simulation->amount_paise % 100) }}</td>
                <td>Counter simulation &middot; success</td>
                <td>{{ \Carbon\Carbon::parse($simulation->created_at, 'UTC')->setTimezone($zone)->format('H:i') }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endif
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading">
        <div><p class="eyebrow">Cash received &middot; {{ $day->format('d M Y') }}</p>
        <h2>INR {{ intdiv($total,100) }}.{{ sprintf('%02d',$total%100) }} &middot; {{ $receipts->total() }} receipts</h2></div>
        <div><p>Product cash INR {{ intdiv($productTotal,100) }}.{{ sprintf('%02d',$productTotal%100) }} · {{ $productCount }} invoices</p>
        <strong>Combined cash INR {{ intdiv($total+$productTotal,100) }}.{{ sprintf('%02d',($total+$productTotal)%100) }}</strong></div>
        <form><label>Report date ({{ $zone }}) <input type="date" name="day" value="{{ $day->toDateString() }}" required></label>
        <button class="button button-small button-secondary">View day</button></form>
    </div>
    <div class="audit-table-wrap"><table class="audit-table admin-table">
    <thead><tr><th>Time</th><th>Clinic</th><th>Patient</th><th>Cash (INR)</th><th>Receipt</th></tr></thead><tbody>
    @forelse($receipts as $entry)
        <tr><td>{{ \Carbon\Carbon::parse($entry->paid_at,'UTC')->setTimezone($zone)->format('H:i') }}</td>
        <td>{{ $entry->clinic_name }}</td><td>{{ $entry->patient_name }}</td>
        <td>{{ intdiv($entry->amount_paise,100) }}.{{ sprintf('%02d',$entry->amount_paise%100) }}</td>
        <td><a href="{{ route('payments.receipt',[$organization->slug,$entry->receipt]) }}">Open receipt</a></td></tr>
    @empty<tr><td colspan="5">No cash receipts for this date.</td></tr>@endforelse
    </tbody></table></div>{{ $receipts->links() }}
</section>
@if($visits)
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Unpaid completed visits</h2><span class="admin-count">All dates &middot; {{ $visits->total() }}</span></div>
    @forelse($visits as $visit)
        <details>
            <summary>{{ $visit->patient_name }} &middot; {{ $visit->clinic->name }} &middot; {{ $visit->preferred_date->format('d M Y') }} {{ substr($visit->preferred_time,0,5) }} &middot; {{ $visit->reference }}</summary>
            @if($visit->charge_paise === null)
                <form method="post" class="lead-assign-form" action="{{ route('payments.charge',[$organization->slug,$visit->id]) }}">
                    @csrf
                    <label>Visit charge (INR) <input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required></label>
                    <small>Check the amount before issuing. Issued charges cannot be edited here.</small>
                    <button class="button button-secondary button-small">Issue charge without collecting cash</button>
                </form>
            @endif
            @if($visit->charge_paise > 0 && in_array($visit->clinic_id, $simulationClinics))
            <form method="post" action="{{ route('payments.simulate-counter', [$organization->slug, $visit->id]) }}" class="lead-assign-form">
                @csrf
                <p>Simulation only: no QR is generated and no money is collected. The visit remains unpaid.</p>
                <button class="button button-secondary button-small" type="submit">Simulate successful counter payment</button>
            </form>
            @endif
            <form class="lead-assign-form" method="post" action="{{ route('payments.store',[$organization->slug,$visit->id]) }}">
                @csrf
                @include('payments.discount',['kind'=>'treatment'])
<label>Original charge (INR) <input @if($visit->charge_paise !== null) readonly value="{{ intdiv($visit->charge_paise,100) }}.{{ sprintf('%02d',$visit->charge_paise%100) }}" @endif type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required></label>
                <label><input type="checkbox" name="received" value="1" required> I received the net amount after discounts in cash for this visit.</label>
                <button class="button button-primary button-small">Record cash and open receipt</button>
            </form>
        </details>
    @empty<p>No completed visits awaiting payment.</p>@endforelse
    {{ $visits->links() }}
</section>
@endif
@endsection
