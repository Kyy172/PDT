@extends('layouts.app')

@section('title', 'Pengguna & RBAC')
@section('header', 'Manajemen Pengguna & RBAC (Node 1 Core)')

@section('content')
<div class="card">
    <div class="card-title">Tambah Pengguna Baru</div>
    <form method="POST" action="{{ route('core.users.store') }}" class="form-grid">
        @csrf
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="name" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Kata Sandi (min 8 karakter)</label><input type="password" name="password" required></div>
        <div class="form-group">
            <label>Peran (Role)</label>
            <select name="role_slug" required>
                @foreach($roles as $r)
                    <option value="{{ $r->slug }}">{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Kompetensi Keahlian (Khusus Kaprog)</label>
            <select name="kompetensi_keahlian_ulid">
                <option value="">-- Tidak Terikat Jurusan --</option>
                @foreach($kompetensis as $k)
                    <option value="{{ $k->ulid }}">{{ $k->kode }} — {{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;"><button type="submit" class="btn">Buat Pengguna</button></div>
    </form>
</div>

<div class="card">
    <div class="card-title">Daftar Pengguna ({{ $users->total() }})</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td><strong>{{ $u->name }}</strong></td>
                        <td class="mono">{{ $u->email }}</td>
                        <td><span class="badge badge-blue">{{ $u->roleLabel() }}</span></td>
                        <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('core.users.toggle', $u->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $users->links() }}</div>
</div>
@endsection
