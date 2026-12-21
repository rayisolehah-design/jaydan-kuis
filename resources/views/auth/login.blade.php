<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Petugas | Camping Gear Rental</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="login-page">
    <section class="login-visual">
        <div class="brand"><span class="brand-mark" aria-hidden="true">⛺</span><span>Camping Gear Rental</span></div>
        <div>
            <p class="eyebrow" style="color:#00EDFF">Sistem Penyewaan Alat</p>
            <h1>Siapkan perjalanan, kelola perlengkapan dengan mudah.</h1>
            <p>Catat penyewaan, pantau pengembalian, dan kelola stok alat dalam satu dashboard yang praktis.</p>
        </div>
        <small>Untuk petugas pengelola rental</small>
    </section>
    <section class="login-panel">
        <form class="login-card" method="POST" action="{{ route('login.submit') }}">
            @csrf
            <p class="eyebrow">Area Petugas</p>
            <h2>Selamat datang kembali</h2>
            <p class="muted">Masuk untuk mengelola penyewaan dan inventaris.</p>
            @if($errors->any())
                <div class="error" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="button" type="submit">Masuk ke Dashboard</button>
        </form>
    </section>
</main>
</body>
</html>
