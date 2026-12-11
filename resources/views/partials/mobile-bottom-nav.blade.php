@php
    $customerPortal = auth()->user()->role === 'customer';
    $mobileNavigation = $customerPortal ? [
        ['label' => 'Home', 'icon' => 'dashboard', 'route' => 'customer.dashboard', 'active' => 'customer.dashboard'],
        ['label' => 'Invoices', 'icon' => 'invoice', 'route' => 'customer.invoices.index', 'active' => 'customer.invoices.*'],
        ['label' => 'Payments', 'icon' => 'payments', 'route' => 'customer.payments.index', 'active' => 'customer.payments.*'],
        ['label' => 'Gallery', 'icon' => 'gallery', 'route' => 'customer.gallery.index', 'active' => 'customer.gallery.*'],
    ] : [
        ['label' => 'Home', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['label' => 'Bill', 'icon' => 'receipt', 'route' => 'admin.invoices.create', 'active' => ['admin.invoices.create', 'admin.invoices.store']],
        ['label' => 'Orders', 'icon' => 'invoice', 'route' => 'admin.customer-orders.index', 'active' => 'admin.customer-orders.*'],
        ['label' => 'Payments', 'icon' => 'wallet', 'route' => 'admin.payments.pending', 'active' => ['admin.payments.pending', 'admin.payments.create', 'admin.payments.store']],
    ];
@endphp

<nav class="mobile-bottom-nav" aria-label="Quick navigation">
    @foreach ($mobileNavigation as $item)
        @continue(! Route::has($item['route']))
        @php($active = request()->routeIs(...(array) $item['active']))
        <a href="{{ route($item['route']) }}" class="mobile-bottom-link {{ $active ? 'active' : '' }}"
           @if($active) aria-current="page" @endif>
            <x-ui.icon :name="$item['icon']" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="mobile-bottom-link" data-mobile-menu-trigger
            aria-label="Open all menus" aria-controls="appSidebar" aria-expanded="false">
        <x-ui.icon name="menu" />
        <span>More</span>
    </button>
</nav>
