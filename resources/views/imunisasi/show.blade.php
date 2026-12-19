@extends('layouts.app')
@section('title', 'Detail Imunisasi')
@section('content')
<x-page-head title="Detail Catatan Imunisasi">
    <a href="{{ route('imunisasi.edit', $imunisasi) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    <a href="{{ route('imunisasi.index', ['balita' => $imunisasi->id_balita]) }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <dl class="row detail-list mb-0">
            <dt class="col-sm-4">Balita</dt><dd class="col-sm-8">{{ $imunisasi->balita->nama }}</dd>
            <dt class="col-sm-4">Vaksin</dt><dd class="col-sm-8">{{ $imunisasi->vaksin->nama_vaksin }}</dd>
            <dt class="col-sm-4">Tanggal Pemberian</dt><dd class="col-sm-8">{{ $imunisasi->tanggal_pemberian->format('d-m-Y') }}</dd>
            <dt class="col-sm-4">Dosis Ke-</dt><dd class="col-sm-8">{{ $imunisasi->dosis_ke ?? '-' }}</dd>
            <dt class="col-sm-4">Dicatat Oleh</dt><dd class="col-sm-8">{{ $imunisasi->pencatat->nama }}</dd>
            <dt class="col-sm-4">Keterangan</dt><dd class="col-sm-8">{{ $imunisasi->keterangan ?? '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle"></i> Catatan KIPI Terkait ({{ $imunisasi->kipi->count() }})</span>
        <a href="{{ route('kipi.create', ['balita' => $imunisasi->id_balita]) }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-lg"></i> Catat KIPI
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Tgl. Kejadian</th><th>Jenis Reaksi</th><th>Keparahan</th><th>Tindak Lanjut</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($imunisasi->kipi as $k)
                <tr>
                    <td class="text-nowrap">{{ $k->tanggal_kejadian->format('d-m-Y') }}</td>
                    <td>{{ $k->jenis_reaksi }}</td>
                    <td><span class="{{ $k->badgeClass() }}">{{ $k->labelKeparahan() }}</span></td>
                    <td class="text-muted small">{{ \Illuminate\Support\Str::limit($k->tindak_lanjut, 70) }}</td>
                    <td class="text-end">
                        <a href="{{ route('kipi.show', $k) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail KIPI">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty py-3"><i class="bi bi-check-circle"></i>Tidak ada kejadian ikutan pasca imunisasi pada catatan ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
