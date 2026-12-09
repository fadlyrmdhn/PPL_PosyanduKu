@extends('layouts.app')
@section('title', 'Data KIPI')
@section('content')
<x-page-head title="Data KIPI" subtitle="Catatan Kejadian Ikutan Pasca Imunisasi pada balita.">
    <a href="{{ route('kipi.create') }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Catat KIPI</a>
</x-page-head>

<form method="GET" action="{{ route('kipi.index') }}" class="filter-bar row g-2 mb-3">
    <div class="col-md-10 search-wrap">
        <i class="bi bi-search" style="left:1.6rem"></i>
        <input type="text" name="q" value="{{ $cari }}" class="form-control" placeholder="Cari nama balita">
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-success"><i class="bi bi-funnel"></i> Cari</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Balita</th>
                    <th>Vaksin</th>
                    <th>Jenis Reaksi</th>
                    <th>Tingkat Keparahan</th>
                    <th>Tgl. Kejadian</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($kipi as $k)
                <tr>
                    <td><strong>{{ $k->balita->nama }}</strong></td>
                    <td>
                        {{ $k->imunisasi->vaksin->nama_vaksin }}
                        <div class="text-muted small">Imunisasi: {{ $k->imunisasi->tanggal_pemberian->format('d-m-Y') }}</div>
                    </td>
                    <td>{{ $k->jenis_reaksi }}</td>
                    <td>
                        @if ($k->tingkat_keparahan === 'berat')
                            <span class="pk-badge bg-danger-subtle text-danger-emphasis">Berat</span>
                        @elseif ($k->tingkat_keparahan === 'sedang')
                            <span class="pk-badge warm">Sedang</span>
                        @else
                            <span class="pk-badge teal">Ringan</span>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $k->tanggal_kejadian->format('d-m-Y') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('kipi.show', $k) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('kipi.edit', $k) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('kipi.destroy', $k) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus catatan KIPI ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-exclamation-triangle"></i>Belum ada catatan KIPI.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $kipi->links() }}</div>
@endsection
