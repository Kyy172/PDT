@extends('layouts.app')

@section('title', 'Data Siswa — Node 2 Akademik')
@section('header', 'Data Siswa SMK (Node 2 Akademik · Kepatuhan UU PDP)')

@section('content')
<div class="alert alert-info">
    <strong>Perlindungan Data Pribadi (UU PDP No. 27/2022):</strong> NIK, alamat, dan kontak orang tua disimpan terenkripsi (<code class="mono">AES-256</code>) di Node 2 Akademik dan disamarkan di tampilan daftar. Pembukaan data tercatat otomatis di Audit Log.
</div>

@if(auth()->user()->hasRole(['admin', 'guru']))
<div class="card">
    <div class="card-title">Tambah Siswa Baru</div>
    <form method="POST" action="{{ route('akademik.siswa.store') }}" class="form-grid">
        @csrf
        <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" required placeholder="20261001">
        </div>
        <div class="form-group">
            <label>NISN</label>
            <input type="text" name="nisn" placeholder="0081234567">
        </div>
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" required>
        </div>
        <div class="form-group">
            <label>Jenis Kelamin</label>
            <select name="jk" required>
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tgl_lahir" required>
        </div>
        <div class="form-group">
            <label>Kompetensi Keahlian</label>
            <select name="kompetensi_keahlian_ulid">
                <option value="">-- Pilih Jurusan --</option>
                @foreach($replicas['kompetensi'] as $k)
                    <option value="{{ $k->ulid }}">{{ $k->kode }} — {{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>NIK (Terenkripsi)</label>
            <input type="text" name="nik_encrypted" placeholder="327501...">
        </div>
        <div class="form-group">
            <label>Kontak Ortu (Terenkripsi)</label>
            <input type="text" name="kontak_ortu_encrypted" placeholder="0812...">
        </div>
        <div class="form-group">
            <label>Alamat (Terenkripsi)</label>
            <input type="text" name="alamat_encrypted" placeholder="Jl. ...">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="aktif">Aktif</option>
                <option value="lulus">Lulus</option>
                <option value="pindah">Pindah</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <button type="submit" class="btn">Simpan Siswa</button>
        </div>
    </form>
</div>
@endif

<div class="card">
    <div class="card-title">
        <span>Daftar Siswa ({{ $siswas->total() }} rekaman)</span>
        <form method="GET" style="display:flex; gap:8px; align-items:center;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIS / Nama..." style="width:190px;">
            <select name="kompetensi" style="width:170px;">
                <option value="">Semua Jurusan</option>
                @foreach($replicas['kompetensi'] as $k)
                    <option value="{{ $k->ulid }}" @selected(request('kompetensi') === $k->ulid)>{{ $k->kode }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline">Filter</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>JK</th>
                    <th>Kompetensi</th>
                    <th>Data Pribadi (UU PDP)</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswas as $s)
                    <tr>
                        <td class="mono">{{ $s->nis }}</td>
                        <td><strong>{{ $s->nama }}</strong><br><span class="mono" style="color:var(--text-muted);">{{ $s->ulid }}</span></td>
                        <td>{{ $s->jk }}</td>
                        <td><span class="badge badge-blue">{{ $s->kompetensi_nama }}</span></td>
                        <td style="font-size:12px;">
                            @if($revealedId === $s->ulid)
                                <span class="badge badge-amber">Terbuka (Diaudit)</span><br>
                                NIK: <span class="mono">{{ $s->nik_encrypted ?? '-' }}</span><br>
                                HP: <span class="mono">{{ $s->kontak_ortu_encrypted ?? '-' }}</span><br>
                                Alamat: {{ $s->alamat_encrypted ?? '-' }}
                            @else
                                NIK: <span class="mono">{{ $s->nik_masked }}</span><br>
                                HP: <span class="mono">{{ $s->kontak_masked }}</span><br>
                                Alamat: {{ $s->alamat_masked }}
                            @endif
                        </td>
                        <td><span class="badge {{ $s->status === 'aktif' ? 'badge-green' : 'badge-gray' }}">{{ $s->status }}</span></td>
                        <td>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                @if(auth()->user()->hasRole(['admin', 'guru']))
                                    <form method="POST" action="{{ route('akademik.siswa.reveal', $s->ulid) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline">Buka PDP</button>
                                    </form>
                                @endif
                                @if(auth()->user()->hasRole(['admin']))
                                    <form method="POST" action="{{ route('akademik.siswa.destroy', $s->ulid) }}" onsubmit="return confirm('Soft-delete siswa ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Nonaktifkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:var(--text-muted);">Tidak ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $siswas->links() }}</div>
</div>
@endsection
