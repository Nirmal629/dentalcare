@if(auth()->user()->hasPermissionInOrganization('loyalty.manage',$organization->id) && \App\Services\BillDiscount::eligible($organization,$kind))
<div data-bill-discount data-rate="{{ data_get($organization->settings,'loyalty.redemption_paise_per_point') }}" data-tax="{{ $kind==='product' ? data_get($organization->settings,'billing.product_tax_rate_bps',0) : 0 }}">
<label>Points to redeem ({{ data_get($organization->settings,'loyalty.redemption_paise_per_point') }} paise each)<input type="number" min="0" name="discount_points"></label>
<label>Cash after discount and tax (INR, two decimals, required for discounts)<input name="cash_inr" inputmode="decimal"></label>
<output aria-live="polite"></output></div>
@endif
