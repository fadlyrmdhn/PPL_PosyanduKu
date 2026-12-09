@extends('layouts.app')
@section('title', 'Detail KIPI')
@section('content')
<x-page-head title="Detail Catatan KIPI">
    <a href="{{ route('kipi.edit', $kipi) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    <a href="{{ route('kipi.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-exclamation-triangle"></i> Informasi KIPI</div>
            <div class="card-body p-4">
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-4">Jenis Reaksi</dt><dd class="col-sm-8">{{ $kipi->jenis_reaksi }}</dd>
                    <dt class="col-sm-4">Tingkat Keparahan</dt>
                    <dd class="col-sm-8">
                        @if ($kipi->tingkat_keparahan === 'berat')
                            <span class="pk-badge bg-danger-subtle text-danger-emphasis">Berat</span>
                        @elseif ($kipi->tingkat_keparahan === 'sedang')
                            <span class="pk-badge warm">Sedang</span>
                        @else
                            <span class="pk-badge teal">Ringan</span>
                        @endif
                    </dd>
                    <dt class="col-sm-4">Tanggal Kejadian</dt><dd class="col-sm-8">{{ $kipi->tanggal_kejadian->format('d-m-Y') }}</dd>
                    <dt class="col-sm-4">Tindak Lanjut</dt><dd class="col-sm-8">{{ $kipi->tindak_lanjut }}</dd>
                    <dt class="col-sm-4">Dicatat Oleh</dt><dd class="col-sm-8">{{ $kipi->pencatat->nama }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person-hearts"></i> Data Balita</div>
            <div class="card-body p-4">
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-5">Nama Balita</dt><dd class="col-sm-7">{{ $kipi->balita->nama }}</dd>
                    <dt class="col-sm-5">NIK</dt><dd class="col-sm-7">{{ $kipi->balita->nik }}</dd>
                    <dt class="col-sm-5">Tanggal Lahir</dt><dd class="col-sm-7">{{ $kipi->balita->tanggal_lahir->format('d-m-Y') }}</dd>
                    <dt class="col-sm-5">Unit Posyandu</dt><dd class="col-sm-7">{{ $kipi->balita->unitPosyandu?->nama_pos ?? '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-syringe"></i> Imunisasi Terkait</div>
            <div class="card-body p-4">
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-5">Vaksin</dt><dd class="col-sm-7">{{ $kipi->imunisasi->vaksin->nama_vaksin }}</dd>
                    <dt class="col-sm-5">Tgl. Pemberian</dt><dd class="col-sm-7">{{ $kipi->imunisasi->tanggal_pemberian->format('d-m-Y') }}</dd>
                    <dt class="col-sm-5">Dosis Ke-</dt><dd class="col-sm-7">{{ $kipi->imunisasi->dosis_ke ?? '-' }}</dd>
                    <dt class="col-sm-5">Keterangan</dt><dd class="col-sm-7">{{ $kipi->imunisasi->keterangan ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
