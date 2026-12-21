<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Camping Gear Rental')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">⛺</span>
            <span>Camping Gear Rental</span>
        </a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('inventory') }}" class="{{ request()->routeIs('inventory') ? 'active' : '' }}">Inventaris</a>
            <a href="{{ route('rentals.create') }}" class="{{ request()->routeIs('rentals.create') ? 'active' : '' }}">Sewa Baru</a>
        </nav>
        <form class="logout-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button ghost small" type="submit">Keluar</button>
        </form>
    </header>
    <main class="page">@yield('content')</main>
</div>
<script>
window.api = async (url, options={}) => {
    options.headers = {...(options.headers||{}), 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept':'application/json'};
    const response = await fetch(url, options);
    const data = await response.json().catch(() => ({message:'Respons tidak valid.'}));
    if (!response.ok) throw data;
    return data;
};
</script>
@yield('scripts')
</body>
</html>
