@extends('dashboard.layout')
@section('title', $heading)
@section('heading', $heading)
@section('intro', $organization->name)
@section('content')
@if($section === 'overview')
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Your care</h2></div>
    <div class="patient-clinic-grid">
    @foreach(array_slice($navItems, 1, -1) as $item)
        <a class="patient-clinic-card" href="{{ $item['url'] }}">{{ $item['label'] }} ↗</a>
    @endforeach
    </div>
    <p class="patient-privacy-note">If records are missing, ask the clinic to link your patient profile.</p>
</section>
@endif
@if(isset($billing))
@if($billing->total())
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Visit charges and payments</h2></div>
    <div class="audit-table-wrap"><table class="audit-table admin-table">
        <thead><tr><th>Visit</th><th>Clinic</th><th>Amount (INR)</th><th>Payment</th></tr></thead>
        <tbody>
        @foreach($billing as $visit)
            @php($amount = $visit->payment?->amount_paise ?? $visit->charge_paise)
            <tr>
                <td>{{ $visit->preferred_date->format('d M Y') }}<small>{{ $visit->reference }}</small></td>
                <td>{{ $visit->clinic->name }}</td>
                <td>{{ intdiv($amount,100) }}.{{ sprintf('%02d',$amount%100) }}</td>
                <td>@if($visit->payment){{ $visit->payment->channel === 'cash' ? 'Paid in cash' : 'Paid online' }}<small>Receipt {{ $visit->payment->receipt }}</small>
                    @else Due at the clinic
                        @if(!app()->isProduction() && config('razorpay.clinics.'.$visit->clinic_id.'.key'))
                            <form method="post" action="{{ route('patient.checkout',$visit->id) }}">
                                @csrf
                                <button class="button button-small">Test checkout</button>
                                <small>Sandbox only. Your balance will stay unchanged.</small>
                            </form>
                        @endif
                    @endif</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $billing->links() }}
</section>
@endif
@endif
@if($section === 'invoices')
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Clinic product invoices</h2><a href="{{ route('patient.orders.index') }}">Online orders</a></div>
    <div class="patient-history-list">
    @forelse($invoices as $invoice)
        <article><div>{{ $invoice->product_name }}<small>{{ $invoice->reference }}</small></div>
        <div>INR {{ intdiv($invoice->total_paise, 100) }}.{{ sprintf('%02d', $invoice->total_paise % 100) }}<small>{{ ucfirst($invoice->status) }}</small></div></article>
    @empty
        <p>No clinic product invoices yet.</p>
    @endforelse
    </div>
    {{ $invoices->links() }}
</section>
@elseif($section === 'appointments')
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Choose a clinic</h2></div>
    <div class="patient-history-list">
    @forelse($clinics as $clinic)
        <article><strong>{{ $clinic->name }}</strong>
            <a href="{{ route('appointments.calendar', [$organization->slug, $clinic->slug]) }}">View availability</a>
            <a class="desk-primary" href="{{ route('appointments.create', [$organization->slug, $clinic->slug]) }}">Request visit</a>
        </article>
    @empty
        <p>No clinics are accepting requests.</p>
    @endforelse
    </div>
    <div class="dashboard-card-heading"><h2>Appointment history</h2></div>
    <div class="patient-history-list">
    @forelse($appointments as $visit)
        <article><div>{{ $visit->preferred_date->format('d M Y') }} · {{ substr($visit->preferred_time, 0, 5) }}
        <small>{{ $visit->clinic->name }} · {{ $visit->reference }}</small></div>
        <div>{{ ucfirst($visit->status) }}<small>{{ $visit->doctor?->name ?? 'Doctor not assigned' }}</small></div></article>
    @empty
        <p>No linked visits yet.</p>
    @endforelse
    </div>
    {{ $appointments->links() }}
</section>
@elseif($section === 'products')
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Dental care products</h2><a href="{{ route('patient.orders.index') }}">My orders</a></div>
    <a class="desk-primary" href="{{ route('patient.cart') }}">View cart</a>
    <a class="button button-small" href="{{ route('products.public') }}">Browse catalogue</a>
</section>
@elseif(isset($records))
    @forelse($records as $consultation)
    <section class="dashboard-card admin-section">
        <div class="dashboard-card-heading">
            <h2>{{ $consultation->completed_at->format('d M Y') }}</h2>
            <a href="{{ route('patient.consultation.print', $consultation->id) }}">Print visit summary</a>
        </div>
        @include('patient.record')
    </section>
    @empty
        <div class="dashboard-empty">No {{ strtolower($heading) }} recorded yet.</div>
    @endforelse
    {{ $records->links() }}
@endif
@endsection
