@extends('layouts.app')

@section('title', 'Aset & Alat Praktik')
@section('header', 'Aset, Alat Praktik SMK, Kondisi & Pemeliharaan K3 (Node 3)')

@section('content')
@if(auth()->user()->hasRole(['admin', 'waka_sarpras']))
<div class="card">
    <div class="card-title">1. Tambah Kategori Aset ({{ $kategoris->count() }} kategori)</div>
    <form method="POST" action="{{ route('sarpras.kategori.store') }}" class="form-grid">
        @csrf
        <div class="form-group"><label>Kode Kategori</label><input type="text" name="kode" required placeholder="KOMP"></div>
        <div class="form-group"><label>Nama Kategori</label><input type="text" name="nama" required placeholder="Komputer & Jaringan"></div>
        <div class="form-group"><label>Umur Ekonomis (Tahun)</label><input type="number" name="umur_ekonomis_tahun" value="5" min="1" max="50" required></div>
        <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Kategori</button></div>
    </form>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">2. Tambah Aset / Alat Praktik</div>
        <form method="POST" action="{{ route('sarpras.aset.store') }}" class="form-grid">
            @csrf
            <div class="form-group"><label>Kode Aset</label><input type="text" name="kode" required placeholder="AST-2026-001"></div>
            <div class="form-group"><label>Nama Aset</label><input type="text" name="nama" required placeholder="Fusion Splicer"></div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori_ulid" required>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->ulid }}">{{ $kat->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Ruang / Bengkel</label>
                <select name="ruang_ulid" required>
                    @foreach($ruangs as $ru)
                        <option value="{{ $ru->ulid }}">{{ $ru->kode }} — {{ $ru->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Kompetensi Keahlian</label>
                <select name="kompetensi_keahlian_ulid">
                    <option value="">-- Umum --</option>
                    @foreach($kompetensiList as $k)
                        <option value="{{ $k->ulid }}">{{ $k->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Tahun Perolehan</label><input type="number" name="tahun_perolehan" value="{{ date('Y') }}" required></div>
            <div class="form-group"><label>Nilai Perolehan (Rp)</label><input type="number" name="nilai_perolehan" value="5000000" required></div>
            <div class="form-group">
                <label>Status K3</label>
                <select name="status_k3">
                    <option value="aman">Aman</option>
                    <option value="waspada">Waspada</option>
                    <option value="tidak_layak">Tidak Layak</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status Aset</label>
                <select name="status">
                    <option value="tersedia">Tersedia</option>
                    <option value="dipinjam">Dipinjam</option>
                    <option value="rusak">Rusak</option>
                    <option value="perbaikan">Perbaikan</option>
                </select>
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:6px; margin-top:20px;">
                    <input type="checkbox" name="is_alat_praktik" value="1" style="width:auto;"> Alat Praktik SMK
                </label>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn">Simpan Aset</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Catat Kondisi Aset (1-5) &amp; Pemeliharaan / Kalibrasi</div>
        <form method="POST" action="{{ route('sarpras.kondisi.store') }}" class="form-grid" style="margin-bottom:14px; padding-bottom:14px; border-bottom:1px solid var(--border);">
            @csrf
            <div class="form-group">
                <label>Pilih Aset</label>
                <select name="aset_ulid" required>
                    @foreach($allAsetForSelect as $a)
                        <option value="{{ $a->ulid }}">{{ $a->kode }} — {{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required></div>
            <div class="form-group">
                <label>Skor Kondisi (1=Rusak Berat .. 5=Prima)</label>
                <select name="skor_kondisi">
                    <option value="5">5 — Prima</option>
                    <option value="4">4 — Baik</option>
                    <option value="3">3 — Cukup (Waspada)</option>
                    <option value="2">2 — Rusak Ringan</option>
                    <option value="1">1 — Rusak Berat</option>
                </select>
            </div>
            <div class="form-group"><label>Catatan</label><input type="text" name="catatan" placeholder="Hasil inspeksi"></div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-amber">Catat Kondisi</button></div>
        </form>

        @if(auth()->user()->hasRole(['admin', 'waka_sarpras']))
        <form method="POST" action="{{ route('sarpras.pemeliharaan.store') }}" class="form-grid">
            @csrf
            <div class="form-group">
                <label>Aset (Pemeliharaan / K3)</label>
                <select name="aset_ulid" required>
                    @foreach($allAsetForSelect as $a)
                        <option value="{{ $a->ulid }}">{{ $a->kode }} — {{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required></div>
            <div class="form-group">
                <label>Jenis</label>
                <select name="jenis">
                    <option value="preventif">Preventif</option>
                    <option value="korektif">Korektif (Perbaikan)</option>
                    <option value="kalibrasi">Kalibrasi Alat</option>
                    <option value="k3">Inspeksi K3</option>
                </select>
            </div>
            <div class="form-group"><label>Deskripsi</label><input type="text" name="deskripsi" required></div>
            <div class="form-group"><label>Biaya (Rp)</label><input type="number" name="biaya" value="250000" required></div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="selesai">Selesai</option>
                    <option value="proses">Proses</option>
                    <option value="dijadwalkan">Dijadwalkan</option>
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-emerald">Catat Pemeliharaan</button></div>
        </form>
        @endif
    </div>
</div>
@endif

<div class="card">
    <div class="card-title">
        <span>Inventaris Aset &amp; Alat Praktik ({{ $asets->total() }})</span>
        <form method="GET" style="display:flex; gap:8px; align-items:center;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode/nama..." style="width:180px;">
            <label style="display:flex; align-items:center; gap:4px; font-weight:normal;">
                <input type="checkbox" name="alat_praktik" value="1" @checked(request()->boolean('alat_praktik')) style="width:auto;"> Alat Praktik Saja
            </label>
            <button type="submit" class="btn btn-sm btn-outline">Filter</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama Aset</th><th>Kategori &amp; Ruang</th><th>Tahun / Nilai</th><th>K3</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($asets as $a)
                    <tr>
                        <td class="mono">{{ $a->kode }}</td>
                        <td>
                            <strong>{{ $a->nama }}</strong>
                            @if($a->is_alat_praktik) <span class="badge badge-blue">Alat Praktik</span> @endif
                        </td>
                        <td>{{ $a->kategori?->nama ?? '-' }}<br><span style="font-size:12px; color:var(--text-muted);">{{ $a->ruang?->nama ?? '-' }}</span></td>
                        <td>{{ $a->tahun_perolehan }}<br><span class="mono">Rp {{ number_format($a->nilai_perolehan, 0, ',', '.') }}</span></td>
                        <td><span class="badge {{ $a->status_k3 === 'aman' ? 'badge-green' : ($a->status_k3 === 'tidak_layak' ? 'badge-red' : 'badge-amber') }}">{{ $a->status_k3 }}</span></td>
                        <td><span class="badge {{ $a->status === 'tersedia' ? 'badge-green' : ($a->status === 'rusak' ? 'badge-red' : 'badge-amber') }}">{{ $a->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $asets->links() }}</div>
</div>
@endsection
