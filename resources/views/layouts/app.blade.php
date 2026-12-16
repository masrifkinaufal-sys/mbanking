<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · NusaBank</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            <span class="brand-mark">N</span><span>Nusa<span class="brand-light">Bank</span></span>
        </a>
        @auth
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Ringkasan</a>
                <a href="{{ route('transfer.create') }}" class="{{ request()->routeIs('transfer.*') ? 'active' : '' }}">Transfer</a>
                <a href="{{ route('payments.create') }}" class="{{ request()->routeIs('payments.*') ? 'active' : '' }}">Tagihan</a>
                <a href="{{ route('purchase.create') }}" class="{{ request()->routeIs('purchase.*') ? 'active' : '' }}">Beli</a>
                <a href="{{ route('topup.create') }}" class="{{ request()->routeIs('topup.*') ? 'active' : '' }}">Top up</a>
            </nav>
            <div class="user-menu">
                <span class="user-name">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-quiet" type="submit">Keluar</button>
                </form>
            </div>
        @else
            <div class="header-links">
                <a href="{{ route('login') }}">Masuk</a>
                <a class="button button-primary button-small" href="{{ route('register') }}">Buat akun</a>
            </div>
        @endauth
    </header>

    <main class="page-shell">
        @if (session('status'))
            <div class="flash-success" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <span>NusaBank · Aplikasi demonstrasi</span>
        <span>Top up, transfer, dan pembayaran hanya simulasi, bukan transaksi sungguhan.</span>
    </footer>
</body>
</html>
