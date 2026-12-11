<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $portal }} Foundation | Balmukund Jewellers</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="container py-5">
    <h1>{{ $portal }} foundation is ready</h1>
    <p class="text-secondary">The full application shell and navigation are implemented in Phase 2.</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-dark">Logout</button>
    </form>
</main>
</body>
</html>
