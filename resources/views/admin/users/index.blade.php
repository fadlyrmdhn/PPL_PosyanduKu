@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<x-page-head title="Kelola Pengguna" subtitle="Buat, perbarui, dan kelola akun Admin, Kader, serta Orang Tua/Wali.">
    <a href="{{ route('admin.users.create') }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Akun</a>
</x-page-head>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-stat-card label="Total Akun" :value="$ringkasan['total']" icon="bi-people-fill" tone="violet" :href="route('admin.users.index')" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card label="Admin" :value="$ringkasan['admin']" icon="bi-shield-lock-fill" tone="purple" :href="route('admin.users.index', ['role' => 'admin'])" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card label="Kader" :value="$ringkasan['kader']" icon="bi-person-badge-fill" tone="emerald" :href="route('admin.users.index', ['role' => 'kader'])" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card label="Orang Tua/Wali" :value="$ringkasan['orang_tua']" icon="bi-person-hearts" tone="amber" :href="route('admin.users.index', ['role' => 'orang_tua'])" />
    </div>
</div>

<form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar row g-2 mb-4">
    <div class="col-md-6 search-wrap">
        <i class="bi bi-search" style="left: 1.6rem;"></i>
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, username, atau email">
    </div>
    <div class="col-md-4">
        <select name="role" class="form-select">
            <option value="">Semua peran</option>
            <option value="admin" @selected($role === 'admin')>Admin</option>
            <option value="kader" @selected($role === 'kader')>Kader</option>
            <option value="orang_tua" @selected($role === 'orang_tua')>Orang Tua/Wali</option>
        </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-success flex-grow-1"><i class="bi bi-funnel"></i> Cari</button>
        @if ($q !== '' || $role)
            <a href="{{ route('admin.users.index') }}" class="btn btn-light border" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
        @endif
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Profil Terhubung</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($users as $u)
                @php
                    $roleLabel = match ($u->role) {
                        'admin' => 'Admin',
                        'kader' => 'Kader',
                        default => 'Orang Tua',
                    };
                    $roleVariant = match ($u->role) {
                        'admin' => 'violet',
                        'kader' => 'success',
                        default => 'warm',
                    };
                    $akunSendiri = $u->id === auth()->id();
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar teal">{{ strtoupper(substr($u->nama, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $u->nama }}</strong>
                                @if ($akunSendiri)
                                    <span class="pk-badge teal ms-1">Anda</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="text-muted">{{ $u->username }}</td>
                    <td>{{ $u->email }}</td>
                    <td><x-badge :variant="$roleVariant">{{ $roleLabel }}</x-badge></td>
                    <td class="text-muted small">
                        @if ($u->role === 'kader' && $u->kader)
                            <i class="bi bi-person-badge text-primary"></i> {{ $u->kader->nama }}
                        @elseif ($u->role === 'orang_tua' && $u->orangTua)
                            <i class="bi bi-people text-primary"></i> {{ $u->orangTua->nama }}
                        @else
                            <span>-</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah" aria-label="Ubah">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if ($akunSendiri)
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" disabled title="Tidak dapat menghapus akun yang sedang aktif login" aria-label="Tidak dapat menghapus akun sendiri">
                                <i class="bi bi-lock"></i>
                            </button>
                        @else
                            <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus akun pengguna {{ addslashes($u->nama) }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus" aria-label="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state icon="bi-people" title="Belum ada akun pengguna" description="Tambahkan akun pengguna baru untuk admin, kader, atau orang tua/wali." />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
