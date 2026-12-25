<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#092e2c"><title>@yield('title') · {{ $organization->name }}</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="workspace-body dashboard-body">
    @include('partials.icon-library')
    @php
        $dashboardNavItems = $navItems ?? [];
        if (empty($dashboardNavItems)) {
            $isOrganizationSuperAdmin = auth()->user()->isOrganizationSuperAdmin($organization->id);
            $overviewUrl = $isOrganizationSuperAdmin ? route('superadmin.dashboard') : route('organization.dashboard', $organization->slug);
            $overviewActive = $isOrganizationSuperAdmin
                ? request()->routeIs('superadmin.dashboard', 'organization.dashboard')
                : request()->routeIs('organization.dashboard');
            $dashboardNavItems = [['label' => 'Overview', 'url' => $overviewUrl, 'active' => $overviewActive]];
            foreach ([
                ['permission' => 'clinics.manage', 'label' => 'Clinics', 'route' => 'organization.clinics.index', 'active' => 'organization.clinics.*', 'children' => [['label' => 'All clinics', 'route' => 'organization.clinics.index', 'active' => 'organization.clinics.*']]],
                ['permission' => 'users.manage', 'label' => 'Users & roles', 'route' => 'organization.access.index', 'active' => 'organization.access.index', 'children' => [['label' => 'Users & roles', 'route' => 'organization.access.index', 'active' => 'organization.access.index'], ['label' => 'Security activity', 'route' => 'organization.access.audit', 'active' => 'organization.access.audit']]],
                ['permission' => 'appointments.view', 'label' => 'Appointment requests', 'route' => 'organization.appointments.index', 'active' => 'organization.appointments.*'],
                ['permission' => 'patients.view', 'label' => 'Patients', 'route' => 'organization.patients.index', 'active' => 'organization.patients.*'],
                ['permission' => 'products.view', 'label' => 'Products', 'route' => 'organization.products.index', 'active' => 'organization.products.*'],
                ['permission' => 'loyalty.view', 'label' => 'Loyalty', 'route' => 'loyalty.index', 'active' => 'loyalty.*'],
                ['permission' => 'messages.view', 'label' => 'Messages', 'route' => 'messages.index', 'active' => 'messages.*'],
                ['permission' => 'seo.view', 'label' => 'SEO pipeline', 'route' => 'seo.pipeline.index', 'active' => 'seo.pipeline.*'],
                ['permission' => 'leads.view', 'label' => 'Lead queue', 'route' => 'organization.leads.index', 'active' => 'organization.leads.*'],
                ['permission' => 'audit.view', 'label' => 'Security activity', 'route' => 'organization.access.audit', 'active' => 'organization.access.audit'],
            ] as $item) {
                if (auth()->user()->hasPermissionInOrganization($item['permission'], $organization->id)) {
                    $children = collect($item['children'] ?? [])->map(fn ($child) => ['label' => $child['label'], 'url' => route($child['route'], $organization->slug), 'active' => request()->routeIs($child['active'])])->all();
                    $dashboardNavItems[] = ['label' => $item['label'], 'url' => route($item['route'], $organization->slug), 'active' => request()->routeIs($item['active']) || collect($children)->contains(fn ($child) => $child['active']), 'children' => $children];
                }
            }
            $dashboardNavItems[] = ['label' => 'Public website', 'url' => route('home')];
        }
        if (auth()->user()->hasPermissionInOrganization('payments.view', $organization->id)) {
            $dashboardNavItems[] = ['label' => 'Payments', 'url' => route('payments.index', $organization->slug), 'active' => request()->routeIs('payments.*'), 'children' => [['label' => 'Cash receipts', 'url' => route('payments.index', $organization->slug), 'active' => request()->routeIs('payments.index')], ['label' => 'Product sales', 'url' => route('product-invoices.index', $organization->slug), 'active' => request()->routeIs('product-invoices.*')]]];
        }
    @endphp
    <aside class="dashboard-sidebar">
        <a class="dashboard-brand" href="{{ route('home') }}"><img src="{{ asset('images/endocare-logo.svg') }}" alt="Endocare Dental"></a>
        <div class="dashboard-org"><span>WORKSPACE</span><strong>{{ $organization->name }}</strong></div>
        <nav aria-label="Dashboard navigation">@foreach($dashboardNavItems as $item)<div class="dashboard-nav-group"><a href="{{ $item['url'] }}" @if(!empty($item['active'])) aria-current="page" @endif><span class="dashboard-nav-mark"></span>{{ $item['label'] }}@if(!empty($item['children']))<span aria-hidden="true">⌄</span>@endif</a>@if(!empty($item['children']))<div class="dashboard-nav-children">@foreach($item['children'] as $child)<a href="{{ $child['url'] }}" @if(!empty($child['active'])) aria-current="page" @endif>{{ $child['label'] }}</a>@endforeach</div>@endif</div>@endforeach</nav>
        <div class="dashboard-sidebar-bottom"><span>Signed in as</span><strong>{{ auth()->user()->name }}</strong><form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form></div>
    </aside>
    <div class="dashboard-main-wrap">
        <header class="dashboard-topbar"><div class="dashboard-topbar-context"><span>@yield('title')</span><small>{{ $organization->name }}</small></div><div class="dashboard-topbar-actions"><a href="{{ route('mfa.show') }}">Account security</a><a href="{{ route('home') }}">View patient website <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a><form class="dashboard-mobile-logout" method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form></div></header>
        <main class="dashboard-main"><div class="dashboard-welcome"><div><p class="eyebrow">{{ $organization->name }}</p><h1>@yield('heading')</h1><p>@yield('intro')</p></div><span class="dashboard-date">{{ now()->format('l, d M Y') }}</span></div>@yield('content')</main>
    </div>
</body>
</html>
