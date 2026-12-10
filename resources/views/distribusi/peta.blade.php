@extends('layouts.app')

@section('title', 'Peta Distribusi & Backup')
@section('header', 'Peta Distribusi 4-Node MySQL, Outbox/Inbox & Backup')

@section('content')
<div class="card">
    <div class="card-title">Kontrol Sinkronisasi, ETL &amp; Backup 4 Node</div>
    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <form method="POST" action="{{ route('distribusi.sync') }}">
            @csrf
            <button type="submit" class="btn">Proses Outbox &rarr; Inbox</button>
        </form>
        <form method="POST" action="{{ route('distribusi.etl') }}">
            @csrf
            <button type="submit" class="btn btn-emerald">Jalankan ETL ke Node 4</button>
        </form>
        <form method="POST" action="{{ route('core.backup.run') }}">
            @csrf
            <button type="submit" class="btn btn-amber">Backup 4 Node (mysqldump)</button>
        </form>
        @foreach(['core', 'akademik', 'sarpras', 'analitik'] as $bNode)
            <form method="POST" action="{{ route('core.backup.verify', $bNode) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline">Uji Restore {{ strtoupper($bNode) }}</button>
            </form>
        @endforeach
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:18px;">
    @foreach($nodes as $nodeKey => $n)
        <div class="card" style="margin:0;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <strong>{{ $n['name'] }}</strong>
                <span class="badge {{ $n['status'] === 'online' ? 'badge-green' : 'badge-red' }}">{{ strtoupper($n['status']) }}</span>
            </div>
            <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">
                {{ $n['role'] }}<br>
                DB: <span class="mono">{{ $n['database'] }}</span> ({{ $n['host'] }}:{{ $n['port'] }})<br>
                Latency: <strong>{{ $n['latency_ms'] !== null ? $n['latency_ms'].' ms' : 'N/A' }}</strong><br>
                Outbox Pending: <strong>{{ $n['outbox_pending'] ?? '-' }}</strong> | Failed: <strong>{{ $n['outbox_failed'] ?? '-' }}</strong>
            </div>
            <form method="POST" action="{{ route('distribusi.simulate', $nodeKey) }}">
                @csrf
                @if($n['simulated'])
                    <input type="hidden" name="down" value="0">
                    <button type="submit" class="btn btn-sm btn-emerald" style="width:100%;">Pulihkan Node (Online)</button>
                @else
                    <input type="hidden" name="down" value="1">
                    <button type="submit" class="btn btn-sm btn-outline" style="width:100%;">Simulasikan Node Mati</button>
                @endif
            </form>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-title">Alokasi Entitas per Node (DataLocator)</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Entitas / Tabel</th><th>Node Koneksi</th><th>Status Node</th><th>Jumlah Baris</th><th>Latency</th></tr></thead>
            <tbody>
                @foreach($distributionMap as $row)
                    <tr>
                        <td class="mono">{{ $row['entity'] }}</td>
                        <td>{{ $row['node_name'] }} (<span class="mono">{{ $row['node'] }}</span>)</td>
                        <td><span class="badge {{ $row['status'] === 'online' ? 'badge-green' : 'badge-red' }}">{{ $row['status'] }}</span></td>
                        <td class="mono">{{ $row['row_count'] !== null ? number_format($row['row_count']) : '-' }}</td>
                        <td class="mono">{{ $row['latency_ms'] !== null ? $row['latency_ms'].' ms' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-title">Log Event Outbox Terbaru</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Event ID</th><th>Sumber &rarr; Target</th><th>Tipe</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($outboxEvents as $ev)
                        <tr>
                            <td class="mono" style="font-size:11px;">{{ $ev->event_id }}</td>
                            <td class="mono">{{ $ev->source_node }} &rarr; {{ $ev->target_node }}</td>
                            <td class="mono">{{ $ev->type }}</td>
                            <td><span class="badge {{ $ev->status === 'processed' ? 'badge-green' : ($ev->status === 'failed' ? 'badge-red' : 'badge-amber') }}">{{ $ev->status }} ({{ $ev->attempts }})</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:var(--text-muted);">Belum ada event outbox.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Riwayat Backup &amp; ETL Terbaru</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Jenis / Node</th><th>Status</th><th>Detail</th></tr></thead>
                <tbody>
                    @foreach($backupLogs as $b)
                        <tr>
                            <td class="mono">{{ $b->executed_at?->format('d/m H:i') }}</td>
                            <td><strong>{{ strtoupper($b->jenis_aksi) }}</strong> ({{ $b->node }})</td>
                            <td><span class="badge {{ $b->status === 'berhasil' ? 'badge-green' : 'badge-red' }}">{{ $b->status }}</span></td>
                            <td style="font-size:12px;">{{ number_format($b->ukuran_bytes) }} B</td>
                        </tr>
                    @endforeach
                    @foreach($etlLogs as $log)
                        <tr>
                            <td class="mono">{{ $log->data_as_of?->format('d/m H:i') }}</td>
                            <td><strong>ETL</strong> ({{ $log->domain }})</td>
                            <td><span class="badge {{ $log->status === 'berhasil' ? 'badge-green' : 'badge-red' }}">{{ $log->status }}</span></td>
                            <td style="font-size:12px;">{{ $log->records_processed }} rekaman ({{ $log->duration_ms }} ms)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
