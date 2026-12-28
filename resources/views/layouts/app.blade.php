<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Takar Inventory</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const savedTheme = localStorage.getItem('takar-theme');
            const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = savedTheme || preferredTheme;
        })();
    </script>
</head>
<body>
    <div class="app-shell">
        <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a class="brand" href="{{ auth()->check() ? route(auth()->user()->dashboardRouteName()) : route('dashboard') }}">
                    <span class="brand-mark">T</span>
                    <span><strong>takar</strong><small>Inventory system</small></span>
                </a>
                <button class="sidebar-close" type="button" aria-label="Tutup navigasi">✕</button>
            </div>

            <div class="nav-caption">MENU UTAMA</div>
            <nav class="main-nav" aria-label="Navigasi utama">
                @if (auth()->user()?->isOutlet())
                    <a class="nav-link {{ request()->routeIs('outlet.dashboard') ? 'active' : '' }}" href="{{ route('outlet.dashboard') }}">
                        <span class="nav-icon">⌂</span><span>Dashboard outlet</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('outlet.requests.index', 'outlet.requests.show') ? 'active' : '' }}" href="{{ route('outlet.requests.index') }}">
                        <span class="nav-icon">◫</span><span>Riwayat request</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('outlet.requests.create') ? 'active' : '' }}" href="{{ route('outlet.requests.create') }}">
                        <span class="nav-icon">＋</span><span>Ajukan request</span>
                    </a>
                @else
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <span class="nav-icon">⌂</span><span>Dashboard</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('ingredients.*') ? 'active' : '' }}" href="{{ route('ingredients.index') }}">
                        <span class="nav-icon">▤</span><span>Bahan baku</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}">
                        <span class="nav-icon">♧</span><span>Supplier</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('purchase-orders.*') ? 'active' : '' }}" href="{{ route('purchase-orders.index') }}">
                        <span class="nav-icon">◫</span><span>Pesanan</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('stock-ins.*') ? 'active' : '' }}" href="{{ route('stock-ins.index') }}">
                        <span class="nav-icon">↓</span><span>Bahan masuk</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('stock-outs.*') ? 'active' : '' }}" href="{{ route('stock-outs.index') }}">
                        <span class="nav-icon">↑</span><span>Bahan keluar</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('stock-requests.*') ? 'active' : '' }}" href="{{ route('stock-requests.index') }}">
                        <span class="nav-icon">⇄</span><span>Request outlet</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('stocks.index') ? 'active' : '' }}" href="{{ route('stocks.index') }}">
                        <span class="nav-icon">◪</span><span>Stok gudang</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('stocks.minimum') ? 'active' : '' }}" href="{{ route('stocks.minimum') }}">
                        <span class="nav-icon">!</span><span>Stok minimum</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                        <span class="nav-icon">◎</span><span>Kelola akun</span>
                    </a>
                @endif
            </nav>

            <div class="nav-caption nav-caption-spaced">SISTEM</div>
            <div class="sidebar-note">
                <span class="note-dot"></span>
                <div><strong>Data tersimpan</strong><small>Terhubung ke database</small></div>
            </div>

            <div class="sidebar-user">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
                <div class="user-details">
                    <strong>{{ auth()->user()->name ?? 'Pengguna' }}</strong>
                    <small>{{ auth()->user()?->isOutlet() ? (auth()->user()->outlet_name ?: 'Outlet') : 'Purchasing' }}</small>
                    <span class="user-role-badge">{{ auth()->user()?->roleLabel() ?? 'Purchasing' }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-button logout-button" type="submit" aria-label="Keluar" title="Keluar">↪</button>
                </form>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false">☰</button>
                <div class="breadcrumb">Takar <span>/</span> @yield('breadcrumb', 'Dashboard')</div>
                <div class="topbar-right">
                    <span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span>
                    <button class="theme-toggle" type="button" aria-label="Aktifkan tema gelap" title="Ganti tema">
                        <span class="theme-icon" aria-hidden="true">☾</span>
                    </button>
                    <span class="topbar-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                </div>
            </header>

            <div class="content">
                @if (session('status'))
                    <div class="alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert-error" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>