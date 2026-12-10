@extends('layouts.app')

@section('title', 'Cetak Laporan Klasterisasi')
@section('header', 'Laporan Eksekutif Hasil Klasterisasi SMK')

@section('content')
<div class="no-print" style="margin-bottom:14px;">
    <button onclick="window.print()" class="btn">Cetak / Simpan sebagai PDF</button>
</div>

<div class="card">
    <h2 style="margin:0 0 6px;">Laporan Hasil Klasterisasi &mdash; SIM-KLASTER SMK</h2>
    <p style="margin:0 0 14px; color:var(--text-muted); font-size:12px;">
        Dicetak pada: {{ now()->format('d M Y H:i:s') }} | Oleh: {{ auth()->user()->name }}
    </p>

    @if($run)
        <p>
            <strong>Domain:</strong> {{ strtoupper($run->domain) }} |
            <strong>Engine:</strong> {{ $run->engine }} |
            <strong>Jumlah Klaster (k):</strong> {{ $run->k }} |
            <strong>Silhouette:</strong> {{ $run->silhouette }} |
            <strong>Sampel:</strong> {{ $run->sample_count }} |
            <strong>data_as_of:</strong> {{ $run->data_as_of?->format('d M Y H:i') }}
        </p>

        @php $labelMap = $run->labels->keyBy('klaster_no'); @endphp
        <table>
            <thead><tr><th>Klaster</th><th>Label Manusia</th><th>Jumlah Anggota</th><th>Ringkasan Centroid</th><th>Rekomendasi Tindak Lanjut</th></tr></thead>
            <tbody>
                @foreach($centroids as $c)
                    @php $lbl = $labelMap->get($c->klaster_no); @endphp
                    <tr>
                        <td>Klaster {{ $c->klaster_no }}</td>
                        <td>{{ $lbl?->label ?? 'Belum dilabeli' }}</td>
                        <td>{{ $c->member_count }}</td>
                        <td style="font-size:12px;">
                            @foreach($c->centroid_json as $k => $v)
                                {{ $k }}={{ number_format((float)$v, 2) }}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </td>
                        <td>{{ $lbl?->rekomendasi_tindakan ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Belum ada data run klasterisasi.</p>
    @endif
</div>
@endsection
