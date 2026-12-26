<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visit summary · {{ $organization->name }}</title>
<style>body{font:1rem/1.5 system-ui;color:#16253b;max-width:54rem;margin:auto;padding:2rem}th,td{text-align:left;padding:.5rem}dt,th{font-weight:650}button{cursor:pointer}@media print{button{display:none}body{padding:0}}</style>
</head><body>
<button type="button" onclick="window.print()">Print summary</button>
<p>{{ $organization->name }}</p><h1>Visit summary</h1>
<p>{{ $consultation->appointmentRequest->patient_name }} · {{ $consultation->appointmentRequest->reference }} · {{ $consultation->completed_at->format('d M Y') }}</p>
@include('patient.record',['section'=>'print'])
</body></html>
