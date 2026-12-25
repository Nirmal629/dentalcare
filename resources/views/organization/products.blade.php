@extends('dashboard.layout')
@section('title', 'Products')
@section('heading', 'Product catalogue')
@section('intro', 'Manage products, prices and availability for this organization.')
@section('content')
@if(session('status'))<p class="workspace-success" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="workspace-error" role="alert">{{ $errors->first() }}</p>@endif
@if($canManage)
<section class="dashboard-card admin-section">
    <h2>Add product</h2>
    <form class="workspace-form" method="post" action="{{ route('organization.products.store', $organization->slug) }}">
        @csrf
        <label>SKU <input name="sku" maxlength="40" required value="{{ old('sku') }}"></label>
        <label>Name <input name="name" maxlength="160" required value="{{ old('name') }}"></label>
        <label>Description <textarea name="description" maxlength="2000">{{ old('description') }}</textarea></label>
        <label>Price in INR <input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required value="{{ old('price') }}"></label>
        <label>Availability <select name="is_available"><option value="0">Unavailable</option><option value="1">Available</option></select></label>
        <button class="button button-primary button-small">Add product</button>
    </form>
</section>
@endif
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><h2>Catalogue</h2><span class="admin-count">{{ $products->total() }} products</span></div>
    @forelse($products as $product)
        <details>
            <summary>{{ $product->name }} · {{ $product->sku }} · INR {{ intdiv($product->price_paise,100) }}.{{ sprintf('%02d',$product->price_paise%100) }} · {{ $product->is_available ? 'Available' : 'Unavailable' }}</summary>
            @if($canManage)
            <form class="workspace-form" method="post" action="{{ route('organization.products.update', [$organization->slug, $product->id]) }}">
                @csrf @method('put')
                <label>SKU <input name="sku" maxlength="40" required value="{{ $product->sku }}"></label>
                <label>Name <input name="name" maxlength="160" required value="{{ $product->name }}"></label>
                <label>Description <textarea name="description" maxlength="2000">{{ $product->description }}</textarea></label>
                <label>Price in INR <input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required value="{{ intdiv($product->price_paise,100) }}.{{ sprintf('%02d',$product->price_paise%100) }}"></label>
                <label>Availability <select name="is_available"><option value="0" @selected(!$product->is_available)>Unavailable</option><option value="1" @selected($product->is_available)>Available</option></select></label>
                <button class="button button-secondary button-small">Save product</button>
            </form>
            @else<p>{{ $product->description }}</p>@endif
        </details>
    @empty<p>No products configured.</p>@endforelse
    {{ $products->links() }}
</section>
@endsection
