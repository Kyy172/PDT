@extends('layouts.app')

@section('title', 'Data Master Sekolah')
@section('header', 'Data Master Sekolah (Langkah 1 — Pengisian Awal)')

@section('content')
<div class="alert alert-info">
    <strong>Petunjuk:</strong> Data yang ditambahkan di sini otomatis dikirim ke database Akademik dan Sarpras. Isi <strong>Jurusan</strong>, <strong>Tahun Ajaran (Aktif)</strong>, <strong>Semester (Aktif)</strong>, <strong>Tingkat Kelas</strong>, dan <strong>Mata Pelajaran</strong> sebelum mengisi data siswa atau jadwal.
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">1. Kompetensi Keahlian / Jurusan ({{ $kompetensis->count() }})</div>
        <form method="POST" action="{{ route('core.kompetensi.store') }}" class="form-grid" style="margin-bottom:12px;">
            @csrf
            <div class="form-group"><label>Kode Jurusan</label><input type="text" name="kode" required placeholder="TJKT"></div>
            <div class="form-group"><label>Nama Jurusan</label><input type="text" name="nama" required placeholder="Teknik Jaringan Komputer"></div>
            <div class="form-group"><label>Bidang Keahlian</label><input type="text" name="bidang_keahlian" placeholder="Teknologi Informasi"></div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Jurusan</button></div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Nama Jurusan</th><th>Bidang</th></tr></thead>
                <tbody>
                    @forelse($kompetensis as $k)
                        <tr><td class="mono">{{ $k->kode }}</td><td>{{ $k->nama }}</td><td>{{ $k->bidang_keahlian ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="color:var(--text-muted);">Belum ada jurusan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">2. Tingkat Kelas Referensi ({{ $kelasRefs->count() }})</div>
        <form method="POST" action="{{ route('core.kelas_ref.store') }}" class="form-grid" style="margin-bottom:12px;">
            @csrf
            <div class="form-group"><label>Kode</label><input type="text" name="kode" required placeholder="X"></div>
            <div class="form-group">
                <label>Tingkat</label>
                <select name="tingkat">
                    <option value="10">10 (Kelas X)</option>
                    <option value="11">11 (Kelas XI)</option>
                    <option value="12">12 (Kelas XII)</option>
                </select>
            </div>
            <div class="form-group"><label>Nama Kelas</label><input type="text" name="nama" required placeholder="Kelas X"></div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Tingkat</button></div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Tingkat</th><th>Nama</th></tr></thead>
                <tbody>
                    @forelse($kelasRefs as $kr)
                        <tr><td class="mono">{{ $kr->kode }}</td><td>{{ $kr->tingkat }}</td><td>{{ $kr->nama }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="color:var(--text-muted);">Belum ada tingkat kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">3. Tahun Ajaran ({{ $tahunAjarans->count() }})</div>
        <form method="POST" action="{{ route('core.tahun_ajaran.store') }}" class="form-grid" style="margin-bottom:12px;">
            @csrf
            <div class="form-group"><label>Kode TA</label><input type="text" name="kode" required placeholder="2026/2027"></div>
            <div class="form-group"><label>Nama TA</label><input type="text" name="nama" required placeholder="Tahun Ajaran 2026/2027"></div>
            <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="tanggal_mulai" required></div>
            <div class="form-group"><label>Tanggal Selesai</label><input type="date" name="tanggal_selesai" required></div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:6px; margin-top:20px;">
                    <input type="checkbox" name="is_aktif" value="1" checked style="width:auto;"> Jadikan Aktif
                </label>
            </div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan TA</button></div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tahun Ajaran</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($tahunAjarans as $ta)
                        <tr>
                            <td><strong>{{ $ta->nama }}</strong> ({{ $ta->kode }})</td>
                            <td><span class="badge {{ $ta->is_aktif ? 'badge-green' : 'badge-gray' }}">{{ $ta->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td>
                                @if(!$ta->is_aktif)
                                    <form method="POST" action="{{ route('core.tahun_ajaran.activate', $ta->ulid) }}">@csrf<button class="btn btn-sm btn-outline">Aktifkan</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="color:var(--text-muted);">Belum ada tahun ajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">4. Semester ({{ $semesters->count() }})</div>
        <form method="POST" action="{{ route('core.semester.store') }}" class="form-grid" style="margin-bottom:12px;">
            @csrf
            <div class="form-group">
                <label>Tahun Ajaran</label>
                <select name="tahun_ajaran_ulid" required>
                    @foreach($tahunAjarans as $ta)
                        <option value="{{ $ta->ulid }}" @selected($ta->is_aktif)>{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Kode Semester</label><input type="text" name="kode" required placeholder="2026-GANJIL"></div>
            <div class="form-group"><label>Nama Semester</label><input type="text" name="nama" required placeholder="Semester Ganjil 2026/2027"></div>
            <div class="form-group">
                <label>Tipe</label>
                <select name="tipe">
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
            </div>
            <div class="form-group"><label>Mulai</label><input type="date" name="tanggal_mulai" required></div>
            <div class="form-group"><label>Selesai</label><input type="date" name="tanggal_selesai" required></div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:6px; margin-top:20px;">
                    <input type="checkbox" name="is_aktif" value="1" checked style="width:auto;"> Jadikan Aktif
                </label>
            </div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Semester</button></div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Semester</th><th>Tipe</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($semesters as $s)
                        <tr>
                            <td>{{ $s->nama }}</td>
                            <td>{{ $s->tipe }}</td>
                            <td><span class="badge {{ $s->is_aktif ? 'badge-green' : 'badge-gray' }}">{{ $s->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td>
                                @if(!$s->is_aktif)
                                    <form method="POST" action="{{ route('core.semester.activate', $s->ulid) }}">@csrf<button class="btn btn-sm btn-outline">Aktifkan</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:var(--text-muted);">Belum ada semester.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-title">5. Mata Pelajaran ({{ $mapelRefs->count() }})</div>
    <form method="POST" action="{{ route('core.mapel_ref.store') }}" class="form-grid" style="margin-bottom:12px;">
        @csrf
        <div class="form-group"><label>Kode Mapel</label><input type="text" name="kode" required placeholder="MTK"></div>
        <div class="form-group"><label>Nama Mata Pelajaran</label><input type="text" name="nama" required placeholder="Matematika Kejuruan"></div>
        <div class="form-group">
            <label>Kelompok</label>
            <select name="kelompok">
                <option value="Umum">Umum</option>
                <option value="Kejuruan">Kejuruan</option>
                <option value="Muatan Lokal">Muatan Lokal</option>
            </select>
        </div>
        <div class="form-group"><label>KKM</label><input type="number" name="kkm" value="75" min="50" max="100" required></div>
        <div class="form-group">
            <label>Jurusan (Opsional)</label>
            <select name="kompetensi_keahlian_ulid">
                <option value="">-- Semua Jurusan --</option>
                @foreach($kompetensis as $k)
                    <option value="{{ $k->ulid }}">{{ $k->kode }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Mapel</button></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama Mata Pelajaran</th><th>Kelompok</th><th>KKM</th></tr></thead>
            <tbody>
                @forelse($mapelRefs as $m)
                    <tr><td class="mono">{{ $m->kode }}</td><td>{{ $m->nama }}</td><td><span class="badge badge-blue">{{ $m->kelompok }}</span></td><td>{{ $m->kkm }}</td></tr>
                @empty
                    <tr><td colspan="4" style="color:var(--text-muted);">Belum ada mata pelajaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
