@extends('layouts.app')
@section('title', 'Detail KIPI')
@section('content')
<x-page-head title="Detail Catatan KIPI">
    <a href="{{ route('kipi.edit', $kipi) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    <form action="{{ route('kipi.destroy', $kipi) }}" method="POST" class="d-inline"
          onsubmit="return confirm('Hapus catatan KIPI ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
    </form>
    <a href="{{ route('kipi.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

@if ($kipi->butuhRujukan())
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <span>Kasus KIPI kategori <strong>{{ $kipi->labelKeparahan() }}</strong> — memerlukan rujukan atau pemantauan lanjutan dari fasilitas kesehatan.</span>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-exclamation-triangle"></i> Informasi KIPI</div>
            <div class="card-body p-4">
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-4">Jenis Reaksi</dt><dd class="col-sm-8">{{ $kipi->jenis_reaksi }}</dd>
                    <dt class="col-sm-4">Tingkat Keparahan</dt>
                    <dd class="col-sm-8">
                        <span class="{{ $kipi->badgeClass() }}">{{ $kipi->labelKeparahan() }}</span>
                    </dd>
                    <dt class="col-sm-4">Tanggal Kejadian</dt>
                    <dd class="col-sm-8">
                        {{ $kipi->tanggal_kejadian->format('d-m-Y') }}
                        @if (! is_null($kipi->selisihHariSetelahImunisasi()))
                            <span class="text-muted small">({{ $kipi->selisihHariSetelahImunisasi() }} hari setelah imunisasi)</span>
                        @endif
                    </dd>
                    <dt class="col-sm-4">Tindak Lanjut</dt><dd class="col-sm-8">{{ $kipi->tindak_lanjut }}</dd>
                    <dt class="col-sm-4">Dicatat Oleh</dt><dd class="col-sm-8">{{ $kipi->pencatat->nama }}</dd>
                    <dt class="col-sm-4">Waktu Catat</dt><dd class="col-sm-8">{{ $kipi->created_at?->format('d-m-Y H:i') ?? '-' }}</dd>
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
                    <dt class="col-sm-5">Usia Saat Kejadian</dt>
                    <dd class="col-sm-7">{{ $kipi->balita->usiabulanPada($kipi->tanggal_kejadian) }} bulan</dd>
                    <dt class="col-sm-5">Unit Posyandu</dt><dd class="col-sm-7">{{ $kipi->balita->unitPosyandu?->nama_pos ?? '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-syringe"></i> Imunisasi Terkait</span>
                <a href="{{ route('imunisasi.show', $kipi->imunisasi) }}" class="btn btn-sm btn-outline-secondary">Lihat Imunisasi</a>
            </div>
            <div class="card-body p-4">
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-5">Vaksin</dt><dd class="col-sm-7">{{ $kipi->imunisasi->vaksin->nama_vaksin }}</dd>
                    <dt class="col-sm-5">Tgl. Pemberian</dt><dd class="col-sm-7">{{ $kipi->imunisasi->tanggal_pemberian->format('d-m-Y') }}</dd>
                    <dt class="col-sm-5">Dosis Ke-</dt><dd class="col-sm-7">{{ $kipi->imunisasi->dosis_ke ?? '-' }}</dd>
                    <dt class="col-sm-5">Petugas Imunisasi</dt><dd class="col-sm-7">{{ $kipi->imunisasi->pencatat?->nama ?? '-' }}</dd>
                    <dt class="col-sm-5">Keterangan</dt><dd class="col-sm-7">{{ $kipi->imunisasi->keterangan ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
