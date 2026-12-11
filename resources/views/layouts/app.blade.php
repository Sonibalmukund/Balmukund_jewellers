<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-validation-language="gu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#9a6b18">
    <meta name="application-name" content="Balmukund Jewellers">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Balmukund">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('images/pwa-icon-192.png') }}">
    <meta name="brand-logo" content="{{ asset('images/balmukund-logo-luxury-web.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/balmukund-logo-luxury-web.png') }}">
    <title>{{ $pageTitle ?? 'Dashboard' }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="app-shell" id="appShell">
    @include('partials.sidebar')
    <div class="sidebar-overlay" id="sidebarOverlay" hidden></div>

    <div class="app-frame">
        @include('partials.header')

        <main class="app-main" id="main-content" tabindex="-1">
            <div class="container-fluid px-3 px-lg-4 py-4">
                @if (! empty($breadcrumbs))
                    <nav aria-label="breadcrumb" class="app-breadcrumb">
                        <ol class="breadcrumb mb-3">
                            @foreach ($breadcrumbs as $label => $url)
                                @if ($loop->last || ! $url)
                                    <li class="breadcrumb-item active" aria-current="page">{{ is_int($label) ? $url : $label }}</li>
                                @else
                                    <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                                @endif
                            @endforeach
                        </ol>
                    </nav>
                @endif

                <div id="appNotifications" hidden
                     data-success="{{ session('success') }}"
                     data-error="{{ $errors->first() }}"></div>
                <noscript>
                    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                </noscript>

                @yield('content')
            </div>
        </main>

        @include('partials.footer')
    </div>
    @include('partials.mobile-bottom-nav')
</div>

@stack('scripts')
</body>
</html>
