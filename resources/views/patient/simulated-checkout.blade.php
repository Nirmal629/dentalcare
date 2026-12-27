@extends('dashboard.layout')
@section('title', 'Simulated checkout')
@section('heading', 'Simulated visit checkout')
@section('intro', $organization->name)
@section('content')
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading">
        <div><p class="eyebrow">Demonstration only</p><h2>{{ $visit->clinic->name }}</h2></div>
        <span>{{ $visit->reference }}</span>
    </div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="workspace-error" role="alert">{{ $errors->first() }}</p>@endif
    <p role="alert"><strong>SIMULATION ONLY — no money will be collected.</strong> This page does not contact a payment provider, create a real payment, issue a cash receipt or clear your clinic balance.</p>
    <p>Visit charge: <strong>INR {{ intdiv($link->amount_paise, 100) }}.{{ sprintf('%02d', $link->amount_paise % 100) }}</strong></p>

    @if($transaction)
        <p>Latest simulated outcome: <strong>{{ str_replace('_', ' ', $transaction->status) }}</strong></p>
        <p>Simulation reference: <code>{{ $transaction->reference }}</code></p>
        @if($transaction->status === 'simulated_success')
            <p role="note"><strong>Simulation receipt reference only.</strong> The visit remains due at the clinic.</p>
        @endif
    @endif

    @if(! $transaction || $transaction->status !== 'simulated_success')
        <form method="post" action="{{ route('patient.checkout.simulation', $link->reference) }}" class="lead-assign-form">
            @csrf
            <button class="button button-primary button-small" type="submit" name="outcome" value="success">Simulate successful checkout</button>
            <button class="button button-secondary button-small" type="submit" name="outcome" value="pending">Simulate pending checkout</button>
            <button class="button button-secondary button-small" type="submit" name="outcome" value="failure">Simulate failed checkout</button>
        </form>
    @endif
</section>
@endsection
