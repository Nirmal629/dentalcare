@php
    $logoOrganization = $organization ?? \App\Models\Organization::forWebsite(request()->getHost());
    $logoBranding = app(\App\Services\CmsResolver::class)->resolve($logoOrganization)['branding'];
@endphp
<a class="workspace-brand" href="{{ route('home') }}">
    @if (!empty($logoBranding['logo']))
        <img src="{{ asset($logoBranding['logo']) }}" alt="{{ $logoOrganization->name }}">
    @else
        <span>{{ $logoOrganization?->name }}</span>
    @endif
</a>
