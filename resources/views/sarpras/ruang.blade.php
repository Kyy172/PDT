@extends('layouts.app')

@section('title', 'Ruang & Bengkel')
@section('header', 'Ruang, Lab & Bengkel SMK (Node 3 Sarpras)')

@section('content')
@if(auth()->user()->hasRole(['admin', 'waka_sarpras']))
<div class="card">
    <div class="card-title">Tambah Ruang / Bengkel / Lab (Otomatis Replikasi Outbox ke ruang_ref Node Akademik)</div>
    <form method="POST" action="{{ route('sarpras.ruang.store') }}" class="form-grid">
        @csrf
        <div class="form-group"><label>Kode Ruang</label><input type="text" name="kode" required placeholder="BKL-TJKT-01"></div>
        <div class="form-group"><label>Nama Ruang</label><input type="text" name="nama" required placeholder="Bengkel Fiber Optik"></div>
        <div class="form-group">
            <label>Jenis</label>
            <select name="jenis">
                <option value="kelas">Kelas</option>
                <option value="lab">Lab</option>
                <option value="bengkel">Bengkel SMK</option>
                <option value="gudang">Gudang</option>
                <option value="kantor">Kantor</option>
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
        <div class="form-group"><label>Kapasitas</label><input type="number" name="kapasitas" value="32" required></div>
        <div class="form-group"><label>Jam Tersedia / Minggu</label><input type="number" step="0.5" name="jam_tersedia_mingguan" value="40" required></div>
        <div class="form-group"><label>Jam Terpakai / Minggu</label><input type="number" step="0.5" name="jam_terpakai_mingguan" value="20"></div>
        <div class="form-group">
            <label>Status K3</label>
            <select name="status_k3">
                <option value="layak">Layak</option>
                <option value="perlu_perbaikan">Perlu Perbaikan</option>
                <option value="berbahaya">Berbahaya</option>
            </select>
        </div>
        <div class="form-group">
            <label>Status Operasional</label>
            <select name="status">
                <option value="aktif">Aktif</option>
                <option value="perbaikan">Perbaikan</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <button type="submit" class="btn">Simpan Ruang</button>
        </div>
    </form>
</div>
@endif

<div class="card">
    <div class="card-title">Daftar Ruang &amp; Bengkel ({{ $ruangs->total() }})</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama Ruang</th><th>Jenis &amp; Jurusan</th><th>Utilisasi</th><th>K3</th><th>Status</th><th>Ubah Status (Outbox)</th></tr></thead>
            <tbody>
                @foreach($ruangs as $r)
                    <tr>
                        <td class="mono">{{ $r->kode }}</td>
                        <td><strong>{{ $r->nama }}</strong><br><span style="font-size:11px; color:var(--text-muted);">Kapasitas: {{ $r->kapasitas }} org</span></td>
                        <td>{{ ucfirst($r->jenis) }} <span class="badge badge-blue">{{ $kompetensiMap->get($r->kompetensi_keahlian_ulid)?->kode ?? 'Umum' }}</span></td>
                        <td>{{ $r->jam_terpakai_mingguan }} / {{ $r->jam_tersedia_mingguan }} jam</td>
                        <td><span class="badge {{ $r->status_k3 === 'layak' ? 'badge-green' : ($r->status_k3 === 'berbahaya' ? 'badge-red' : 'badge-amber') }}">{{ $r->status_k3 }}</span></td>
                        <td><span class="badge {{ $r->status === 'aktif' ? 'badge-green' : 'badge-red' }}">{{ $r->status }}</span></td>
                        <td>
                            @if(auth()->user()->hasRole(['admin', 'waka_sarpras']))
                                <form method="POST" action="{{ route('sarpras.ruang.status', $r->ulid) }}" style="display:flex; gap:6px; flex-wrap:wrap;">
                                    @csrf
                                    <select name="status" style="width:110px;">
                                        <option value="aktif" @selected($r->status === 'aktif')>aktif</option>
                                        <option value="perbaikan" @selected($r->status === 'perbaikan')>perbaikan</option>
                                        <option value="nonaktif" @selected($r->status === 'nonaktif')>nonaktif</option>
                                    </select>
                                    <select name="status_k3" style="width:125px;">
                                        <option value="layak" @selected($r->status_k3 === 'layak')>layak</option>
                                        <option value="perlu_perbaikan" @selected($r->status_k3 === 'perlu_perbaikan')>perlu_perbaikan</option>
                                        <option value="berbahaya" @selected($r->status_k3 === 'berbahaya')>berbahaya</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline">Update</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $ruangs->links() }}</div>
</div>
@endsection
