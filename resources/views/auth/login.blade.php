<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM-KLASTER SMK</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:flex; min-height:100vh; align-items:center; justify-content:center; padding:24px;">
<div style="max-width:820px; width:100%; display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:20px;">
    <div class="card" style="margin:0;">
        <h1 style="margin:0 0 6px; font-size:20px;">SIM-KLASTER SMK</h1>
        <p style="margin:0 0 18px; color:var(--text-muted); font-size:13px;">
            Sistem Informasi Akademik &amp; Sarpras SMK pada Basis Data Terdistribusi 4-Node MySQL + Klasterisasi K-Means.
        </p>

        @if($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="form-group" style="margin-bottom:12px;">
                <label for="email">Email Pengguna</label>
                <input id="email" type="email" name="email" value="{{ old('email', 'admin@smk.test') }}" required autofocus>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label for="password">Kata Sandi</label>
                <input id="password" type="password" name="password" value="password123" required>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="remember" style="width:auto;"> Ingat sesi saya
                </label>
            </div>
            <button type="submit" class="btn" style="width:100%;">Masuk ke Sistem (Node 1 Core)</button>
        </form>
    </div>

    <div class="card" style="margin:0;">
        <div class="card-title">Akun Uji RBAC (3 Peran Inti)</div>
        <p style="margin:0 0 10px; font-size:12px; color:var(--text-muted);">Kata sandi seluruh akun uji: <code class="mono">password123</code></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Peran</th><th>Email</th><th>Fokus Akses</th></tr>
                </thead>
                <tbody>
                    <tr><td>Admin Sistem</td><td class="mono">admin@smk.test</td><td>Semua modul, node &amp; RBAC</td></tr>
                    <tr><td>Waka Sarpras</td><td class="mono">sarpras@smk.test</td><td>Ruang, aset, peminjaman, klaster sarpras</td></tr>
                    <tr><td>Guru / Wali Kelas</td><td class="mono">guru@smk.test</td><td>Siswa, nilai, presensi, jadwal, klaster siswa</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
