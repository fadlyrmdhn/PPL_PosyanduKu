@extends('layouts.app')
@section('title', 'Rekap Data KIPI')
@section('content')
<x-page-head title="Rekap Data KIPI" subtitle="Ringkasan kejadian ikutan pasca imunisasi per jenis vaksin dan tingkat keparahan.">
    <a href="{{ route('kipi.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar
    </a>
</x-page-head>

<form method="GET" action="{{ route('kipi.rekap') }}" class="filter-bar row g-2 mb-4">
    <div class="col-md-4">
        <label class="form-label small mb-1">Dari Tanggal</label>
        <input type="date" name="dari" value="{{ $dari }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label small mb-1">Sampai Tanggal</label>
        <input type="date" name="sampai" value="{{ $sampai }}" class="form-control">
    </div>
    <div class="col-md-4 d-flex align-items-end gap-2">
        <button class="btn btn-success flex-grow-1"><i class="bi bi-funnel"></i> Terapkan Periode</button>
        @if ($dari || $sampai)
            <a href="{{ route('kipi.rekap') }}" class="btn btn-light border">Reset</a>
        @endif
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Total Kasus</div>
            <strong class="fs-4">{{ $ringkasan['total'] }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Ringan</div>
            <strong class="fs-4 text-success">{{ $ringkasan['ringan'] }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Sedang</div>
            <strong class="fs-4 text-warning">{{ $ringkasan['sedang'] }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Berat</div>
            <strong class="fs-4 text-danger">{{ $ringkasan['berat'] }}</strong>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-bar-chart"></i> Rekap Berdasarkan Jenis Vaksin</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Nama Vaksin</th>
                    <th class="text-center">Ringan</th>
                    <th class="text-center">Sedang</th>
                    <th class="text-center">Berat</th>
                    <th class="text-center">Total</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rekapPerVaksin as $row)
                <tr>
                    <td><strong>{{ $row['nama_vaksin'] }}</strong></td>
                    <td class="text-center">{{ $row['ringan'] }}</td>
                    <td class="text-center">{{ $row['sedang'] }}</td>
                    <td class="text-center">{{ $row['berat'] }}</td>
                    <td class="text-center"><strong>{{ $row['total'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty py-3"><i class="bi bi-bar-chart"></i>Belum ada data KIPI pada periode ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($kasusBerat->isNotEmpty())
<div class="card">
    <div class="card-header text-danger"><i class="bi bi-exclamation-octagon"></i> Daftar Kasus Berat ({{ $kasusBerat->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Balita</th><th>Vaksin</th><th>Tgl. Kejadian</th><th>Reaksi</th><th>Tindak Lanjut</th><th class="text-end">Detail</th></tr>
            </thead>
            <tbody>
            @foreach ($kasusBerat as $berat)
                <tr>
                    <td><strong>{{ $berat->balita->nama }}</strong></td>
                    <td>{{ $berat->imunisasi->vaksin->nama_vaksin }}</td>
                    <td class="text-nowrap">{{ $berat->tanggal_kejadian->format('d-m-Y') }}</td>
                    <td>{{ $berat->jenis_reaksi }}</td>
                    <td class="text-muted small">{{ $berat->tindak_lanjut }}</td>
                    <td class="text-end">
                        <a href="{{ route('kipi.show', $berat) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
