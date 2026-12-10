@extends('layouts.app')

@section('title', 'Nilai & Presensi')
@section('header', 'Input & Rekap Nilai + Presensi (Node 2 Akademik)')

@section('content')
<div class="grid grid-4" style="margin-bottom:18px;">
    <div class="kpi"><div class="kpi-label">Hadir (H)</div><div class="kpi-value" style="color:var(--emerald)">{{ number_format($rekapPresensi['H'] ?? 0) }}</div></div>
    <div class="kpi"><div class="kpi-label">Izin (I)</div><div class="kpi-value">{{ number_format($rekapPresensi['I'] ?? 0) }}</div></div>
    <div class="kpi"><div class="kpi-label">Sakit (S)</div><div class="kpi-value">{{ number_format($rekapPresensi['S'] ?? 0) }}</div></div>
    <div class="kpi"><div class="kpi-label">Alpa (A)</div><div class="kpi-value" style="color:var(--rose)">{{ number_format($rekapPresensi['A'] ?? 0) }}</div></div>
</div>

@if(auth()->user()->hasRole(['admin', 'guru']))
<div class="grid grid-2">
    <div class="card">
        <div class="card-title">Input Nilai Siswa</div>
        <form method="POST" action="{{ route('akademik.nilai.store') }}" class="form-grid">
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
                <label>Semester</label>
                <select name="semester_ulid" required>
                    @foreach($replicas['semester'] as $s)
                        <option value="{{ $s->ulid }}" @selected($s->ulid === $semesterUlid)>{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Siswa</label>
                <select name="siswa_ulid" required>
                    @foreach($siswas as $sw)
                        <option value="{{ $sw->ulid }}">{{ $sw->nis }} — {{ $sw->nama }}</option>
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
                <label>Jenis</label>
                <select name="jenis">
                    <option value="uh">Ulangan Harian</option>
                    <option value="tugas">Tugas</option>
                    <option value="uts">UTS</option>
                    <option value="uas">UAS</option>
                    <option value="praktik">Praktik SMK</option>
                </select>
            </div>
            <div class="form-group">
                <label>Skor (0–100)</label>
                <input type="number" step="0.01" min="0" max="100" name="skor" required>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn">Simpan Nilai</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Catat Presensi Harian</div>
        <form method="POST" action="{{ route('akademik.presensi.store') }}" class="form-grid">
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
                <label>Semester</label>
                <select name="semester_ulid" required>
                    @foreach($replicas['semester'] as $s)
                        <option value="{{ $s->ulid }}" @selected($s->ulid === $semesterUlid)>{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Siswa</label>
                <select name="siswa_ulid" required>
                    @foreach($siswas as $sw)
                        <option value="{{ $sw->ulid }}">{{ $sw->nis }} — {{ $sw->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Tanggal</label>
                <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="H">Hadir (H)</option>
                    <option value="I">Izin (I)</option>
                    <option value="S">Sakit (S)</option>
                    <option value="A">Alpa (A)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan" placeholder="Opsional">
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn btn-emerald">Simpan Presensi</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="card-title">
        <span>Rekap Nilai Per Mapel</span>
        <form method="GET" style="display:flex; gap:8px;">
            <select name="semester_ulid" style="width:220px;">
                @foreach($replicas['semester'] as $s)
                    <option value="{{ $s->ulid }}" @selected($s->ulid === $semesterUlid)>{{ $s->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline">Pilih Semester</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Mata Pelajaran</th><th>KKM</th><th>Jumlah</th><th>Rata-rata</th><th>Di Bawah KKM</th></tr></thead>
            <tbody>
                @forelse($rekapMapel as $r)
                    <tr>
                        <td class="mono">{{ $r->kode }}</td>
                        <td>{{ $r->nama }}</td>
                        <td>{{ $r->kkm }}</td>
                        <td>{{ $r->jumlah_nilai }}</td>
                        <td><strong>{{ $r->rata_skor }}</strong></td>
                        <td><span class="badge {{ $r->dibawah_kkm > 0 ? 'badge-amber' : 'badge-green' }}">{{ $r->dibawah_kkm }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--text-muted);">Belum ada rekap nilai pada semester ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">Entri Nilai Terbaru</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Siswa</th><th>Mapel</th><th>Jenis</th><th>Skor</th></tr></thead>
                <tbody>
                    @foreach($nilaiTerbaru as $n)
                        @php $sw = $siswaMap->get($n->siswa_ulid); @endphp
                        <tr>
                            <td>{{ $sw ? "{$sw->nis} — {$sw->nama}" : $n->siswa_ulid }}</td>
                            <td>{{ $mapelMap->get($n->mapel_ref_ulid)?->kode ?? '-' }}</td>
                            <td><span class="badge badge-gray">{{ strtoupper($n->jenis) }}</span></td>
                            <td><strong style="color:{{ $n->skor < $n->kkm ? 'var(--rose)' : 'var(--emerald)' }}">{{ $n->skor }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $nilaiTerbaru->links() }}</div>
    </div>

    <div class="card">
        <div class="card-title">Presensi Terbaru</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tanggal</th><th>Siswa</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($presensis as $p)
                        @php $sw = $siswaMap->get($p->siswa_ulid); @endphp
                        <tr>
                            <td class="mono">{{ $p->tanggal?->format('Y-m-d') }}</td>
                            <td>{{ $sw ? "{$sw->nis} — {$sw->nama}" : $p->siswa_ulid }}</td>
                            <td><span class="badge {{ $p->status === 'H' ? 'badge-green' : ($p->status === 'A' ? 'badge-red' : 'badge-amber') }}">{{ $p->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $presensis->links() }}</div>
    </div>
</div>
@endsection
