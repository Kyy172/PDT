<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIM-KLASTER SMK')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h1>SIM-KLASTER SMK</h1>
            <span>Sistem Data Sekolah &amp; Pengelompokan</span>
        </div>

        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Beranda Utama</a>

        <div class="nav-section">Data Akademik</div>
        <a href="{{ route('akademik.siswa.index') }}" class="nav-link {{ request()->routeIs('akademik.siswa.*') ? 'active' : '' }}">Data Siswa</a>
        <a href="{{ route('akademik.jadwal.index') }}" class="nav-link {{ request()->routeIs('akademik.jadwal.*') ? 'active' : '' }}">Guru, Kelas &amp; Jadwal</a>
        <a href="{{ route('akademik.nilai_presensi.index') }}" class="nav-link {{ request()->routeIs('akademik.nilai_presensi.*') ? 'active' : '' }}">Nilai &amp; Kehadiran</a>

        <div class="nav-section">Sarana &amp; Prasarana</div>
        <a href="{{ route('sarpras.ruang.index') }}" class="nav-link {{ request()->routeIs('sarpras.ruang.*') ? 'active' : '' }}">Ruang &amp; Bengkel</a>
        <a href="{{ route('sarpras.aset.index') }}" class="nav-link {{ request()->routeIs('sarpras.aset.*') ? 'active' : '' }}">Inventaris Aset &amp; Alat</a>
        <a href="{{ route('sarpras.peminjaman.index') }}" class="nav-link {{ request()->routeIs('sarpras.peminjaman.*') ? 'active' : '' }}">Peminjaman Ruang</a>

        <div class="nav-section">Analisis Kelompok (K-Means)</div>
        <a href="{{ route('klaster.index', ['domain' => 'siswa']) }}" class="nav-link {{ request()->routeIs('klaster.*') && request('domain', 'siswa') === 'siswa' ? 'active' : '' }}">Kelompok Profil Siswa</a>
        <a href="{{ route('klaster.index', ['domain' => 'sarpras']) }}" class="nav-link {{ request()->routeIs('klaster.*') && request('domain') === 'sarpras' ? 'active' : '' }}">Prioritas Perawatan Aset</a>

        @if(auth()->user()->hasRole(['admin']))
            <div class="nav-section">Pengaturan Admin</div>
            <a href="{{ route('core.master.index') }}" class="nav-link {{ request()->routeIs('core.master.*') ? 'active' : '' }}">Data Master Sekolah</a>
            <a href="{{ route('distribusi.peta') }}" class="nav-link {{ request()->routeIs('distribusi.peta') ? 'active' : '' }}">Status Database &amp; Backup</a>
            <a href="{{ route('core.users.index') }}" class="nav-link {{ request()->routeIs('core.users.*') ? 'active' : '' }}">Kelola Pengguna</a>
            <a href="{{ route('core.audit.index') }}" class="nav-link {{ request()->routeIs('core.audit.*') ? 'active' : '' }}">Riwayat Aktivitas</a>
        @endif
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <h2 class="topbar-title">@yield('header', 'Beranda')</h2>
            <div class="topbar-right">
                <span class="badge badge-blue">{{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }})</span>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline">Keluar</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <ul style="margin:0; padding-left:18px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
