@extends('layouts.app')

@section('title', 'Guru, Kelas & Jadwal')
@section('header', 'Guru, Kelas (Rombel) & Jadwal Pelajaran')

@section('content')
@if(auth()->user()->hasRole(['admin', 'guru']))
<div class="grid grid-2">
    <div class="card">
        <div class="card-title">1. Tambah Data Guru ({{ $gurus->count() }})</div>
        <form method="POST" action="{{ route('akademik.guru.store') }}" class="form-grid">
            @csrf
            <div class="form-group"><label>NIP / NUPTK</label><input type="text" name="nip" required placeholder="198501012010011001"></div>
            <div class="form-group"><label>Nama Guru</label><input type="text" name="nama" required placeholder="Budi Santoso, S.Pd"></div>
            <div class="form-group">
                <label>Jenis PTK</label>
                <select name="jenis_ptk">
                    <option value="Guru Mapel">Guru Mapel</option>
                    <option value="Guru Produktif">Guru Produktif</option>
                    <option value="Guru BK">Guru BK</option>
                    <option value="Kepala Bengkel">Kepala Bengkel</option>
                </select>
            </div>
            <div class="form-group">
                <label>Jurusan (Opsional)</label>
                <select name="kompetensi_keahlian_ulid">
                    <option value="">-- Umum --</option>
                    @foreach($replicas['kompetensi'] as $k)
                        <option value="{{ $k->ulid }}">{{ $k->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Guru</button></div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">2. Tambah Kelas / Rombel ({{ $rombels->count() }})</div>
        <form method="POST" action="{{ route('akademik.rombel.store') }}" class="form-grid">
            @csrf
            <div class="form-group">
                <label>Tahun Ajaran</label>
                <select name="tahun_ajaran_ulid" required>
                    @foreach($replicas['tahun_ajaran'] as $ta)
                        <option value="{{ $ta->ulid }}" @selected($ta->is_aktif)>{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Tingkat Referensi</label>
                <select name="kelas_ref_ulid" required>
                    @foreach($replicas['kelas_ref'] as $kr)
                        <option value="{{ $kr->ulid }}">{{ $kr->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Jurusan</label>
                <select name="kompetensi_keahlian_ulid">
                    @foreach($replicas['kompetensi'] as $k)
                        <option value="{{ $k->ulid }}">{{ $k->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Nama Kelas / Rombel</label><input type="text" name="nama" required placeholder="X TJKT 1"></div>
            <div class="form-group">
                <label>Tingkat</label>
                <select name="tingkat">
                    <option value="10">10 (X)</option>
                    <option value="11">11 (XI)</option>
                    <option value="12">12 (XII)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Wali Kelas</label>
                <select name="wali_guru_ulid">
                    <option value="">-- Pilih Guru --</option>
                    @foreach($gurus as $g)
                        <option value="{{ $g->ulid }}">{{ $g->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn btn-sm">Simpan Rombel</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-title">3. Buat Jadwal Pelajaran</div>
    <form method="POST" action="{{ route('akademik.jadwal.store') }}" class="form-grid">
        @csrf
        <div class="form-group">
            <label>Semester</label>
            <select name="semester_ulid" required>
                @foreach($replicas['semester'] as $s)
                    <option value="{{ $s->ulid }}" @selected($s->is_aktif)>{{ $s->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Kelas / Rombel</label>
            <select name="rombel_ulid" required>
                @foreach($rombels as $r)
                    <option value="{{ $r->ulid }}">{{ $r->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Mata Pelajaran</label>
            <select name="mapel_ref_ulid" required>
                @foreach($replicas['mapel_ref'] as $m)
                    <option value="{{ $m->ulid }}">{{ $m->kode }} — {{ $m->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Guru Pengampu</label>
            <select name="guru_ulid" required>
                @foreach($gurus as $g)
                    <option value="{{ $g->ulid }}">{{ $g->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Ruang / Bengkel</label>
            <select name="ruang_ref_ulid" required>
                @foreach($replicas['ruang_ref'] as $ru)
                    <option value="{{ $ru->ulid }}">{{ $ru->kode }} — {{ $ru->nama }} ({{ $ru->status }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Hari</label>
            <select name="hari" required>
                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                    <option value="{{ $h }}">{{ $h }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group"><label>Jam Mulai</label><input type="time" name="jam_mulai" value="07:30" required></div>
        <div class="form-group"><label>Jam Selesai</label><input type="time" name="jam_selesai" value="09:00" required></div>
        <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn">Simpan Jadwal</button></div>
    </form>
</div>
@endif

<div class="card">
    <div class="card-title">Daftar Jadwal Pelajaran</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Hari &amp; Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru</th>
                    <th>Ruang</th>
                    <th>Status Ruang</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwals as $j)
                    <tr style="{{ $j->perlu_tinjauan ? 'background:#fffbeb;' : '' }}">
                        <td><strong>{{ $j->hari }}</strong><br><span class="mono">{{ $j->jam_mulai }} - {{ $j->jam_selesai }}</span></td>
                        <td>{{ $rombels->get($j->rombel_ulid)?->nama ?? '-' }}</td>
                        <td>{{ $mapelMap->get($j->mapel_ref_ulid)?->nama ?? '-' }}</td>
                        <td>{{ $gurus->get($j->guru_ulid)?->nama ?? '-' }}</td>
                        <td>
                            @php $ru = $ruangMap->get($j->ruang_ref_ulid); @endphp
                            {{ $ru?->nama ?? '-' }}
                            @if($ru)
                                <span class="badge {{ $ru->status === 'aktif' ? 'badge-green' : 'badge-red' }}">{{ $ru->status }}</span>
                            @endif
                        </td>
                        <td>
                            @if($j->perlu_tinjauan)
                                <span class="badge badge-amber">Perlu Dicek</span><br>
                                <span style="font-size:11px; color:#92400e;">{{ $j->catatan_tinjauan }}</span>
                            @else
                                <span class="badge badge-green">Normal</span>
                            @endif
                        </td>
                        <td>
                            @if($j->perlu_tinjauan && auth()->user()->hasRole(['admin', 'guru']))
                                <form method="POST" action="{{ route('akademik.jadwal.resolve', $j->ulid) }}" style="display:flex; gap:6px;">
                                    @csrf
                                    <select name="ruang_ref_ulid" style="width:150px;">
                                        @foreach($replicas['ruang_ref']->where('status', 'aktif') as $ruAktif)
                                            <option value="{{ $ruAktif->ulid }}">{{ $ruAktif->kode }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-emerald">Pindah &amp; Selesai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:var(--text-muted);">Belum ada jadwal pelajaran. Pastikan Ruang (Sarpras), Guru, dan Rombel sudah terisi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $jadwals->links() }}</div>
</div>
@endsection
