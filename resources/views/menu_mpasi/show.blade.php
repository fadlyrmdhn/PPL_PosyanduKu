@extends('layouts.app')
@section('title', $menuMpasi->nama_menu)
@section('content')
<x-page-head :title="$menuMpasi->nama_menu" subtitle="Detail resep dan panduan pemberian Menu MPASI.">
    <a href="{{ route('menu-mpasi.edit', $menuMpasi) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Ubah</a>
    <form method="POST" action="{{ route('menu-mpasi.destroy', $menuMpasi) }}" class="d-inline"
          onsubmit="return confirm('Hapus menu ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
    </form>
    <x-back-button :href="route('menu-mpasi.index')" />
</x-page-head>

<div class="card mb-3">
    <div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
        <span class="avatar lg teal"><i class="bi bi-egg-fried"></i></span>
        <div>
            <h5 class="mb-1">{{ $menuMpasi->nama_menu }}</h5>
            <x-badge variant="warm" icon="bi-calendar-range">Rentang Usia: {{ $menuMpasi->usia_min_bulan }}–{{ $menuMpasi->usia_max_bulan }} bulan</x-badge>
        </div>
    </div>
</div>

@if ($menuMpasi->gambar)
    <div class="card mb-3">
        <div class="card-body p-3">
            <img src="{{ Storage::url($menuMpasi->gambar) }}" alt="Gambar {{ $menuMpasi->nama_menu }}" class="rounded-3 img-fluid" style="max-height: 260px;">
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-basket"></i> Bahan</div>
            <div class="card-body">{!! nl2br(e($menuMpasi->bahan)) !!}</div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-list-ol"></i> Cara Pembuatan</div>
            <div class="card-body">{!! nl2br(e($menuMpasi->cara_pembuatan)) !!}</div>
        </div>
    </div>
    @if ($menuMpasi->kandungan_gizi)
        <div class="col-12">
            <div class="card">
                <div class="card-header"><i class="bi bi-heart-pulse"></i> Kandungan Gizi</div>
                <div class="card-body">{!! nl2br(e($menuMpasi->kandungan_gizi)) !!}</div>
            </div>
        </div>
    @endif
</div>
@endsection
