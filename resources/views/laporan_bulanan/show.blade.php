@extends('layouts.app')

@section('title', 'Detail Laporan Bulanan')

@section('content')

@php
    $namaBulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];
@endphp

<x-page-head
    title="Detail Laporan Bulanan"
    subtitle="Informasi lengkap laporan periode {{ $namaBulan[$laporanBulanan->bulan] }} {{ $laporanBulanan->tahun }}"
>
    <a href="{{ route('laporan-bulanan.edit', $laporanBulanan) }}"
       class="btn btn-primary">
        <i class="bi bi-pencil"></i> Ubah
    </a>

    <a href="{{ route('laporan-bulanan.index') }}"
       class="btn btn-outline-secondary">
        Kembali
    </a>
</x-page-head>

<div class="card p-4">
    <dl class="row mb-0">

        <dt class="col-md-4 py-2">Periode</dt>
        <dd class="col-md-8 py-2">
            {{ $namaBulan[$laporanBulanan->bulan] }}
            {{ $laporanBulanan->tahun }}
        </dd>

        <dt class="col-md-4 py-2">Unit Posyandu</dt>
        <dd class="col-md-8 py-2">
            {{ $laporanBulanan->unitPosyandu?->nama_pos ?? '-' }}
        </dd>

        <dt class="col-md-4 py-2">Jumlah Balita Hadir</dt>
        <dd class="col-md-8 py-2">
            {{ number_format($laporanBulanan->jumlah_balita_hadir) }}
        </dd>

        <dt class="col-md-4 py-2">Jumlah Balita Ditimbang</dt>
        <dd class="col-md-8 py-2">
            {{ number_format($laporanBulanan->jumlah_balita_ditimbang) }}
        </dd>

        <dt class="col-md-4 py-2">Pembuat Laporan</dt>
        <dd class="col-md-8 py-2">
            {{ $laporanBulanan->user?->nama ?? '-' }}
        </dd>

        <dt class="col-md-4 py-2">Catatan</dt>
        <dd class="col-md-8 py-2">
            {!! nl2br(e($laporanBulanan->catatan ?: '-')) !!}
        </dd>

        <dt class="col-md-4 py-2">Dibuat</dt>
        <dd class="col-md-8 py-2">
            {{ $laporanBulanan->created_at?->format('d-m-Y H:i') }}
        </dd>

        <dt class="col-md-4 py-2">Terakhir Diperbarui</dt>
        <dd class="col-md-8 py-2">
            {{ $laporanBulanan->updated_at?->format('d-m-Y H:i') }}
        </dd>

    </dl>
</div>

@endsection
