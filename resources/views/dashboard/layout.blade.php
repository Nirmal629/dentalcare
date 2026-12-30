<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0f172a"><title>@yield('title') · {{ $organization->name }}</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="workspace-body dashboard-body">
    @include('partials.icon-library')
    @php
        $dashboardBranding = app(\App\Services\CmsResolver::class)->resolve($organization)['branding'];
        $dashboardNavItems = $navItems ?? [];
        $membership = auth()->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail();
        $workspaceRole = \App\Models\Role::whereKey($membership->pivot->role_id)->where('organization_id', $organization->id)->value('key');
        if ($workspaceRole === 'patient') {
            $dashboardNavItems = [['label' => 'Overview', 'url' => route('patient.home'), 'active' => request()->routeIs('patient.dashboard', 'patient.home')]];
            foreach (['appointments' => 'Appointments', 'consultations' => 'Consultations', 'treatments' => 'Treatment history', 'prescriptions' => 'Prescriptions', 'invoices' => 'Invoices', 'products' => 'Products'] as $section => $label) {
                $dashboardNavItems[] = ['label' => $label, 'url' => route('patient.section', $section), 'active' => request()->routeIs('patient.section') && request()->route('section') === $section];
            }
            $dashboardNavItems[] = ['label' => 'Orders', 'url' => route('patient.orders.index'), 'active' => request()->routeIs('patient.orders.*', 'patient.cart')];
            $dashboardNavItems[] = ['label' => 'Public website', 'url' => route('home')];
        } else {
            $isOrganizationSuperAdmin = auth()->user()->isOrganizationSuperAdmin($organization->id);
            $roleOverviewRoutes = [
                'doctor' => ['doctor.home', 'doctor.dashboard'],
                'front-desk' => ['frontdesk.dashboard', 'frontdesk.home'],
                'lead-executive' => ['lead.dashboard', 'lead.home'],
                'seo-executive' => ['seo.dashboard', 'seo.home'],
                'chartered-accountant' => ['accountant.dashboard', 'accountant.home'],
            ][$workspaceRole] ?? [];
            $overviewUrl = $isOrganizationSuperAdmin ? route('superadmin.dashboard') : ($roleOverviewRoutes ? route($roleOverviewRoutes[0]) : route('organization.dashboard', $organization->slug));
            $overviewActive = request()->routeIs('organization.dashboard', ...($isOrganizationSuperAdmin ? ['superadmin.dashboard', 'superadmin.home'] : $roleOverviewRoutes));
            $dashboardNavItems = [['label' => 'Overview', 'url' => $overviewUrl, 'active' => $overviewActive]];
            if ($workspaceRole === 'doctor') {
                $dashboardNavItems[] = ['label' => 'Waiting patients', 'url' => route('doctor.waiting'), 'active' => request()->routeIs('doctor.waiting')];
            }
            foreach ([
                ['permission' => 'clinics.manage', 'label' => 'Clinics', 'route' => 'organization.clinics.index', 'active' => 'organization.clinics.*', 'children' => [['label' => 'All clinics', 'route' => 'organization.clinics.index', 'active' => 'organization.clinics.*']]],
                ['permission' => 'users.manage', 'label' => 'Users & roles', 'route' => 'organization.access.index', 'active' => 'organization.access.index'],
                ['permission' => 'appointments.view', 'label' => 'Appointment requests', 'route' => 'organization.appointments.index', 'active' => 'organization.appointments.*'],
                ['permission' => 'patients.view', 'label' => 'Patients', 'route' => 'organization.patients.index', 'active' => 'organization.patients.*'],
                ['permission' => 'products.view', 'label' => 'Products', 'route' => 'organization.products.index', 'active' => 'organization.products.*'],
                ['permission' => 'loyalty.view', 'label' => 'Loyalty', 'route' => 'loyalty.index', 'active' => 'loyalty.*'],
                ['permission' => 'messages.view', 'label' => 'Messages', 'route' => 'messages.index', 'active' => 'messages.*'],
                ['permission' => 'seo.view', 'label' => 'SEO pipeline', 'route' => 'seo.pipeline.index', 'active' => 'seo.pipeline.*'],
                ['permission' => 'editorial.view', 'label' => 'Editorial', 'route' => 'organization.editorial.index', 'active' => 'organization.editorial.*'],
                ['permission' => 'leads.view', 'label' => 'Lead queue', 'route' => 'organization.leads.index', 'active' => 'organization.leads.*'],
                ['permission' => 'audit.view', 'label' => 'Security activity', 'route' => 'organization.access.audit', 'active' => 'organization.access.audit'],
                ['permission' => 'integrations.manage', 'label' => 'Integrations', 'route' => 'organization.integrations.index', 'active' => 'organization.integrations.*'],
                ['permission' => 'clinics.manage', 'label' => 'CMS', 'route' => 'organization.content.index', 'active' => 'organization.content.*'],
                ['permission' => 'clinics.manage', 'label' => 'Reviews', 'route' => 'organization.reviews.index', 'active' => 'organization.reviews.*'],
            ] as $item) {
                if (($item['route'] !== 'organization.integrations.index' || $isOrganizationSuperAdmin) && auth()->user()->hasPermissionInOrganization($item['permission'], $organization->id)) {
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
    @php
        $groups = collect($dashboardNavItems)->unique('url')->groupBy(fn ($item) => match ($item['label']) {
            'Products', 'Payments', 'Loyalty' => 'Products & billing',
            'Messages', 'SEO pipeline', 'Lead queue' => 'Outreach',
            'Clinics', 'Users & roles', 'Security activity', 'Integrations', 'Public website', 'CMS', 'Publishing', 'Editorial' => 'Administration',
            default => 'Operations',
        });
    @endphp
    <aside class="clinic-rail dashboard-sidebar-panel">
        <a class="clinic-brand" href="{{ route('home') }}">
            @if (!empty($dashboardBranding['logo']))
                <img src="{{ asset($dashboardBranding['logo']) }}" alt="{{ $organization->name }}" style="display:block;width:100%;max-height:60px;object-fit:contain">
            @else
                <b>{{ mb_strtoupper(mb_substr($organization->name,0,2)) }}</b>
                <span>{{ $organization->name }}<small>Dental workspace</small></span>
            @endif
        </a>
        <nav aria-label="Dashboard navigation">
            @foreach(['Operations','Outreach','Products & billing','Administration'] as $group)
                @if($groups->has($group))
                    <h2>{{ $group }}</h2>
                    @foreach($groups[$group] as $item)
                        <a href="{{ $item['url'] }}" @if(!empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @foreach($item['children'] ?? [] as $child)
                            @if(!$groups->flatten(1)->contains('url', $child['url']))
                                <a class="clinic-child" href="{{ $child['url'] }}" @if(!empty($child['active'])) aria-current="page" @endif>{{ $child['label'] }}</a>
                            @endif
                        @endforeach
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="clinic-user">
            <b>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</b>
            <a href="{{ route('mfa.show') }}">{{ auth()->user()->name }}<small>Account security</small></a>
            <form method="post" action="{{ route('logout') }}">@csrf<button title="Sign out" aria-label="Sign out">&#x21AA;</button></form>
        </div>
    </aside>
    <div class="clinic-shell">
        <header class="clinic-header">
            <div><h1>@yield('heading')</h1><small>@yield('intro', $organization->name)</small></div>
            @hasSection('actions')
                @yield('actions')
            @else
                <time datetime="{{ now()->toDateString() }}">{{ now()->format('D, d M Y') }}</time>
            @endif
        </header>
        <nav class="clinic-subnav" aria-label="Workspace shortcuts">
            @foreach(collect($dashboardNavItems)->filter(fn($item) => !empty($item['url']))->take(6) as $item)
                <a href="{{ $item['url'] }}" @if(!empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <main class="dashboard-main">@yield('content')</main>
    </div>
</body>
</html>
