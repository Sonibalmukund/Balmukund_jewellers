<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4a0614">
    <title>@yield('code') | Balmukund Jewellers</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at top,#fff9ec,#f0e0c3);color:#3b1019;font-family:"Segoe UI",sans-serif}.error-card{width:min(500px,100%);padding:42px;text-align:center;border:1px solid #d8ad4e;border-radius:26px;background:#fffdf8;box-shadow:0 24px 70px #4a061422}.error-logo{width:190px;height:120px;object-fit:contain}.error-code{display:block;margin-top:12px;color:#a36e13;font-size:.78rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase}.error-card h1{margin:8px 0 10px;font-family:Georgia,serif;font-size:clamp(1.8rem,6vw,2.7rem)}.error-card p{margin:0 auto;color:#74665c;line-height:1.65}.error-card a{display:inline-block;margin-top:22px;padding:11px 22px;border-radius:999px;background:linear-gradient(100deg,#a70b34,#650014);color:#fff;font-weight:700;text-decoration:none}
    </style>
</head>
<body>
<main class="error-card">
    <img class="error-logo" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="Balmukund Jewellers">
    <span class="error-code">Error @yield('code')</span>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="{{ route('home') }}">Return to dashboard</a>
</main>
</body>
</html>
