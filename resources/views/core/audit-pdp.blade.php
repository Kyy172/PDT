@extends('layouts.app')

@section('title', 'Audit Log Sistem')
@section('header', 'Audit Log Perubahan & Akses Data Penting (Node 1 Core)')

@section('content')
<div class="card">
    <div class="card-title">Jejak Audit Sistem ({{ $audits->total() }} rekaman)</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Node / Entitas</th><th>Ringkasan</th><th>IP</th></tr></thead>
            <tbody>
                @foreach($audits as $a)
                    <tr>
                        <td class="mono">{{ $a->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $a->user_name }} <span class="badge badge-gray">{{ $a->role_slug }}</span></td>
                        <td class="mono">{{ $a->action }}</td>
                        <td class="mono">{{ $a->node }}.{{ $a->entity_type }}</td>
                        <td>{{ $a->summary }}</td>
                        <td class="mono">{{ $a->ip_address ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $audits->links() }}</div>
</div>
@endsection
