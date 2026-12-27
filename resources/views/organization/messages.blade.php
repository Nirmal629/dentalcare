@extends('dashboard.layout')
@section('title', 'Messages')
@section('heading', 'Consent-aware messages')
@section('intro', 'Manage approved templates and opted-in recipients.')

@section('content')
<section class="dashboard-card admin-section">
    <p role="note">Campaign delivery is simulation-only. Queued messages are never sent to external recipients.</p>
    <h2>Delivery outcomes</h2>
    <div class="audit-table-wrap">
        <table class="audit-table admin-table">
            <thead>
                <tr><th>Message</th><th>Status</th><th>Attempts</th><th>Next retry</th><th>Outcome</th></tr>
            </thead>
            <tbody>
                @forelse($deliveries as $delivery)
                    <tr>
                        <td>{{ $delivery->id }}</td>
                        <td>{{ ucfirst($delivery->status) }}</td>
                        <td>{{ $delivery->attempts }}</td>
                        <td>{{ $delivery->retry_at ?? '—' }}</td>
                        <td>{{ $delivery->outcome ?? 'Awaiting processing' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No messages queued.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $deliveries->links() }}
</section>

@if(session('status'))
    <p role="status">{{ session('status') }}</p>
@endif

@if(auth()->user()->hasPermissionInOrganization('messages.manage', $organization->id))
    <section class="dashboard-card admin-section">
        <h2>Approved templates</h2>
        <p>Saved templates are approved for use by authorized staff.</p>
        <form class="workspace-form" method="post" action="{{ route('messages.template', $organization->slug) }}">
            @csrf
            <label>Key<input name="key" required maxlength="60"></label>
            <label>Subject<input name="subject" required maxlength="200"></label>
            <label>Body<textarea name="body" required maxlength="5000"></textarea></label>
            <button class="button button-primary button-small">Save template</button>
        </form>
        @foreach($templates as $template)
            <p>
                <strong>{{ $template->key }}</strong> · {{ $template->approved ? 'Approved' : 'Draft' }}
                <form method="post" action="{{ route('messages.queue', [$organization->slug, $template->id]) }}" style="display:inline">
                    @csrf
                    <button class="button button-small">Queue opted-in recipients</button>
                </form>
            </p>
        @endforeach
    </section>
@endif

<section class="dashboard-card admin-section">
    <h2>Opted-in recipients</h2>
    <div class="audit-table-wrap">
        <table class="audit-table admin-table">
            <thead>
                <tr><th>Name</th><th>Channel</th><th>Destination</th><th>Consent</th></tr>
            </thead>
            <tbody>
                @forelse($prefs as $pref)
                    <tr>
                        <td>{{ $pref->name }}</td>
                        <td>{{ $pref->channel }}</td>
                        <td>{{ $pref->destination }}</td>
                        <td>{{ $pref->consented_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No active recipients.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $prefs->links() }}
</section>
@endsection
