<p>{{ $consultation->clinic->name }} · {{ $consultation->doctor?->name }}</p>
@if(in_array($section,['consultations','print'],true))
<dl><dt>Diagnosis</dt><dd>{{ $consultation->diagnosis }}</dd>
@if($consultation->recommendations)<dt>Recommendations</dt><dd>{{ $consultation->recommendations }}</dd>@endif
@if($consultation->follow_up_date)<dt>Follow-up</dt><dd>{{ $consultation->follow_up_date->format('d M Y') }} {{ substr($consultation->follow_up_time ?? '',0,5) }}</dd>@endif
</dl>
@endif
@if($section !== 'prescriptions' && $consultation->treatment_items)
<h3>Treatments</h3><ul>
@foreach($consultation->treatment_items as $item)
    <li><strong>{{ $item['name'] }}</strong> {{ $item['notes'] ?? '' }}</li>
@endforeach
</ul>
@endif
@if($section !== 'treatments')
@if($consultation->prescription_items)
<h3>Prescription</h3>
<div class="audit-table-wrap"><table class="audit-table"><thead><tr><th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th></tr></thead>
<tbody>@foreach($consultation->prescription_items as $item)
<tr><td>{{ $item['name'] }}</td><td>{{ $item['dosage'] ?? '—' }}</td><td>{{ $item['frequency'] ?? '—' }}</td><td>{{ $item['duration'] ?? '—' }}</td></tr>
@endforeach</tbody></table></div>
@endif
@if($consultation->medicines)<p>{{ $consultation->medicines }}</p>@endif
@endif
