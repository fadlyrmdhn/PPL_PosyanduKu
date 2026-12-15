@extends('layouts.app')
@section('title', 'Artikel Edukasi')
@section('content')
<x-page-head title="Artikel Edukasi" subtitle="Bacaan seputar kesehatan ibu dan anak untuk orang tua/wali." />

<form method="GET" class="filter-bar row g-2">
    <div class="col-md-6 search-wrap">
        <i class="bi bi-search" style="left:1.6rem"></i>
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul atau isi artikel">
    </div>
    <div class="col-md-4">
        <select name="kategori" class="form-select">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\ArtikelEdukasi::KATEGORI as $kunci => $label)
                <option value="{{ $kunci }}" @selected($kategori === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-success"><i class="bi bi-funnel"></i> Cari</button>
    </div>
</form>

<div class="row g-3">
    @forelse ($artikel as $a)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 position-relative">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="avatar teal"><i class="bi {{ $a->kategoriIkon() }}"></i></span>
                        <span class="pk-badge teal">{{ $a->kategoriLabel() }}</span>
                    </div>
                    <h6 class="mb-2"><a href="{{ route('artikel-edukasi.show', $a) }}" class="text-decoration-none text-reset stretched-link">{{ $a->judul }}</a></h6>
                    <p class="text-muted small flex-grow-1 mb-3">{{ $a->ringkasanTampil() }}</p>
                    <div class="text-muted small">
                        <i class="bi bi-calendar-event"></i> {{ $a->tanggalPublikasiLabel() }}
                        &middot; <i class="bi bi-clock"></i> {{ $a->waktuBaca() }} menit baca
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="empty"><i class="bi bi-journal-text"></i>Belum ada artikel edukasi.</div></div></div>
    @endforelse
</div>
<div class="mt-3">{{ $artikel->links() }}</div>
@endsection
