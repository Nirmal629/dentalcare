@extends('dashboard.layout')
@section('title', 'Security activity')
@section('heading', 'Security activity')
@section('intro', 'A time-ordered record of security and access changes in this organization.')
@section('content')
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Audit log</p><h2>Recent events</h2></div><span class="admin-count">Newest first · 50 per page</span></div>
    <div class="audit-table-wrap"><table class="audit-table admin-table audit-log-table"><thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Record</th><th>Details</th><th>Source</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at->format('d M Y') }}<small>{{ $log->created_at->format('H:i:s') }}</small></td><td>{{ $log->actor?->name ?? 'System' }}<small>{{ $log->actor?->email ?? 'Automated event' }}</small></td><td><span class="audit-action">{{ str_replace('.', ' · ', $log->action) }}</span></td><td>{{ $log->subject_type }}<small>#{{ $log->subject_id }}</small></td><td class="audit-details">{{ json_encode($log->metadata, JSON_UNESCAPED_SLASHES) }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>@empty<tr><td colspan="6" class="admin-empty">No security events recorded yet.</td></tr>@endforelse</tbody></table></div>{{ $logs->links() }}
</section>
@endsection
