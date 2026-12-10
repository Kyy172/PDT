@extends('layouts.app')

@section('title', 'Peminjaman Ruang')
@section('header', 'Peminjaman Ruang & Pengecekan Bentrok Jadwal')

@section('content')
<div class="alert alert-info">
    <strong>Pengecekan Otomatis:</strong> Setiap pengajuan pinjam ruang otomatis memeriksa jadwal pelajaran agar tidak bentrok. Jika jadwal bentrok, pengajuan ditolak otomatis.
</div>

<div class="card">
    <div class="card-title">Ajukan Peminjaman Ruang</div>
    <form method="POST" action="{{ route('sarpras.peminjaman.store') }}" class="form-grid">
        @csrf
        <div class="form-group">
            <label>Ruang / Lab / Bengkel</label>
            <select name="ruang_ulid" required>
                @foreach($ruangs as $r)
                    <option value="{{ $r->ulid }}">{{ $r->kode }} — {{ $r->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Semester (untuk cek jadwal KBM)</label>
            <select name="semester_ulid">
                <option value="">-- Semua Semester --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->ulid }}" @selected($s->is_aktif)>{{ $s->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group"><label>Nama Peminjam</label><input type="text" name="peminjam_nama" value="{{ auth()->user()->name }}" required></div>
        <div class="form-group"><label>Keperluan</label><input type="text" name="keperluan" required placeholder="Praktikum Tambahan / Uji Kompetensi"></div>
        <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-group"><label>Jam Mulai</label><input type="time" name="jam_mulai" value="13:00" required></div>
        <div class="form-group"><label>Jam Selesai</label><input type="time" name="jam_selesai" value="15:00" required></div>
        <div class="form-group" style="justify-content:flex-end;">
            <button type="submit" class="btn">Ajukan &amp; Cek Bentrok Saga</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">Riwayat Peminjaman Ruang ({{ $peminjamans->total() }})</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal &amp; Jam</th><th>Ruang</th><th>Peminjam &amp; Keperluan</th><th>Status</th><th>Catatan Saga</th></tr></thead>
            <tbody>
                @foreach($peminjamans as $p)
                    <tr>
                        <td class="mono">{{ $p->tanggal?->format('Y-m-d') }}<br>{{ $p->jam_mulai }} - {{ $p->jam_selesai }}</td>
                        <td>{{ $ruangMap->get($p->ruang_ulid)?->nama ?? '-' }}</td>
                        <td><strong>{{ $p->peminjam_nama }}</strong><br><span style="font-size:12px; color:var(--text-muted);">{{ $p->keperluan }}</span></td>
                        <td><span class="badge {{ $p->status === 'disetujui' ? 'badge-green' : ($p->status === 'ditolak' ? 'badge-red' : 'badge-amber') }}">{{ $p->status }}</span></td>
                        <td style="font-size:12px;">{{ $p->catatan_saga }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $peminjamans->links() }}</div>
</div>
@endsection
