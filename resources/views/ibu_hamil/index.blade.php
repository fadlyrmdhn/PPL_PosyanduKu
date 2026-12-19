@extends('layouts.app')
@section('title', 'Data Ibu Hamil')
@section('content')
<x-page-head title="Data Ibu Hamil" subtitle="Kelola identitas ibu hamil dan pantau riwayat pemeriksaan kehamilannya.">
    <a href="{{ route('ibu-hamil.create') }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Ibu Hamil</a>
</x-page-head>

<form method="GET" action="{{ route('ibu-hamil.index') }}" class="filter-bar row g-2">
    <div class="col-md-10 search-wrap">
        <i class="bi bi-search" style="left:1.6rem"></i>
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau NIK">
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-success"><i class="bi bi-funnel"></i> Cari</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Unit Posyandu</th>
                    <th>Pemeriksaan Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($ibuHamil as $ibu)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar girl">{{ strtoupper(substr($ibu->nama, 0, 1)) }}</span>
                            <div>
                                <a href="{{ route('ibu-hamil.show', $ibu) }}" class="fw-semibold text-decoration-none">{{ $ibu->nama }}</a>
                                <div class="text-muted small">{{ $ibu->umur }} tahun</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-nowrap">{{ $ibu->nik }}</td>
                    <td><span class="pk-badge teal"><i class="bi bi-geo-alt"></i> {{ $ibu->unit->nama_pos }}</span></td>
                    <td class="text-nowrap">
                        @if ($ibu->pemeriksaan_max_tanggal_periksa)
                            {{ \Carbon\Carbon::parse($ibu->pemeriksaan_max_tanggal_periksa)->format('d-m-Y') }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('ibu-hamil.show', $ibu) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('ibu-hamil.edit', $ibu) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('ibu-hamil.destroy', $ibu) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Menghapus data ibu hamil ini juga akan menghapus seluruh riwayat pemeriksaannya.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <div class="empty">
                            <i class="bi bi-heart-pulse"></i>
                            Belum ada data ibu hamil.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $ibuHamil->links() }}</div>
@endsection
