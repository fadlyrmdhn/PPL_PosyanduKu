@extends('layouts.app')
@section('title', 'Menu MPASI')
@section('content')
<x-page-head title="Menu MPASI" subtitle="Daftar resep Makanan Pendamping ASI berdasarkan kelompok rentang usia balita.">
    <a href="{{ route('menu-mpasi.create') }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Menu</a>
</x-page-head>

{{-- Filter Rentang Usia --}}
<div class="filter-bar d-flex flex-wrap align-items-center gap-2 mb-4">
    <span class="text-muted small fw-semibold me-1"><i class="bi bi-funnel"></i> Filter Usia:</span>
    <a href="{{ route('menu-mpasi.index') }}"
       class="btn btn-sm {{ !$rentang ? 'btn-primary' : 'btn-outline-secondary' }}">
        Semua
    </a>
    @foreach ($rentangOptions as $key => $label)
        <a href="{{ route('menu-mpasi.index', ['rentang' => $key]) }}"
           class="btn btn-sm {{ $rentang === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width: 3.5rem;">#</th>
                    <th>Nama Menu</th>
                    <th>Rentang Usia</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($menuList as $i => $menu)
                <tr>
                    <td class="text-muted">{{ $menuList->firstItem() + $i }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar teal"><i class="bi bi-egg-fried"></i></span>
                            <a href="{{ route('menu-mpasi.show', $menu) }}" class="fw-semibold text-decoration-none">
                                {{ $menu->nama_menu }}
                            </a>
                        </div>
                    </td>
                    <td><x-badge variant="warm">{{ $menu->usia_min_bulan }}–{{ $menu->usia_max_bulan }} bulan</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('menu-mpasi.show', $menu) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail" aria-label="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('menu-mpasi.edit', $menu) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('menu-mpasi.destroy', $menu) }}" class="d-inline"
                              onsubmit="return confirm('Hapus menu ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <x-empty-state icon="bi-egg-fried"
                                       :title="'Belum ada menu MPASI'.($rentang ? ' untuk rentang usia ini.' : '.')"
                                       description="Tambahkan menu MPASI baru untuk melengkapi panduan gizi balita." />
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $menuList->links() }}</div>
@endsection
