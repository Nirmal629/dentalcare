@extends('layouts.site')
@section('content')
<section class="container" style="padding-block:5rem">
    <p class="eyebrow">Dental care essentials</p>
    <h1>Our Products</h1>
    <p>Explore products currently available from {{ $organization?->name ?? 'our clinic' }}. Contact the clinic to confirm stock and arrange collection.</p>
    @if($products->isEmpty())
        <div class="dashboard-card" style="padding:2rem"><h2>Catalogue coming soon</h2><p>Contact us for product availability.</p><a class="button button-primary" href="{{ route('contact') }}">Contact the clinic</a></div>
    @else
        <div class="public-product-grid">
            @foreach($products as $product)
            <article class="public-product-card">
                <span class="eyebrow">{{ $product->sku }}</span>
                <h2>{{ $product->name }}</h2>
                @if($product->description)<p>{{ $product->description }}</p>@endif
                <strong>INR {{ intdiv($product->price_paise,100) }}.{{ sprintf('%02d',$product->price_paise%100) }}</strong>
                @auth
                    @if($organization && auth()->user()->activeOrganizations()->whereKey($organization->id)->whereIn('organization_user.role_id', \App\Models\Role::whereOrganizationId($organization->id)->where('key','patient')->select('id'))->exists())
                        <a href="{{ route('patient.cart') }}">Open shopping cart</a>
                    @else
                        <a href="{{ route('contact') }}">Ask about this product</a>
                    @endif
                @else
                    <a href="{{ route('patient.cart') }}">Log in to purchase</a>
                @endauth
            </article>
            @endforeach
        </div>
        {{ $products->links() }}
    @endif
</section>
@endsection
