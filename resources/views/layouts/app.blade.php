<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><link rel="icon" type="image/svg+xml" href="{{ asset('images/fintrack-mark.svg') }}"><title>{{ $title ?? 'Ringkasan' }} · Fintrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        @include('partials.brand', ['href' => route('dashboard')])
        <div class="nav-caption">MENU</div>
        <nav class="nav-list" aria-label="Navigasi utama">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">◫</span> Ringkasan</a>
            <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}"><span class="nav-icon">↕</span> Transaksi</a>
            <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><span class="nav-icon">◈</span> Kategori</a>
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><span class="nav-icon">▥</span> Analytics</a>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><span class="nav-icon">⚙</span> Pengaturan</a>
        </nav>
        <div class="sidebar-bottom"><div class="sidebar-tip"><span class="tip-spark">✳</span><strong>Langkah kecil,<br>kebiasaan baik.</strong><p>Kelola pemasukan dan pengeluaran dengan Fintrack.</p></div><div class="profile"><div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="profile-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" type="submit" aria-label="Keluar">↗</button></form></div></div>
    </aside>
    <main class="main-area">
        <header class="topbar"><button id="menuToggle" class="icon-button mobile-menu" aria-label="Buka navigasi">☰</button><div class="breadcrumb">Ruang keuangan <span>/</span> <b>{{ $title ?? 'Ringkasan' }}</b></div><div class="topbar-right"><span class="today">{{ now()->translatedFormat('l, d F Y') }}</span><div class="avatar avatar-small">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <section class="page-content">
            @if(session('success'))<div class="alert alert-success" role="status">✓ &nbsp;{{ session('success') }}<button type="button" class="alert-close" aria-label="Tutup">×</button></div>@endif
            @if($errors->any())<div class="alert alert-error" role="alert">Periksa kembali isian Anda: {{ $errors->first() }}<button type="button" class="alert-close" aria-label="Tutup">×</button></div>@endif
            @yield('content')
        </section>
        <footer class="page-footer">Dibuat dengan tenang, untuk hidup yang lebih tertata <span>✳</span></footer>
    </main>
</div>
</body>
</html>
