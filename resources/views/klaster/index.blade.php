@extends('layouts.app')

@section('title', 'Analisis Kelompok (K-Means)')
@section('header', $domain === 'siswa' ? 'Analisis Kelompok Profil Siswa' : 'Analisis Prioritas Perawatan Aset')

@section('content')
<div style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; align-items:center; justify-content:space-between;">
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('klaster.index', ['domain' => 'siswa']) }}" class="btn {{ $domain === 'siswa' ? '' : 'btn-outline' }}">Kelompok Profil Siswa</a>
        <a href="{{ route('klaster.index', ['domain' => 'sarpras']) }}" class="btn {{ $domain === 'sarpras' ? '' : 'btn-outline' }}">Prioritas Perawatan Aset</a>
    </div>
    @if($activeRun)
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('laporan.csv', ['jenis' => $domain === 'sarpras' ? 'klaster_sarpras' : 'klaster_siswa', 'run_ulid' => $activeRun->ulid]) }}" class="btn btn-sm btn-outline">Ekspor CSV</a>
            <a href="{{ route('laporan.print', ['run_ulid' => $activeRun->ulid]) }}" target="_blank" class="btn btn-sm btn-emerald">Cetak / PDF</a>
        </div>
    @endif
</div>

@if($domain === 'siswa')
<div class="alert alert-info">
    <strong>Catatan Privasi &amp; Pendampingan:</strong> Data pribadi siswa disamarkan otomatis sebelum dianalisis. Hasil pengelompokan digunakan sebagai alat bantu pendampingan guru/wali kelas, bukan penilaian mutlak.
</div>
@else
<div class="alert alert-warning">
    <strong>Catatan Analisis Aset:</strong> Jika jumlah aset dalam satu kelompok masih sedikit (<code class="mono">&lt; 30</code>), bandingkan hasil pengelompokan dengan kolom <strong>Pembanding Aturan</strong> agar keputusan perawatan lebih akurat.
</div>
@endif

@if(!$analitikOnline)
    <div class="alert alert-warning">
        <strong>Node 4 (Analitik) Sedang Offline:</strong> Modul operasional tetap berjalan normal. Di bawah ini ditampilkan ringkasan hasil terakhir dari cache aplikasi.
    </div>
    @if($cached)
        <div class="card">
            <div class="card-title">Cache Hasil Klaster Terakhir ({{ strtoupper($domain) }})</div>
            <p>K = <strong>{{ $cached['k'] }}</strong> | Silhouette = <strong>{{ $cached['silhouette'] }}</strong> | Sampel = <strong>{{ $cached['sample_count'] }}</strong> | data_as_of: {{ $cached['data_as_of'] }}</p>
        </div>
    @endif
@else
    @if(($domain === 'siswa' && auth()->user()->hasRole(['admin', 'guru'])) || ($domain === 'sarpras' && auth()->user()->hasRole(['admin', 'waka_sarpras'])))
    <div class="card">
        <div class="card-title">Jalankan Pengelompokan Baru</div>
        <form method="POST" action="{{ $domain === 'siswa' ? route('klaster.run.siswa') : route('klaster.run.sarpras') }}" class="form-grid">
            @csrf
            @if($domain === 'siswa')
                <div class="form-group">
                    <label>Semester Target</label>
                    <select name="semester_ulid" required>
                        @foreach($semesters as $s)
                            <option value="{{ $s->ulid }}" @selected($s->is_aktif)>{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="form-group">
                <label>Mode Penentuan Jumlah Klaster (k)</label>
                <select name="auto_k" id="auto_k_select" onchange="document.getElementById('manual_k_wrap').style.display = this.value === '0' ? 'flex' : 'none';">
                    <option value="1" selected>Auto-K Optimal (Elbow + Silhouette, k=2..6)</option>
                    <option value="0">Tetapkan k Manual</option>
                </select>
            </div>
            <div class="form-group" id="manual_k_wrap" style="display:none;">
                <label>Jumlah Klaster (k)</label>
                <input type="number" name="k" min="2" max="6" value="3">
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn">Jalankan Klasterisasi {{ ucfirst($domain) }}</button>
            </div>
        </form>
    </div>
    @endif

    @if($runs->isNotEmpty())
    <div class="card">
        <div class="card-title">
            <span>Riwayat Run &amp; Perbandingan Antar-Run</span>
        </div>
        <form method="GET" action="{{ route('klaster.index') }}" class="form-grid">
            <input type="hidden" name="domain" value="{{ $domain }}">
            <div class="form-group">
                <label>Run Utama yang Ditampilkan</label>
                <select name="run">
                    @foreach($runs as $r)
                        <option value="{{ $r->ulid }}" @selected($activeRun && $activeRun->ulid === $r->ulid)>
                            {{ $r->finished_at?->format('d/m/Y H:i') }} — k={{ $r->k }}, Sil={{ $r->silhouette }}, n={{ $r->sample_count }} ({{ $r->engine }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Bandingkan Dengan Run Lain (Opsional)</label>
                <select name="compare">
                    <option value="">-- Tidak Dibandingkan --</option>
                    @foreach($runs as $r)
                        <option value="{{ $r->ulid }}" @selected($compareRun && $compareRun->ulid === $r->ulid)>
                            {{ $r->finished_at?->format('d/m/Y H:i') }} — k={{ $r->k }}, Sil={{ $r->silhouette }}, n={{ $r->sample_count }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn btn-outline">Tampilkan / Bandingkan</button>
            </div>
        </form>
    </div>
    @endif

    @if($activeRun)
        @if($activeRun->small_sample_warning)
            <div class="alert alert-warning">
                <strong>Peringatan Ukuran Sampel (n &lt; 30):</strong> Terdapat klaster dengan jumlah anggota di bawah 30 sampel. Gunakan interpretasi centroid dengan hati-hati dan bandingkan dengan skor berbasis aturan (rule-based).
            </div>
        @endif

        <div class="grid grid-4" style="margin-bottom:18px;">
            <div class="kpi"><div class="kpi-label">Jumlah Klaster (k)</div><div class="kpi-value">{{ $activeRun->k }}</div><div class="kpi-sub">Mode: {{ $activeRun->auto_k ? 'Auto Elbow+Silhouette' : 'Manual' }}</div></div>
            <div class="kpi"><div class="kpi-label">Silhouette Score</div><div class="kpi-value" style="color:{{ ($activeRun->silhouette ?? 0) >= 0.35 ? 'var(--emerald)' : 'var(--amber)' }}">{{ $activeRun->silhouette }}</div><div class="kpi-sub">Target indikatif &ge; 0.35</div></div>
            <div class="kpi"><div class="kpi-label">Total Sampel &amp; Inertia</div><div class="kpi-value">{{ number_format($activeRun->sample_count) }}</div><div class="kpi-sub">Inertia: {{ number_format($activeRun->inertia ?? 0, 2) }}</div></div>
            <div class="kpi"><div class="kpi-label">Engine &amp; data_as_of</div><div class="kpi-value" style="font-size:16px;">{{ $activeRun->engine }}</div><div class="kpi-sub">{{ $activeRun->data_as_of?->format('d M Y H:i') }}</div></div>
        </div>

        @if($compareRun)
        <div class="card">
            <div class="card-title">Perbandingan Antar-Run</div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Metrik</th><th>Run Utama ({{ $activeRun->finished_at?->format('d/m H:i') }})</th><th>Run Pembanding ({{ $compareRun->finished_at?->format('d/m H:i') }})</th></tr></thead>
                    <tbody>
                        <tr><td>Engine</td><td class="mono">{{ $activeRun->engine }}</td><td class="mono">{{ $compareRun->engine }}</td></tr>
                        <tr><td>Jumlah Klaster (k)</td><td>{{ $activeRun->k }}</td><td>{{ $compareRun->k }}</td></tr>
                        <tr><td>Silhouette Score</td><td><strong>{{ $activeRun->silhouette }}</strong></td><td><strong>{{ $compareRun->silhouette }}</strong></td></tr>
                        <tr><td>Inertia</td><td>{{ number_format($activeRun->inertia ?? 0, 2) }}</td><td>{{ number_format($compareRun->inertia ?? 0, 2) }}</td></tr>
                        <tr><td>Jumlah Sampel</td><td>{{ $activeRun->sample_count }}</td><td>{{ $compareRun->sample_count }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @php
            $colors = ['#2563eb', '#059669', '#d97706', '#dc2626', '#7c3aed', '#0891b2'];
            $labelMap = $activeRun->labels->keyBy('klaster_no');
        @endphp

        <div class="grid grid-2">
            <div class="card">
                <div class="card-title">Visualisasi Scatter 2D (Proyeksi PCA)</div>
                @php
                    $xs = array_column($scatterPoints, 'pca_x');
                    $ys = array_column($scatterPoints, 'pca_y');
                    $minX = !empty($xs) ? min($xs) : -1;
                    $maxX = !empty($xs) ? max($xs) : 1;
                    $minY = !empty($ys) ? min($ys) : -1;
                    $maxY = !empty($ys) ? max($ys) : 1;
                    $spanX = max(0.001, $maxX - $minX);
                    $spanY = max(0.001, $maxY - $minY);
                @endphp
                <svg viewBox="0 0 520 300" style="width:100%; height:auto; background:#f8fafc; border:1px solid var(--border); border-radius:8px;">
                    <line x1="40" y1="260" x2="500" y2="260" stroke="#cbd5e1" stroke-width="1"/>
                    <line x1="40" y1="20" x2="40" y2="260" stroke="#cbd5e1" stroke-width="1"/>
                    @foreach($scatterPoints as $pt)
                        @php
                            $cx = 50 + ((($pt['pca_x'] - $minX) / $spanX) * 435);
                            $cy = 248 - ((($pt['pca_y'] - $minY) / $spanY) * 215);
                            $cIdx = (int) $pt['klaster_no'];
                            $col = $colors[$cIdx % count($colors)];
                        @endphp
                        <circle cx="{{ round($cx, 1) }}" cy="{{ round($cy, 1) }}" r="4.2" fill="{{ $col }}" fill-opacity="0.78">
                            <title>Klaster {{ $cIdx }} | PCA=({{ $pt['pca_x'] }}, {{ $pt['pca_y'] }})</title>
                        </circle>
                    @endforeach
                    <text x="260" y="286" font-size="11" fill="#475569" text-anchor="middle">Komponen Utama 1 (PCA-1)</text>
                    <text x="15" y="140" font-size="11" fill="#475569" text-anchor="middle" transform="rotate(-90 15 140)">Komponen Utama 2 (PCA-2)</text>
                </svg>
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
                    @foreach($activeRun->centroids as $c)
                        @php $col = $colors[$c->klaster_no % count($colors)]; $lbl = $labelMap->get($c->klaster_no)?->label; @endphp
                        <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px;">
                            <span style="width:10px; height:10px; border-radius:50%; background:{{ $col }}; display:inline-block;"></span>
                            Klaster {{ $c->klaster_no }} {{ $lbl ? "({$lbl})" : '' }}: {{ $c->member_count }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-title">Evaluasi Kandidat K (Elbow Inertia &amp; Silhouette)</div>
                @if(!empty($activeRun->elbow_inertia_json))
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>k</th><th>Inertia (SSE)</th><th>Silhouette Score</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                @foreach($activeRun->elbow_inertia_json as $candK => $metrics)
                                    <tr style="{{ (int)$candK === (int)$activeRun->k ? 'background:var(--primary-soft);' : '' }}">
                                        <td><strong>k = {{ $candK }}</strong></td>
                                        <td class="mono">{{ number_format($metrics['inertia'] ?? 0, 2) }}</td>
                                        <td class="mono"><strong>{{ $metrics['silhouette'] ?? '-' }}</strong></td>
                                        <td>
                                            @if((int)$candK === (int)$activeRun->k)
                                                <span class="badge badge-blue">Terpilih</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p style="color:var(--text-muted);">Run ini dijalankan dengan nilai k manual (k={{ $activeRun->k }}).</p>
                @endif

                @if($domain === 'sarpras' && !empty($activeRun->rule_based_summary_json))
                    <div style="margin-top:14px; padding-top:12px; border-top:1px solid var(--border);">
                        <strong style="font-size:13px;">Pembanding Rule-Based Scoring Sarpras:</strong>
                        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:6px;">
                            @foreach($activeRun->rule_based_summary_json as $rbLabel => $rbCount)
                                <span class="badge {{ str_contains($rbLabel, 'Tinggi') ? 'badge-red' : (str_contains($rbLabel, 'Sedang') ? 'badge-amber' : 'badge-green') }}">
                                    {{ $rbLabel }}: {{ $rbCount }} aset
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-title">Tabel Centroid &amp; Pelabelan Human-in-the-Loop (Tinjau &amp; Beri Label)</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Klaster</th>
                            <th>Anggota</th>
                            <th>Nilai Centroid (Skala Asli)</th>
                            <th>Label &amp; Rekomendasi (Ditetapkan Manusia)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeRun->centroids as $c)
                            @php $lbl = $labelMap->get($c->klaster_no); @endphp
                            <tr>
                                <td>
                                    <strong>Klaster {{ $c->klaster_no }}</strong>
                                    @if($c->small_cluster_warning) <br><span class="badge badge-amber">n &lt; 30</span> @endif
                                </td>
                                <td><strong>{{ $c->member_count }}</strong></td>
                                <td style="font-size:12px;">
                                    @foreach($c->centroid_json as $feat => $val)
                                        <span class="badge badge-gray" style="margin:2px;">{{ $feat }}: <strong>{{ number_format((float)$val, 2) }}</strong></span>
                                    @endforeach
                                </td>
                                <td>
                                    @if($lbl)
                                        <div style="margin-bottom:6px;">
                                            <span class="badge badge-green">{{ $lbl->label }}</span>
                                            <span style="font-size:11px; color:var(--text-muted);">oleh {{ $lbl->ditetapkan_oleh }}</span>
                                            @if($lbl->rekomendasi_tindakan)<br><span style="font-size:12px;">{{ $lbl->rekomendasi_tindakan }}</span>@endif
                                        </div>
                                    @endif
                                    @if(auth()->user()->hasRole(['admin', 'waka_sarpras', 'guru']))
                                    <form method="POST" action="{{ route('klaster.label.store') }}" style="display:flex; gap:6px; flex-wrap:wrap;">
                                        @csrf
                                        <input type="hidden" name="run_ulid" value="{{ $activeRun->ulid }}">
                                        <input type="hidden" name="klaster_no" value="{{ $c->klaster_no }}">
                                        <input type="text" name="label" value="{{ $lbl?->label }}" placeholder="Misal: Stabil Tinggi / Butuh Pendampingan" required style="width:200px;">
                                        <input type="text" name="rekomendasi_tindakan" value="{{ $lbl?->rekomendasi_tindakan }}" placeholder="Tindak lanjut..." style="width:210px;">
                                        <button type="submit" class="btn btn-sm">Simpan Label</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Distribusi Anggota Klaster ({{ $members->total() }} entitas)</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Entitas</th>
                            <th>Klaster</th>
                            <th>Jarak ke Centroid</th>
                            <th>PCA (X, Y)</th>
                            <th>Fitur Ringkas</th>
                            @if($domain === 'sarpras')<th>Rule-Based</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($members as $m)
                            @php $snap = $m->fitur_snapshot_json ?? []; @endphp
                            <tr>
                                <td>
                                    @if($domain === 'siswa')
                                        @php $idInfo = $identityMap[$m->entitas_id] ?? null; @endphp
                                        @if($idInfo)
                                            <strong>{{ $idInfo['nama'] }}</strong> ({{ $idInfo['nis'] }})<br>
                                            <span class="mono" style="font-size:11px; color:var(--text-muted);">Pseudonim: {{ substr($m->entitas_id, 0, 14) }}...</span>
                                        @else
                                            <span class="mono">{{ substr($m->entitas_id, 0, 16) }}...</span>
                                        @endif
                                    @else
                                        <strong>{{ $snap['kode_aset'] ?? '-' }} — {{ $snap['nama_aset'] ?? $m->entitas_id }}</strong><br>
                                        <span style="font-size:12px; color:var(--text-muted);">{{ $snap['ruang_nama'] ?? '-' }}</span>
                                    @endif
                                </td>
                                <td>
                                    @php $lbl = $labelMap->get($m->klaster_no); @endphp
                                    <span class="badge badge-blue">Klaster {{ $m->klaster_no }} {{ $lbl ? "({$lbl->label})" : '' }}</span>
                                </td>
                                <td class="mono">{{ $m->jarak_ke_centroid }}</td>
                                <td class="mono">({{ $m->pca_x }}, {{ $m->pca_y }})</td>
                                <td style="font-size:12px;">
                                    @if($domain === 'siswa')
                                        Rata: <strong>{{ $snap['rata_nilai'] ?? '-' }}</strong> | Hadir: <strong>{{ $snap['persen_hadir'] ?? '-' }}%</strong> | Alpa: {{ $snap['jumlah_alpa'] ?? 0 }} | Praktik: {{ $snap['nilai_praktik_rata'] ?? '-' }}
                                    @else
                                        Umur: {{ $snap['umur_aset'] ?? '-' }} th | Kondisi: <strong>{{ $snap['skor_kondisi_terakhir'] ?? '-' }}/5</strong> | Rusak 12bln: {{ $snap['jumlah_rusak_12bln'] ?? 0 }}
                                    @endif
                                </td>
                                @if($domain === 'sarpras')
                                    <td><span class="badge {{ str_contains((string)$m->rule_based_prioritas, 'Tinggi') ? 'badge-red' : (str_contains((string)$m->rule_based_prioritas, 'Sedang') ? 'badge-amber' : 'badge-green') }}">{{ $m->rule_based_prioritas }}</span></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $members->links() }}</div>
        </div>
    @else
        <div class="card"><p style="margin:0; color:var(--text-muted);">Belum ada riwayat run klasterisasi untuk domain {{ $domain }}. Klik tombol "Jalankan Klasterisasi" di atas untuk memulai.</p></div>
    @endif
@endif
@endsection
