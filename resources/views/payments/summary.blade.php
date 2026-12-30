@extends('dashboard.layout')
@section('heading','Daily finance report')
@section('title','Finance')
@section('content')
<section class="dashboard-card admin-section">
<form method="get"><label>Reporting date <input type="date" name="date" value="{{ $day->toDateString() }}"></label> <button>Apply</button></form>
<p>Net receipts INR {{ number_format($net/100,2) }} · Product tax after credits INR {{ number_format($tax/100,2) }}</p>
<p>Visit receipts INR {{ number_format($visitTotal/100,2) }} ? Product receipts INR {{ number_format($saleTotal/100,2) }} ? Credits INR {{ number_format($creditTotal/100,2) }} ? Net discounts INR {{ number_format($discounts/100,2) }}</p>
@if(auth()->user()->hasPermissionInOrganization('payments.export',$organization->id))
<form action="{{ route('finance.export',$organization->slug) }}"><label>From <input type="date" name="from" required value="{{ $day->startOfMonth()->toDateString() }}"></label><label>Through <input type="date" name="to" required value="{{ $day->toDateString() }}"></label><button>Download consolidated CSV</button></form>
@endif
<h2>Recorded closings</h2>
@forelse($closed as $entry)<p>Clinic #{{ $entry->clinic_id }} · INR {{ number_format($entry->combined_paise/100,2) }}</p>@empty<p>No closing recorded for this date.</p>@endforelse
<h2>Provider shares</h2>
@forelse($shares as $entry)<p>{{ $doctors->get($entry->provider_user_id)?->name ?? 'Provider #'.$entry->provider_user_id }} · Provider INR {{ number_format($entry->share/100,2) }} · Clinic INR {{ number_format(($entry->gross-$entry->share)/100,2) }}</p>@empty<p>No receipts with a configured split on this date.</p>@endforelse
@if(!$clinic && auth()->user()->isOrganizationSuperAdmin($organization->id))
<button type="button" onclick="this.nextElementSibling.showModal()">Configure rates</button>
<dialog class="desk-dialog"><form method="post" action="{{ route('finance.rates',$organization->slug) }}">@csrf @method('put')
<label>Provider<select name="doctor"><option value="">Tax only</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}">{{ $doctor->name }}</option>@endforeach</select></label>
<label>Provider share in basis points (100 = 1%)<input type="number" min="0" max="10000" name="provider_rate"></label>
<label>Organization product tax in basis points<input required type="number" min="0" max="2800" name="product_tax" value="{{ data_get($organization->settings,'billing.product_tax_rate_bps',0) }}"></label>
<button type="button" onclick="this.closest('dialog').close()">Cancel</button><button>Save future rates</button></form></dialog>
@endif
</section>
@endsection
