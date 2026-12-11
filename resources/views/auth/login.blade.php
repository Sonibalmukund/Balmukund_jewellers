@extends('layouts.auth')

@section('title', ucfirst($portal).' Login')

@section('content')
    <section class="auth-card" aria-labelledby="login-heading">
        <div class="auth-brand">
            <img class="auth-logo" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="Balmukund Jewellers logo">
            <h1 id="login-heading" class="visually-hidden">Balmukund Jewellers {{ ucfirst($portal) }} login</h1>
        </div>
        <div class="auth-form">
            <form method="POST" action="{{ route($portal.'.login.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <div class="input-group auth-input-group"><span class="input-group-text"><x-ui.icon name="email" /></span><input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Enter your email address" required autofocus autocomplete="username"></div>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group auth-input-group"><span class="input-group-text"><x-ui.icon name="lock" /></span><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" required autocomplete="current-password"><button type="button" class="btn auth-password-toggle" data-password-toggle="#password" aria-label="Show password"><x-ui.icon name="eye" /></button></div>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-4">
                    <input id="remember" name="remember" value="1" type="checkbox" class="form-check-input">
                    <label for="remember" class="form-check-label">Remember me on this device</label>
                </div>
                <button type="submit" class="btn btn-burgundy w-100"><x-ui.icon name="logout" /> Sign in securely</button>
            </form>
            <div class="auth-divider"><span><x-ui.icon name="diamond" /></span></div>
            <button type="button" class="btn btn-outline-secondary w-100 d-none" data-install-app><x-ui.icon name="download"/> Install on mobile</button>
            <p class="mt-3 mb-0 text-center text-secondary small">
                {{ $portal === 'admin' ? 'Customer access uses the separate customer portal.' : 'Only linked customer accounts can sign in.' }}
            </p>
        </div>
    </section>
    @include('partials.install-app-modal')
@endsection
