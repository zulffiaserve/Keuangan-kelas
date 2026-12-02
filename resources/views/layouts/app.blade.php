<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Keuangan Kelas')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    @php
        $isBendahara = auth()->check() && auth()->user()->role === 'bendahara';
        $isBendaharaUtama = $isBendahara && auth()->user()->isTreasurerForClass((int) auth()->user()->kelas_id, 'utama');
        $kelasAktif = $isBendahara
            ? auth()->user()->kelas
            : null;
        $currentPage = request()->routeIs('pembayaran.*') ? 'pembayaran'
            : (request()->routeIs('bendahara.program-tabungan.*') ? 'program-tabungan'
            : (request()->routeIs('bendahara.siswa.*') ? 'siswa'
            : (request()->routeIs('bendahara.transaksi.*') ? 'transaksi'
            : (request()->routeIs('bendahara.tabungan') ? 'tabungan'
            : (request()->routeIs('bendahara.laporan') ? 'laporan' : 'dashboard')))));
    @endphp

    @if (isset($slot))
        <div class="app-shell" x-data="{ sidebarOpen: false }">
            <button class="sidebar-scrim" type="button" aria-label="Tutup menu" @click="sidebarOpen = false" x-show="sidebarOpen" x-cloak></button>
            <aside class="sidebar" :class="{ 'sidebar-open': sidebarOpen }">
                <a class="brand" href="{{ route('dashboard') }}">
                    <span class="brand-mark">K</span>
                    <span><strong>Keuangan Kelas</strong><small>Kas &amp; tabungan kelas</small></span>
                </a>

                @if ($isBendahara)
                    @if ($isBendaharaUtama)
                        <a class="class-switcher" href="{{ route('bendahara.pengaturan') }}" aria-label="Ubah nama kelas dan tahun ajaran">
                            <strong>{{ $kelasAktif->nama_kelas ?? 'Kelas Anda' }}</strong>
                            <span>Tahun ajaran {{ $kelasAktif->tahun_ajaran ?? now()->format('Y') . '/' . now()->addYear()->format('Y') }}</span>
                            <small class="class-switcher-hint">Ubah kelas / tahun ajaran →</small>
                        </a>
                    @else
                        <div class="class-switcher">
                            <strong>{{ $kelasAktif->nama_kelas ?? 'Kelas Anda' }}</strong>
                            <span>Tahun ajaran {{ $kelasAktif->tahun_ajaran ?? now()->format('Y') . '/' . now()->addYear()->format('Y') }}</span>
                            <small class="class-switcher-hint">Bendahara pendamping</small>
                        </div>
                    @endif
                    <p class="nav-caption">Ruang kerja</p>
                    <nav class="side-nav" aria-label="Navigasi utama">
                        <a class="{{ $currentPage === 'dashboard' ? 'active' : '' }}" href="{{ route('bendahara.dashboard') }}"><span class="nav-icon">⌂</span>Ringkasan</a>
                        <a class="{{ $currentPage === 'transaksi' ? 'active' : '' }}" href="{{ route('bendahara.transaksi.index') }}"><span class="nav-icon">↔</span>Transaksi / Buku Besar</a>
                        <a class="{{ $currentPage === 'tabungan' ? 'active' : '' }}" href="{{ route('bendahara.tabungan') }}"><span class="nav-icon">◇</span>Progres tabungan</a>
                        <a class="{{ $currentPage === 'program-tabungan' ? 'active' : '' }}" href="{{ route('bendahara.program-tabungan.index') }}"><span class="nav-icon">＋</span>Program tabungan</a>
                        <a class="{{ $currentPage === 'siswa' ? 'active' : '' }}" href="{{ route('bendahara.siswa.index') }}"><span class="nav-icon">♧</span>Data mahasiswa</a>
                        <a class="{{ $currentPage === 'laporan' ? 'active' : '' }}" href="{{ route('bendahara.laporan') }}"><span class="nav-icon">▥</span>Laporan keuangan</a>
                    </nav>
                @else
                    <p class="nav-caption">Akun mahasiswa</p>
                    <nav class="side-nav" aria-label="Navigasi utama">
                        <a class="{{ $currentPage === 'dashboard' ? 'active' : '' }}" href="{{ route('mahasiswa.dashboard') }}"><span class="nav-icon">⌂</span>Ringkasan saya</a>
                        <a class="{{ $currentPage === 'pembayaran' ? 'active' : '' }}" href="{{ route('pembayaran.form') }}"><span class="nav-icon">↙</span>Pembayaran mandiri</a>
                    </nav>
                @endif

                <div class="sidebar-bottom">
                    <div class="trust-note"><span class="nav-icon">♧</span><strong>Transparan untuk semua</strong><p>Mahasiswa dan orang tua dapat memantau pembayaran kapan saja.</p></div>
                    <a class="help-link" href="{{ route('profile.edit') }}"><span class="nav-icon">?</span>Pengaturan akun</a>
                    <div class="account-row">
                        <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span><strong>{{ auth()->user()->name }}</strong><small>{{ $isBendahara ? ($isBendaharaUtama ? 'Bendahara utama' : 'Bendahara pendamping') : 'Mahasiswa' }}</small></span>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit" aria-label="Logout">Logout</button></form>
                    </div>
                </div>
            </aside>

            <div class="main-column">
                <header class="topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" @click="sidebarOpen = true">☰</button>
                    <div class="breadcrumbs"><span>Keuangan kelas</span><span class="crumb-separator">›</span><strong>@yield('breadcrumb', 'Ringkasan')</strong></div>
                    <div class="topbar-meta"><span>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span><span class="bell">♧</span><span class="role-pill">✓ {{ $isBendahara ? 'Akses bendahara' : 'Portal mahasiswa' }}</span></div>
                </header>
                <main class="page-content">
                    @if (session('success'))
                        <div class="flash-message">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="flash-message flash-error">{{ session('error') }}</div>
                    @endif
                    @if (isset($header))
                        <div class="legacy-heading">{{ $header }}</div>
                    @endif
                    {{ $slot }}
                </main>
                <footer class="page-footer"><span>◷ &nbsp; Data diperbarui {{ now()->locale('id')->translatedFormat('d M Y, H.i') }} WIB</span><span>Sistem Manajemen Keuangan Kelas</span></footer>
            </div>
        </div>
    @else
        <div class="app-shell" x-data="{ sidebarOpen: false }">
            <button class="sidebar-scrim" type="button" aria-label="Tutup menu" @click="sidebarOpen = false" x-show="sidebarOpen" x-cloak></button>
            <aside class="sidebar" :class="{ 'sidebar-open': sidebarOpen }">
                <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">K</span><span><strong>Keuangan Kelas</strong><small>Kas &amp; tabungan kelas</small></span></a>
                @if ($isBendahara)
                    @if ($isBendaharaUtama)
                        <a class="class-switcher" href="{{ route('bendahara.pengaturan') }}" aria-label="Ubah nama kelas dan tahun ajaran"><strong>{{ $kelasAktif->nama_kelas ?? 'Kelas Anda' }}</strong><span>Tahun ajaran {{ $kelasAktif->tahun_ajaran ?? now()->format('Y') . '/' . now()->addYear()->format('Y') }}</span><small class="class-switcher-hint">Ubah kelas / tahun ajaran →</small></a>
                    @else
                        <div class="class-switcher"><strong>{{ $kelasAktif->nama_kelas ?? 'Kelas Anda' }}</strong><span>Tahun ajaran {{ $kelasAktif->tahun_ajaran ?? now()->format('Y') . '/' . now()->addYear()->format('Y') }}</span><small class="class-switcher-hint">Bendahara pendamping</small></div>
                    @endif
                    <p class="nav-caption">Ruang kerja</p>
                    <nav class="side-nav" aria-label="Navigasi utama">
                        <a class="{{ $currentPage === 'dashboard' ? 'active' : '' }}" href="{{ route('bendahara.dashboard') }}"><span class="nav-icon">⌂</span>Ringkasan</a>
                        <a class="{{ $currentPage === 'transaksi' ? 'active' : '' }}" href="{{ route('bendahara.transaksi.index') }}"><span class="nav-icon">↔</span>Transaksi / Buku Besar</a>
                        <a class="{{ $currentPage === 'tabungan' ? 'active' : '' }}" href="{{ route('bendahara.tabungan') }}"><span class="nav-icon">◇</span>Progres tabungan</a>
                        <a class="{{ $currentPage === 'program-tabungan' ? 'active' : '' }}" href="{{ route('bendahara.program-tabungan.index') }}"><span class="nav-icon">＋</span>Program tabungan</a>
                        <a class="{{ $currentPage === 'siswa' ? 'active' : '' }}" href="{{ route('bendahara.siswa.index') }}"><span class="nav-icon">♧</span>Data mahasiswa</a>
                        <a class="{{ $currentPage === 'laporan' ? 'active' : '' }}" href="{{ route('bendahara.laporan') }}"><span class="nav-icon">▥</span>Laporan keuangan</a>
                    </nav>
                @else
                    <p class="nav-caption">Akun mahasiswa</p><nav class="side-nav"><a class="{{ $currentPage === 'dashboard' ? 'active' : '' }}" href="{{ route('mahasiswa.dashboard') }}"><span class="nav-icon">⌂</span>Ringkasan saya</a><a class="{{ $currentPage === 'pembayaran' ? 'active' : '' }}" href="{{ route('pembayaran.form') }}"><span class="nav-icon">↙</span>Pembayaran mandiri</a></nav>
                @endif
                <div class="sidebar-bottom"><div class="trust-note"><strong>Transparan untuk semua</strong><p>Pantau kas dan tabungan kelas dengan mudah.</p></div><a class="help-link" href="{{ route('profile.edit') }}"><span class="nav-icon">?</span>Pengaturan akun</a><div class="account-row"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ $isBendahara ? ($isBendaharaUtama ? 'Bendahara utama' : 'Bendahara pendamping') : 'Mahasiswa' }}</small></span><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit" aria-label="Logout">Logout</button></form></div></div>
            </aside>
            <div class="main-column">
                <header class="topbar"><button class="menu-toggle" type="button" aria-label="Buka menu" @click="sidebarOpen = true">☰</button><div class="breadcrumbs"><span>Keuangan kelas</span><span class="crumb-separator">›</span><strong>@yield('breadcrumb', 'Ruang kerja')</strong></div><div class="topbar-meta"><span>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span><span class="role-pill">✓ {{ $isBendahara ? 'Akses bendahara' : 'Portal mahasiswa' }}</span></div></header>
                <main class="page-content">@if (session('success'))<div class="flash-message">{{ session('success') }}</div>@endif @if (session('error'))<div class="flash-message flash-error">{{ session('error') }}</div>@endif @yield('content')</main>
                <footer class="page-footer"><span>◷ &nbsp; Data diperbarui {{ now()->locale('id')->translatedFormat('d M Y, H.i') }} WIB</span><span>Sistem Manajemen Keuangan Kelas</span></footer>
            </div>
        </div>
    @endif
</body>
</html>
