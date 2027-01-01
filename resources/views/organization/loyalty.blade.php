@extends('dashboard.layout')
@section('title','Loyalty')
@section('heading','Loyalty programme')
@section('intro','Review patient points, transactions and redemptions.')
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="loyalty-summary" aria-label="Loyalty overview">
    <div><span>Patients with balances</span><strong>{{ number_format($summary->patient_count) }}</strong></div>
    <div><span>Available points</span><strong>{{ number_format($summary->total_points) }}</strong></div>
    <div><span>Product discounts</span><strong>{{ data_get($settings,'loyalty.product') ? 'Enabled' : 'Off' }}</strong></div>
    <div><span>Treatment discounts</span><strong>{{ data_get($settings,'loyalty.treatment') ? 'Enabled' : 'Off' }}</strong></div>
</div>
<section class="dashboard-card admin-section loyalty-workspace">
    <div class="dashboard-card-heading loyalty-heading">
        <div><h2>Loyalty records</h2><p>Points are applied when a payment is collected.</p></div>
        @if(!$clinic && auth()->user()->hasPermissionInOrganization('loyalty.manage',$organization->id))
            <button type="button" class="button button-secondary" data-loyalty-settings>Programme settings</button>
        @endif
    </div>
    <nav class="loyalty-tabs" aria-label="Loyalty records">
        <a href="{{ route('loyalty.index', [$organization->slug, 'tab'=>'balances', 'search'=>$search]) }}" @if($tab==='balances') aria-current="page" @endif>Patient balances</a>
        <a href="{{ route('loyalty.index', [$organization->slug, 'tab'=>'activity', 'search'=>$search]) }}" @if($tab==='activity') aria-current="page" @endif>Point activity</a>
        <a href="{{ route('loyalty.index', [$organization->slug, 'tab'=>'redemptions', 'search'=>$search]) }}" @if($tab==='redemptions') aria-current="page" @endif>Redemptions</a>
    </nav>
    <form method="get" action="{{ route('loyalty.index',$organization->slug) }}" class="loyalty-search">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label for="loyalty-search">Search patient name or number</label>
        <input id="loyalty-search" name="search" value="{{ $search }}" maxlength="100" placeholder="Name or patient number">
        <button class="button button-secondary" type="submit">Search</button>
        @if($search !== '')<a href="{{ route('loyalty.index',[$organization->slug,'tab'=>$tab]) }}">Clear</a>@endif
    </form>
    @if($tab==='balances')
        <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Patient</th><th>Patient number</th><th>Available points</th><th>Last updated</th></tr></thead><tbody>
            @forelse($accounts as $account)<tr><td>{{ $account->full_name }}</td><td>{{ $account->patient_number }}</td><td><strong>{{ number_format($account->points) }}</strong></td><td>{{ \Illuminate\Support\Carbon::parse($account->updated_at)->format('d M Y, H:i') }}</td></tr>
            @empty<tr><td colspan="4">{{ $search !== '' ? 'No matching patient balances.' : 'No loyalty balances yet.' }}</td></tr>@endforelse
        </tbody></table></div>{{ $accounts->links() }}
    @elseif($tab==='activity')
        <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Date</th><th>Patient</th><th>Patient number</th><th>Event</th><th>Points</th><th>Reference</th></tr></thead><tbody>
            @forelse($activity as $entry)<tr><td>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d M Y, H:i') }}</td><td>{{ $entry->full_name }}</td><td>{{ $entry->patient_number }}</td><td>{{ str_replace('_',' ',ucfirst($entry->source_type)) }}</td><td class="{{ $entry->points < 0 ? 'loyalty-negative' : 'loyalty-positive' }}">{{ $entry->points > 0 ? '+' : '' }}{{ number_format($entry->points) }}</td><td>{{ $entry->reason }}</td></tr>
            @empty<tr><td colspan="6">No point activity found.</td></tr>@endforelse
        </tbody></table></div>{{ $activity->links() }}
    @else
        <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Date</th><th>Patient</th><th>Patient number</th><th>Points used</th><th>Discount</th><th>Processed by</th><th>Reference</th></tr></thead><tbody>
            @forelse($redemptions as $entry)<tr><td>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d M Y, H:i') }}</td><td>{{ $entry->full_name }}</td><td>{{ $entry->patient_number }}</td><td>{{ number_format($entry->points) }}</td><td>INR {{ number_format($entry->value_paise / 100,2) }}</td><td>{{ $entry->redeemed_by_name ?? 'Former user' }}</td><td>{{ $entry->reason }}</td></tr>
            @empty<tr><td colspan="7">No redemptions found.</td></tr>@endforelse
        </tbody></table></div>{{ $redemptions->links() }}
    @endif
</section>
@if(!$clinic && auth()->user()->hasPermissionInOrganization('loyalty.manage',$organization->id))
<dialog class="desk-dialog loyalty-settings-dialog" id="loyalty-settings-dialog" @if($errors->any() && old('_loyalty_settings')) data-reopen @endif aria-labelledby="loyalty-settings-title">
    <header><h2 id="loyalty-settings-title">Programme settings</h2><button type="button" data-close aria-label="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
    <form class="loyalty-settings-form" method="post" action="{{ route('loyalty.update',$organization->slug) }}">
        @csrf @method('put')<input type="hidden" name="_loyalty_settings" value="1">
        @if($errors->any())<p class="loyalty-settings-error" role="alert">{{ $errors->first() }}</p>@endif
        <label>Points per INR 1<input type="number" name="points_per_100_paise" min="0" max="100" value="{{ old('points_per_100_paise',data_get($settings,'loyalty.points_per_100_paise',1)) }}" required></label>
        <label>Paise per point when redeemed<input type="number" name="redemption_paise_per_point" min="1" max="10000" value="{{ old('redemption_paise_per_point',data_get($settings,'loyalty.redemption_paise_per_point',100)) }}" required></label>
        <label>First eligible date<input type="date" name="starts" value="{{ old('starts',data_get($settings,'loyalty.starts','')) }}"></label>
        <label>Last eligible date<input type="date" name="ends" value="{{ old('ends',data_get($settings,'loyalty.ends','')) }}"></label>
        <label>Maximum discount (basis points)<input type="number" name="cap_bps" min="0" max="10000" value="{{ old('cap_bps',data_get($settings,'loyalty.cap_bps',0)) }}" required><small>100 basis points = 1% of the bill.</small></label>
        <fieldset class="loyalty-setting-options"><legend>Eligible bill types</legend>
            <label><input type="checkbox" name="product" value="1" @checked(old('_loyalty_settings') ? old('product') : data_get($settings,'loyalty.product'))><span>Product sales</span></label>
            <label><input type="checkbox" name="treatment" value="1" @checked(old('_loyalty_settings') ? old('treatment') : data_get($settings,'loyalty.treatment'))><span>Treatments</span></label>
        </fieldset>
        <footer><button type="button" class="button button-secondary" data-close>Cancel</button><button class="button button-primary" type="submit">Save settings</button></footer>
    </form>
</dialog>
@endif
@endsection
