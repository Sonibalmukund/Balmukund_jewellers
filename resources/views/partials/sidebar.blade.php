@php
    $customerPortal = auth()->user()->role === 'customer';

    $customerNavigation = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'customer.dashboard', 'active' => 'customer.dashboard'],
        ['label' => 'My Invoices', 'icon' => 'invoice', 'route' => 'customer.invoices.index', 'active' => 'customer.invoices.*'],
        ['label' => 'Payment History', 'icon' => 'payments', 'route' => 'customer.payments.index', 'active' => 'customer.payments.*'],
        ['label' => 'Jewellery Gallery', 'icon' => 'gallery', 'route' => 'customer.gallery.index', 'active' => 'customer.gallery.*'],
    ];

    $mainNavigation = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['label' => 'Create Bill', 'icon' => 'receipt', 'route' => 'admin.invoices.create', 'active' => ['admin.invoices.create', 'admin.invoices.store']],
        ['label' => 'Past Bills', 'icon' => 'history', 'route' => 'admin.invoices.index', 'active' => ['admin.invoices.index', 'admin.invoices.show', 'admin.invoices.print', 'admin.invoices.pdf']],
        ['label' => 'Customers', 'icon' => 'users', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*'],
        ['label' => 'Customer Orders', 'icon' => 'receipt', 'route' => 'admin.customer-orders.index', 'active' => 'admin.customer-orders.*'],
        ['label' => 'Pending Payments', 'icon' => 'wallet', 'route' => 'admin.payments.pending', 'active' => ['admin.payments.pending', 'admin.payments.create', 'admin.payments.store']],
        ['label' => 'Repairs', 'icon' => 'settings', 'route' => 'admin.repairs.index', 'active' => 'admin.repairs.*'],
        ['label' => 'Karigar Work', 'icon' => 'settings', 'route' => 'admin.karigar-jobs.index', 'active' => 'admin.karigar-jobs.*'],
    ];

    $navigationGroups = [
        [
            'label' => 'Stock & Vendors',
            'icon' => 'wallet',
            'items' => [
                ['label' => 'Item Master', 'icon' => 'diamond', 'route' => 'admin.items.index', 'active' => 'admin.items.*'],
                ['label' => 'Vendors', 'icon' => 'users', 'route' => 'admin.vendors.index', 'active' => 'admin.vendors.*'],
                ['label' => 'Purchases & Stock', 'icon' => 'wallet', 'route' => 'admin.purchases.index', 'active' => ['admin.purchases.*', 'admin.vendor-payments.*']],
                ['label' => 'Vendor Bill Files', 'icon' => 'folder', 'route' => 'admin.vendor-bills.index', 'active' => 'admin.vendor-bills.*'],
                ['label' => 'Daily Metal Rates', 'icon' => 'rupee', 'route' => 'admin.metal-rates.index', 'active' => 'admin.metal-rates.*'],
            ],
        ],
        [
            'label' => 'Records & Masters',
            'icon' => 'folder',
            'items' => [
                ['label' => 'Payment History', 'icon' => 'payments', 'route' => 'admin.payments.index', 'active' => ['admin.payments.index', 'admin.payments.show', 'admin.payments.print', 'admin.payments.pdf', 'admin.payments.allocate', 'admin.payments.reverse']],
                ['label' => 'Karigar Master', 'icon' => 'users', 'route' => 'admin.karigars.index', 'active' => 'admin.karigars.*'],
                ['label' => 'Jewellery Gallery', 'icon' => 'gallery', 'route' => 'admin.gallery.index', 'active' => 'admin.gallery.*'],
            ],
        ],
        [
            'label' => 'Reports & Setup',
            'icon' => 'chart',
            'items' => [
                ['label' => 'Reports', 'icon' => 'chart', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*'],
                ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*'],
            ],
        ],
    ];

    $homeRoute = $customerPortal ? 'customer.dashboard' : 'admin.dashboard';
    $visibleNavigation = $customerPortal ? $customerNavigation : $mainNavigation;
@endphp

<aside class="app-sidebar" id="appSidebar" aria-label="Primary navigation">
    <div class="sidebar-brand">
        <a href="{{ route($homeRoute) }}" class="brand-link" aria-label="Balmukund Jewellers dashboard">
            <img class="sidebar-brand-logo" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="">
            <span class="brand-copy">
                <strong>Balmukund</strong>
                <small>Jewellers</small>
            </span>
        </a>
        <button class="sidebar-collapse d-none d-lg-inline-flex" id="sidebarCollapse" type="button"
                aria-label="Collapse sidebar" aria-controls="appSidebar" aria-expanded="true">
            <x-ui.icon name="collapse" />
        </button>
    </div>

    <nav class="sidebar-nav">
        <span class="sidebar-section-label">{{ $customerPortal ? 'Customer portal' : 'Main menu' }}</span>
        <ul class="nav flex-column gap-1">
            @foreach ($visibleNavigation as $item)
                @php
                    $available = Route::has($item['route']);
                    $activePatterns = (array) ($item['active'] ?? $item['route']);
                    $active = $available && request()->routeIs(...$activePatterns);
                @endphp
                <li class="nav-item">
                    @if ($available)
                        <a href="{{ route($item['route']) }}" class="sidebar-link {{ $active ? 'active' : '' }}"
                           title="{{ $item['label'] }}" @if($active) aria-current="page" @endif>
                            <x-ui.icon :name="$item['icon']" />
                            <span class="sidebar-link-label">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span class="sidebar-link is-pending" title="{{ $item['label'] }} - coming soon" aria-disabled="true">
                            <x-ui.icon :name="$item['icon']" />
                            <span class="sidebar-link-label">{{ $item['label'] }}</span>
                            <span class="phase-dot" aria-hidden="true"></span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>

        @unless ($customerPortal)
            <span class="sidebar-section-label sidebar-more-label">More tools</span>
            <div class="sidebar-nav-groups">
                @foreach ($navigationGroups as $group)
                    @php
                        $groupActive = collect($group['items'])->contains(function ($item) {
                            return Route::has($item['route'])
                                && request()->routeIs(...(array) ($item['active'] ?? $item['route']));
                        });
                    @endphp
                    <details class="sidebar-nav-group" @if($groupActive) open @endif>
                        <summary class="sidebar-group-toggle {{ $groupActive ? 'active' : '' }}" title="{{ $group['label'] }}">
                            <x-ui.icon :name="$group['icon']" />
                            <span class="sidebar-link-label">{{ $group['label'] }}</span>
                            <span class="sidebar-group-chevron" aria-hidden="true">›</span>
                        </summary>
                        <ul class="sidebar-group-items nav flex-column gap-1">
                            @foreach ($group['items'] as $item)
                                @php
                                    $available = Route::has($item['route']);
                                    $activePatterns = (array) ($item['active'] ?? $item['route']);
                                    $active = $available && request()->routeIs(...$activePatterns);
                                @endphp
                                <li class="nav-item">
                                    @if ($available)
                                        <a href="{{ route($item['route']) }}" class="sidebar-link {{ $active ? 'active' : '' }}"
                                           title="{{ $item['label'] }}" @if($active) aria-current="page" @endif>
                                            <x-ui.icon :name="$item['icon']" />
                                            <span class="sidebar-link-label">{{ $item['label'] }}</span>
                                        </a>
                                    @else
                                        <span class="sidebar-link is-pending" title="{{ $item['label'] }} - coming soon" aria-disabled="true">
                                            <x-ui.icon :name="$item['icon']" />
                                            <span class="sidebar-link-label">{{ $item['label'] }}</span>
                                            <span class="phase-dot" aria-hidden="true"></span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
        @endunless
    </nav>

    <div class="sidebar-peacock" aria-hidden="true">
        <img src="{{ asset('images/peacock-feather-gold-print.png') }}" alt="">
    </div>

    <div class="sidebar-foot">
        <div class="sidebar-shop-status">
            <span class="status-gem" aria-hidden="true"></span>
            <span class="sidebar-link-label">
                <strong>{{ $customerPortal ? 'Customer account' : 'Store workspace' }}</strong>
                <small>{{ $customerPortal ? 'Secure customer portal' : 'Secure admin area' }}</small>
            </span>
        </div>
    </div>
</aside>
