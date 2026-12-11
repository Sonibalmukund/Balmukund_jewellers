@php
    $userName = auth()->user()->name;
    $customerPortal = auth()->user()->role === 'customer';
    $initials = collect(preg_split('/\s+/', trim($userName)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<header class="app-header">
    <button class="mobile-menu-button d-lg-none" id="mobileMenuButton" data-mobile-menu-trigger type="button"
            aria-label="Open navigation" aria-controls="appSidebar" aria-expanded="false">
        <x-ui.icon name="menu" />
    </button>

    <img class="header-brand-logo d-none d-md-block" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="Balmukund Jewellers">

    <div class="header-title">
        <span class="header-eyebrow">{{ $customerPortal ? 'Customer portal' : 'Admin workspace' }}</span>
        <h1>{{ $pageTitle ?? 'Dashboard' }}</h1>
    </div>

    <button type="button" class="btn app-install-button d-none" data-install-app aria-label="Install Balmukund app" title="Install app">
        <x-ui.icon name="download" />
        <span class="d-none d-lg-inline">Install on mobile</span>
    </button>

    <div class="dropdown ms-auto" data-profile-menu>
        <button class="profile-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="profile-avatar">{{ $initials }}</span>
            <span class="profile-copy d-none d-sm-flex">
                <strong>{{ $userName }}</strong>
                <small>{{ $customerPortal ? 'Customer' : 'Administrator' }}</small>
            </span>
        </button>
        <div class="dropdown-menu dropdown-menu-end profile-menu shadow-sm">
            <div class="px-3 py-2 border-bottom">
                <strong class="d-block">{{ $userName }}</strong>
                <small class="text-secondary">{{ auth()->user()->email }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="p-2">
                @csrf
                <button type="submit" class="dropdown-item rounded-2 text-danger">
                    <x-ui.icon name="logout" />
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </div>
</header>
@include('partials.install-app-modal')
