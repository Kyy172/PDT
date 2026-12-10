@extends('layouts.app')

@section('title', 'Node Terdegradasi')
@section('header', 'Degradasi Layanan Terkendali')

@section('content')
<div class="alert alert-warning">
    <strong>{{ $nodeName }} Sedang Tidak Dapat Dijangkau</strong><br>
    {{ $message }}
</div>
<div class="card">
    <div class="card-title">Langkah Pemulihan &amp; Isolasi Kegagalan</div>
    <p style="margin:0 0 12px; color:var(--text-muted);">
        Sesuai arsitektur basis data terdistribusi, gangguan pada satu node tidak menghentikan domain pada node lain.
        Event replikasi tetap aman tersimpan di tabel <code class="mono">outbox_event</code> dan akan diproses otomatis saat node kembali aktif.
    </p>
    <a href="{{ route('distribusi.peta') }}" class="btn">Buka Peta Distribusi &amp; Status Node</a>
    <a href="{{ route('dashboard') }}" class="btn btn-outline">Kembali ke Dashboard</a>
</div>
@endsection
