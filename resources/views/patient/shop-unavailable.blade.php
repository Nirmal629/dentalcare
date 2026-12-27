@extends('dashboard.layout')
@section('title', 'Patient shop')
@section('heading', 'Patient shop')
@section('content')
<section class="dashboard-card admin-section">
    <h2>Your patient profile needs to be linked</h2>
    <p>Ask your clinic to link your portal account to your active patient profile. Your cart and orders will be available once the profile and clinic are active.</p>
    <a class="button button-primary" href="{{ route('patient.home') }}">Back to dashboard</a>
</section>
@endsection
