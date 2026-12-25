@extends('dashboard.layout')
@section('title','Products')
@section('heading','Product catalogue')
@section('actions')
    @if($canManage)<button class="desk-primary" data-open-product="new">+ New product</button><button class="button button-secondary" type="button" data-open-purchase>+ Record purchase</button><button class="button button-secondary" type="button" data-open-count>+ Stock count</button><button class="button button-secondary" type="button" data-open-wastage>+ Wastage</button>@else<span>View only</span>@endif
@endsection
@section('content')
<section class="catalogue">
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <nav aria-label="Product availability">
        @foreach(['' => 'All products', '1' => 'Available', '0' => 'Unavailable'] as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['availability' => $key, 'page' => 1]) }}"
               @if((string)request('availability') === (string)$key) aria-current="page" @endif>
                {{ $label }} ({{ match((string)$key) {'1' => $visible, '0' => $total-$visible, default => $total} }})
            </a>
        @endforeach
    </nav>
    <form class="desk-filters" method="get">
        <input type="hidden" name="availability" value="{{ request('availability') }}">
        <select name="stock" aria-label="Stock filter"><option value="">All stock</option><option value="low" @selected(request('stock')==='low')>Low stock</option></select>
        <input type="search" name="q" value="{{ request('q') }}" maxlength="160" aria-label="Search products" placeholder="Search product / SKU…">
        <select name="per_page" aria-label="Rows per page">
            @foreach([20,50,100] as $size)<option value="{{ $size }}" @selected(request('per_page',20)==$size)>{{ $size }} rows</option>@endforeach
        </select>
        <button class="desk-primary">Apply</button>
        <a href="{{ route('organization.products.index',$organization->slug) }}">Reset</a>
    </form>
    <div class="desk-scroll">
        <table>
            <thead><tr><th>Product</th><th>Description</th><th>Price</th><th>Stock</th><th>Updated</th><th>Availability</th>@if($canManage)<th>Actions</th>@endif</tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><small>{{ $product->sku }}</small></td>
                    <td>{{ $product->description ?: '—' }}</td>
                    <td><strong>INR {{ intdiv($product->price_paise,100) }}.{{ sprintf('%02d',$product->price_paise%100) }}</strong></td>
                    <td><strong>{{ $product->stock_quantity }}</strong><small>{{ $product->stock_quantity <= $product->low_stock_threshold ? 'Low stock' : 'In stock' }}</small></td>
                    <td>{{ $product->updated_at->format('d M Y') }}</td>
                    <td><span class="stock-tag {{ $product->is_available ? '' : 'offline' }}">{{ $product->is_available ? 'Available' : 'Unavailable' }}</span></td>
                    @if($canManage)<td><button data-open-product="{{ $product->id }}" aria-label="Edit {{ $product->name }}">Edit</button><button type="button" data-open-stock="{{ $product->id }}">Adjust stock</button><dialog class="desk-dialog" id="stock-{{ $product->id }}"><form method="post" action="{{ route('organization.products.stock',[$organization->slug,$product->id]) }}"><header><strong>Adjust stock: {{ $product->name }}</strong><button type="button" data-close>&times;</button></header><div><label>Quantity change<input type="number" name="quantity_delta" step="1" placeholder="+/- quantity" required></label><label>Reason<input name="reason" maxlength="80" placeholder="Purchase, wastage, correction" required></label></div><footer><button type="button" data-close>Cancel</button><button class="desk-primary">Save adjustment</button></footer>@csrf</form></dialog></td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ $canManage ? 7 : 6 }}">No products match your filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <footer>Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} {{ $products->links('pagination::simple-default') }}</footer>
</section>
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><h2>Recent stock movements</h2><span>Latest 25 changes</span></div><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Product</th><th>Change</th><th>Reason</th><th>Recorded</th></tr></thead><tbody>@forelse($movements as $movement)<tr><td>{{ $movement->product_name }} <small>{{ $movement->sku }}</small></td><td class="{{ $movement->quantity_delta < 0 ? 'text-danger' : 'text-success' }}">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</td><td>{{ $movement->reason }}</td><td>{{ CarbonCarbon::parse($movement->created_at)->format('d M Y H:i') }}</td></tr>@empty<tr><td colspan="4">No stock movements recorded.</td></tr>@endforelse</tbody></table></div></section>
@if($canManage && $pendingCounts->isNotEmpty())<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><h2>Pending stock counts</h2><span>Approval required</span></div><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Product</th><th>System</th><th>Counted</th><th>Variance</th><th>Action</th></tr></thead><tbody>@foreach($pendingCounts as $count)<tr><td>{{ $count->product_name }}</td><td>{{ $count->system_quantity }}</td><td>{{ $count->counted_quantity }}</td><td>{{ $count->counted_quantity - $count->system_quantity }}</td><td><form method="post" action="{{ route('organization.products.count.approve',[$organization->slug,$count->id]) }}">@csrf<button class="button button-primary button-small">Approve variance</button></form></td></tr>@endforeach</tbody></table></div></section>@endif
@if($canManage)
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><h2>Suppliers</h2><span>{{ $suppliers->count() }} registered</span></div><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Supplier</th><th>Phone</th><th>Email</th><th>Status</th></tr></thead><tbody>@forelse($suppliers as $supplier)<tr><td>{{ $supplier->name }}</td><td>{{ $supplier->phone ?: '—' }}</td><td>{{ $supplier->email ?: '—' }}</td><td>{{ $supplier->is_active ? 'Active' : 'Inactive' }}</td></tr>@empty<tr><td colspan="4">No suppliers registered yet.</td></tr>@endforelse</tbody></table></div></section>
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><h2>Purchase history</h2><span>Latest 25 receipts</span></div><div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Date</th><th>Supplier</th><th>Product</th><th>Quantity</th><th>Total</th></tr></thead><tbody>@forelse($purchases as $purchase)<tr><td>{{ \Carbon\Carbon::parse($purchase->created_at)->format('d M Y H:i') }}</td><td>{{ $purchase->supplier_name }}</td><td>{{ $purchase->product_name }}</td><td>{{ $purchase->quantity }}</td><td>INR {{ number_format($purchase->total_paise / 100, 2) }}</td></tr>@empty<tr><td colspan="5">No purchase receipts recorded.</td></tr>@endforelse</tbody></table></div></section>
<dialog class="desk-dialog" id="count-dialog"><form method="post" action="{{ route('organization.products.count',$organization->slug) }}"><header><strong>Submit stock count</strong><button type="button" data-close>&times;</button></header><div><label>Product<select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} (system: {{ $product->stock_quantity }})</option>@endforeach</select></label><label>Counted quantity<input type="number" name="counted_quantity" min="0" required></label></div><footer><button type="button" data-close>Cancel</button><button class="desk-primary">Submit count</button></footer>@csrf</form></dialog>
<dialog class="desk-dialog" id="wastage-dialog"><form method="post" action="{{ route('organization.products.wastage',$organization->slug) }}"><header><strong>Record wastage</strong><button type="button" data-close>&times;</button></header><div><label>Product<select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} (stock: {{ $product->stock_quantity }})</option>@endforeach</select></label><label>Quantity<input type="number" name="quantity" min="1" required></label><label>Reason<input name="reason" maxlength="200" required placeholder="Expired, damaged, spilled…"></label></div><footer><button type="button" data-close>Cancel</button><button class="desk-primary">Record wastage</button></footer>@csrf</form></dialog>
<dialog class="desk-dialog" id="purchase-dialog"><form method="post" action="{{ route('organization.products.purchase',$organization->slug) }}"><header><strong>Record purchase receipt</strong><button type="button" data-close>&times;</button></header><div><label>Supplier<input name="supplier" maxlength="160" required placeholder="Supplier name"></label><label>Product<select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>@endforeach</select></label><label>Quantity<input type="number" name="quantity" min="1" max="100000" required></label><label>Unit cost (INR)<input type="number" name="unit_cost" min="0.01" step="0.01" required></label></div><footer><button type="button" data-close>Cancel</button><button class="desk-primary">Record purchase</button></footer>@csrf</form></dialog>
    @foreach(collect($products->items())->prepend(null) as $entry)
        @php
            $key = $entry?->id ?? 'new';
            $retry = $errors->any() && (string)old('editor') === (string)$key;
            $price = $entry ? sprintf('%d.%02d',intdiv($entry->price_paise,100),$entry->price_paise%100) : '';
            $available = $retry ? old('is_available') : ($entry?->is_available ?? true);
        @endphp
        <dialog class="desk-dialog" id="product-{{ $key }}" aria-labelledby="title-{{ $key }}" @if($retry) data-reopen @endif>
            <form method="post" action="{{ $entry ? route('organization.products.update',[$organization->slug,$key]) : route('organization.products.store',$organization->slug) }}">
                @csrf
                @if($entry) @method('put') @endif
                <input type="hidden" name="editor" value="{{ $key }}">
                <header><strong id="title-{{ $key }}">{{ $entry ? 'Edit product' : 'New product' }}</strong><button type="button" data-close aria-label="Close">&times;</button></header>
                <div>
                    @if($retry)<p role="alert">{{ $errors->first() }}</p>@endif
                    <label>Product name<input autofocus name="name" required maxlength="160" value="{{ $retry ? old('name') : $entry?->name }}"></label>
                    <label>SKU<input name="sku" maxlength="40" required value="{{ $retry ? old('sku') : $entry?->sku }}"></label>
                    <label>Price (INR)<input type="number" name="price" min="0.01" step="0.01" required value="{{ $retry ? old('price') : $price }}"></label>
                    <label>Availability<select name="is_available"><option value="1" @selected($available)>Available</option><option value="0" @selected(!$available)>Unavailable</option></select></label>
                    <label>Description<textarea name="description" maxlength="2000" rows="4">{{ $retry ? old('description') : $entry?->description }}</textarea></label>
                </div>
                <footer><button type="button" data-close>Cancel</button><button class="desk-primary">{{ $entry ? 'Save changes' : 'Add product' }}</button></footer>
            </form>
        </dialog>
    @endforeach
@endif
@endsection
