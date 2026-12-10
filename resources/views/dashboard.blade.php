@extends('layouts.app')

@section('title', 'Beranda Utama')
@section('header', 'Beranda Utama — SIM-KLASTER SMK')

@section('content')
@if(($akademikStats['siswa_aktif'] ?? 0) === 0 && ($sarprasStats['total_aset'] ?? 0) === 0)
<div class="alert alert-info">
    <strong>Database Siap Diisi Data Asli Sekolah:</strong> Saat ini seluruh data contoh sudah dikosongkan. Ikuti urutan pengisian berikut:
    <ol style="margin:6px 0 0; padding-left:18px;">
        <li><strong>Admin:</strong> Isi <em>Data Master Sekolah</em> (Jurusan, Tahun Ajaran, Semester, Kelas, Mata Pelajaran).</li>
        <li><strong>Waka Sarpras:</strong> Isi <em>Ruang &amp; Bengkel</em>, lalu <em>Kategori &amp; Inventaris Aset</em>.</li>
        <li><strong>Guru / Admin:</strong> Isi <em>Guru &amp; Kelas (Rombel)</em>, <em>Data Siswa</em>, <em>Jadwal</em>, serta <em>Nilai &amp; Kehadiran</em>.</li>
        <li><strong>Analisis:</strong> Buka menu <em>Kelompok Profil Siswa</em> atau <em>Prioritas Perawatan Aset</em> untuk menjalankan pengelompokan otomatis.</li>
    </ol>
</div>
@endif

<div class="card">
    <div class="card-title">
        <span>Kondisi 4 Database Terpisah</span>
        <span class="badge badge-gray">
            Semester Aktif: {{ $activeSemester?->nama ?? 'Belum diisi' }}
            @if($lastEtlAt) | Pembaruan Analitik: {{ \Carbon\Carbon::parse($lastEtlAt)->format('d M Y H:i') }} @endif
        </span>
    </div>
    <div class="grid grid-4">
        @foreach($nodes as $nodeKey => $n)
            <div class="kpi" style="background:var(--surface-muted);">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span class="kpi-label">{{ $n['name'] }}</span>
                    <span class="badge {{ $n['status'] === 'online' ? 'badge-green' : 'badge-red' }}">
                        {{ $n['status'] === 'online' ? 'AKTIF' : 'MATI' }}
                    </span>
                </div>
                <div style="font-size:12px; margin-top:6px; color:var(--text-muted);">
                    Database: <span class="mono">{{ $n['database'] }}</span>
                </div>
                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                    Kecepatan respon: {{ $n['latency_ms'] !== null ? $n['latency_ms'].' ms' : 'Tidak terhubung' }}
                    @if($n['outbox_pending'] !== null) | Antrean sinkron: <strong>{{ $n['outbox_pending'] }}</strong> @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

@if(!$akadOnline || !$sarprasOnline || !$analitikOnline)
    <div class="alert alert-warning">
        <strong>Peringatan Koneksi:</strong>
        @if(!$akadOnline) Database Akademik sedang tidak aktif. @endif
        @if(!$sarprasOnline) Database Sarpras sedang tidak aktif — data Akademik tetap dapat digunakan normal. @endif
        @if(!$analitikOnline) Database Analitik sedang tidak aktif — menampilkan hasil ringkasan terakhir yang tersimpan. @endif
    </div>
@endif

<div class="grid grid-4" style="margin-bottom:18px;">
    <div class="kpi">
        <div class="kpi-label">Siswa Aktif</div>
        <div class="kpi-value">{{ $akademikStats['siswa_aktif'] !== null ? number_format($akademikStats['siswa_aktif']) : 'Offline' }}</div>
        <div class="kpi-sub">Guru aktif: {{ $akademikStats['guru_aktif'] ?? '-' }}</div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Jadwal Perlu Dicek</div>
        <div class="kpi-value">{{ $akademikStats['jadwal_tinjauan'] ?? 'Offline' }}</div>
        <div class="kpi-sub">Otomatis ditandai jika ruang ditutup</div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Ruang &amp; Aset Sekolah</div>
        <div class="kpi-value">{{ $sarprasStats['total_aset'] !== null ? number_format($sarprasStats['total_aset']) : 'Offline' }}</div>
        <div class="kpi-sub">Ruang aktif: {{ $sarprasStats['ruang_aktif'] ?? '-' }} | Alat praktik: {{ $sarprasStats['alat_praktik'] ?? '-' }}</div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Aset Rusak / Perlu K3</div>
        <div class="kpi-value" style="color: {{ ($sarprasStats['aset_rusak_k3'] ?? 0) > 0 ? 'var(--rose)' : 'var(--emerald)' }}">
            {{ $sarprasStats['aset_rusak_k3'] ?? 'Offline' }}
        </div>
        <div class="kpi-sub">Total biaya rawat: Rp {{ number_format($sarprasStats['biaya_pemeliharaan'] ?? 0, 0, ',', '.') }}</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">
            <span>Hasil Kelompok Profil Siswa</span>
            @if($usingCachedKlaster) <span class="badge badge-amber">Data Tersimpan</span> @endif
        </div>
        @if($latestSiswaRun)
            @php
                $sRun = is_array($latestSiswaRun) ? (object)$latestSiswaRun : $latestSiswaRun;
                $sCentroids = is_array($latestSiswaRun) ? $latestSiswaRun['centroids'] : $latestSiswaRun->centroids;
                $sLabels = is_array($latestSiswaRun) ? collect($latestSiswaRun['labels'])->keyBy('klaster_no') : $latestSiswaRun->labels->keyBy('klaster_no');
            @endphp
            <p style="margin:0 0 10px; font-size:12px; color:var(--text-muted);">
                Dibagi menjadi <strong>{{ $sRun->k }} kelompok</strong> dari <strong>{{ $sRun->sample_count }} siswa</strong> (Skor pemisahan: <strong>{{ $sRun->silhouette }}</strong>)
            </p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Kelompok</th><th>Nama Kelompok</th><th>Jumlah Siswa</th></tr></thead>
                    <tbody>
                        @foreach($sCentroids as $c)
                            @php $cNo = is_array($c) ? $c['klaster_no'] : $c->klaster_no; $cnt = is_array($c) ? $c['member_count'] : $c->member_count; $lbl = $sLabels->get($cNo); @endphp
                            <tr>
                                <td>Kelompok {{ $cNo + 1 }}</td>
                                <td>{{ is_array($lbl) ? ($lbl['label'] ?? 'Belum diberi nama') : ($lbl->label ?? 'Belum diberi nama') }}</td>
                                <td>{{ $cnt }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:10px;"><a href="{{ route('klaster.index', ['domain' => 'siswa']) }}" class="btn btn-sm">Lihat Grafik &amp; Beri Nama Kelompok</a></div>
        @else
            <p style="color:var(--text-muted); margin:0;">Belum ada analisis kelompok siswa. Isi data siswa, nilai, dan kehadiran terlebih dahulu lalu jalankan analisis.</p>
        @endif
    </div>

    <div class="card">
        <div class="card-title">
            <span>Hasil Prioritas Perawatan Aset</span>
            @if($usingCachedKlaster) <span class="badge badge-amber">Data Tersimpan</span> @endif
        </div>
        @if($latestSarprasRun)
            @php
                $rRun = is_array($latestSarprasRun) ? (object)$latestSarprasRun : $latestSarprasRun;
                $rCentroids = is_array($latestSarprasRun) ? $latestSarprasRun['centroids'] : $latestSarprasRun->centroids;
                $rLabels = is_array($latestSarprasRun) ? collect($latestSarprasRun['labels'])->keyBy('klaster_no') : $latestSarprasRun->labels->keyBy('klaster_no');
            @endphp
            <p style="margin:0 0 10px; font-size:12px; color:var(--text-muted);">
                Dibagi menjadi <strong>{{ $rRun->k }} kelompok</strong> dari <strong>{{ $rRun->sample_count }} aset</strong> (Skor pemisahan: <strong>{{ $rRun->silhouette }}</strong>)
            </p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Kelompok</th><th>Nama Kelompok</th><th>Jumlah Aset</th></tr></thead>
                    <tbody>
                        @foreach($rCentroids as $c)
                            @php $cNo = is_array($c) ? $c['klaster_no'] : $c->klaster_no; $cnt = is_array($c) ? $c['member_count'] : $c->member_count; $lbl = $rLabels->get($cNo); @endphp
                            <tr>
                                <td>Kelompok {{ $cNo + 1 }}</td>
                                <td>{{ is_array($lbl) ? ($lbl['label'] ?? 'Belum diberi nama') : ($lbl->label ?? 'Belum diberi nama') }}</td>
                                <td>{{ $cnt }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:10px;"><a href="{{ route('klaster.index', ['domain' => 'sarpras']) }}" class="btn btn-sm">Lihat Grafik &amp; Prioritas</a></div>
        @else
            <p style="color:var(--text-muted); margin:0;">Belum ada analisis prioritas aset. Isi data ruang dan aset terlebih dahulu lalu jalankan analisis.</p>
        @endif
    </div>
</div>

@if(auth()->user()->hasRole(['admin']))
<div class="card">
    <div class="card-title">
        <span>Riwayat Aktivitas Terbaru</span>
        <span class="badge badge-blue">Antrean Sinkronisasi: {{ $pendingOutboxTotal }}</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Bagian</th><th>Keterangan</th></tr></thead>
            <tbody>
                @forelse($recentAudits as $log)
                    <tr>
                        <td class="mono">{{ $log->created_at?->format('d/m H:i:s') }}</td>
                        <td>{{ $log->user_name }} <span class="badge badge-gray">{{ $log->role_slug }}</span></td>
                        <td class="mono">{{ $log->action }}</td>
                        <td class="mono">{{ $log->node }}.{{ $log->entity_type }}</td>
                        <td>{{ $log->summary }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:var(--text-muted);">Belum ada aktivitas tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
