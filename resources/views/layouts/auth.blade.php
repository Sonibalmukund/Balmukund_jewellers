<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-validation-language="gu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4a0614">
    <meta name="application-name" content="Balmukund Jewellers">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Balmukund">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('images/pwa-icon-192.png') }}">
    <meta name="brand-logo" content="{{ asset('images/balmukund-logo-luxury-web.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/balmukund-logo-luxury-web.png') }}">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page" style="--auth-jewellery-bg: url('{{ asset('images/login-jewellery-background-v2.webp') }}')">
<main class="auth-shell">@yield('content')</main>
</body>
</html>
