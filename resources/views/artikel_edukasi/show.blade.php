@extends('layouts.app')
@section('title', $artikel->judul)
@section('content')
<x-page-head title="Detail Artikel">
    @if ($pengelola)
        @if ($artikel->isDipublikasikan())
            <form action="{{ route('artikel-edukasi.jadikan-draft', $artikel) }}" method="POST" class="mb-0"
                  onsubmit="return confirm('Tarik artikel ini menjadi draft? Orang tua tidak akan bisa membacanya.')">
                @csrf
                <button class="btn btn-outline-secondary"><i class="bi bi-archive"></i> Tarik jadi Draft</button>
            </form>
        @else
            <form action="{{ route('artikel-edukasi.publikasikan', $artikel) }}" method="POST" class="mb-0">
                @csrf
                <button class="btn btn-outline-primary"><i class="bi bi-send"></i> Publikasikan</button>
            </form>
        @endif
        <a href="{{ route('artikel-edukasi.edit', $artikel) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    @endif
    <a href="{{ route('artikel-edukasi.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="card mb-3"><div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
    <span class="avatar lg teal"><i class="bi {{ $artikel->kategoriIkon() }}"></i></span>
    <div>
        <h5 class="mb-2">{{ $artikel->judul }}</h5>
        <span class="pk-badge teal"><i class="bi bi-tag"></i> {{ $artikel->kategoriLabel() }}</span>
        <span class="pk-badge teal"><i class="bi bi-calendar-event"></i> {{ $artikel->tanggalPublikasiLabel($pengelola) }}</span>
        <span class="pk-badge teal"><i class="bi bi-clock"></i> {{ $artikel->isiArtikel()->waktuBaca() }} menit baca</span>
        @if ($pengelola)
            @if ($artikel->isDipublikasikan())
                <span class="pk-badge teal"><i class="bi bi-check-circle"></i> Dipublikasikan</span>
            @else
                <span class="pk-badge warm"><i class="bi bi-pencil-square"></i> Draft</span>
            @endif
            <span class="pk-badge warm"><i class="bi bi-person"></i> {{ $artikel->penulis?->nama ?? '-' }}</span>
            <span class="pk-badge warm"><i class="bi bi-eye"></i> Dibaca {{ number_format($artikel->jumlah_dibaca, 0, ',', '.') }}x</span>
        @endif
    </div>
</div></div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-card-text"></i> Isi Artikel</div>
    <div class="card-body p-4">
        @if (filled($artikel->ringkasan))
            <p class="text-muted fst-italic border-start border-3 ps-3 mb-4">{{ $artikel->ringkasan }}</p>
        @endif

        @foreach ($artikel->isiArtikel()->bagian() as $bagian)
            @if ($bagian['tipe'] === 'judul')
                <h6 class="fw-semibold mt-4 mb-2">{{ $bagian['teks'] }}</h6>
            @elseif ($bagian['tipe'] === 'daftar')
                <ul class="mb-3">
                    @foreach ($bagian['butir'] as $butir)
                        <li>{{ $butir }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mb-3">{!! nl2br(e($bagian['teks'])) !!}</p>
            @endif
        @endforeach

        <hr class="my-4">
        <p class="text-muted small mb-0"><i class="bi bi-info-circle"></i> Artikel ini bersifat edukasi umum dan tidak menggantikan pemeriksaan atau saran tenaga kesehatan. Bila anak sakit atau Anda ragu, tanyakan kepada kader atau datang ke fasilitas kesehatan.</p>
    </div>
</div>

@if ($terkait->isNotEmpty())
    <h6 class="fw-semibold mb-3"><i class="bi bi-journal-bookmark"></i> Artikel Terkait</h6>
    <div class="row g-3">
        @foreach ($terkait as $t)
            <div class="col-md-4">
                <div class="card h-100 position-relative">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="avatar teal"><i class="bi {{ $t->kategoriIkon() }}"></i></span>
                            <span class="text-muted small">{{ $t->tanggalPublikasiLabel() }}</span>
                        </div>
                        <h6 class="mb-1"><a href="{{ route('artikel-edukasi.show', $t) }}" class="text-decoration-none text-reset stretched-link">{{ $t->judul }}</a></h6>
                        <div class="text-muted small">{{ $t->isiArtikel()->waktuBaca() }} menit baca</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
