@extends('layouts.site')
@section('content')
@php($productCopy = data_get($siteCopy, 'products'))
<section class="container" style="padding-block:5rem">
    <p class="eyebrow">{{ $page['hero_eyebrow'] ?? data_get($productCopy, 'eyebrow') }}</p>
    <h1>{{ $page['hero_title'] }}</h1>
    <p>{{ $page['hero_description'] }}</p>
    @if($products->isEmpty())
        <div class="dashboard-card" style="padding:2rem"><h2>{{ data_get($productCopy, 'empty_title') }}</h2><p>{{ data_get($productCopy, 'empty_description') }}</p><a class="button button-primary" href="{{ route('contact') }}">{{ data_get($productCopy, 'contact') }}</a></div>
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
                        <a href="{{ route('patient.cart') }}">{{ data_get($productCopy, 'cart') }}</a>
                    @else
                        <a href="{{ route('contact') }}">{{ data_get($productCopy, 'ask') }}</a>
                    @endif
                @else
                    <a href="{{ route('patient.login') }}">{{ data_get($productCopy, 'login') }}</a>
                @endauth
            </article>
            @endforeach
        </div>
        {{ $products->links() }}
    @endif
</section>
@endsection
