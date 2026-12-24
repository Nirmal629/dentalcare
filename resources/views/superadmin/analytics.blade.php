<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Website activity</h2><small>{{ $today->format('d M Y') }} ? {{ $timezone }}</small></div>
    <div class="dashboard-metrics">
        <article><span>Clicks today</span><strong>{{ $daily->get($today->toDateString(), 0) }}</strong></article>
        <article><span>{{ $today->format('F') }} clicks</span><strong>{{ $current }}</strong></article>
        <article><span>{{ $today->subMonthNoOverflow()->format('F') }} clicks</span><strong>{{ $prior }}</strong></article>
    </div>
    @if($change === null)
        <p>No clicks in the comparable period last month.</p>
    @else
        <p role="status">@if($change <= -$threshold)<strong>Traffic drop alert</strong> ? @endif
            {{ number_format($change, 1) }}% compared with {{ $matched }} clicks through {{ $today->subMonthNoOverflow()->format('d M') }}.</p>
    @endif
    <details><summary>Top pages and daily clicks</summary>
        <p>Reach counts consenting browser sessions per page this month. Clicks count link activations.</p>
        <table class="audit-table"><thead><tr><th>Page</th><th>Reach</th><th>Clicks</th></tr></thead><tbody>
            @forelse($pages as $page)<tr><td>{{ $page->page }}</td><td>{{ $page->reach }}</td><td>{{ $page->clicks }}</td></tr>
            @empty<tr><td colspan="3">No activity recorded this month.</td></tr>@endforelse
        </tbody></table>
        @foreach($daily as $day => $count)<p>{{ $day }} ? {{ $count }} clicks</p>@endforeach
    </details>
    <details @if($errors->any() || session('analytics_saved')) open @endif><summary>Reporting settings</summary>
        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
        @if(session('analytics_saved'))<p role="status">Reporting settings saved.</p>@endif
        <form method="post" class="lead-assign-form" action="{{ route('analytics.update') }}">
            @csrf @method('put')
            <label>Drop alert (%) <input type="number" name="drop_threshold" min="1" max="100" required value="{{ $threshold }}"></label>
            <label>Time zone for future events
                <select name="analytics_timezone">@foreach(timezone_identifiers_list() as $zone)<option @selected($zone === $timezone)>{{ $zone }}</option>@endforeach</select>
            </label>
            <button class="button button-small">Save settings</button>
        </form>
    </details>
</section>