<p>Hello {{ $appointmentRequest->patient_name }},</p>
<p>Your consultation with {{ $organization->name }} has been completed.</p>
<p><strong>Diagnosis</strong><br>{{ $consultation->diagnosis }}</p>
@if($consultation->recommendations)<p><strong>Recommendations</strong><br>{{ $consultation->recommendations }}</p>@endif
@if($consultation->medicines)<p><strong>Medicines</strong><br>{{ $consultation->medicines }}</p>@endif
<p>Please contact the clinic if you need clarification.</p>
