@extends('layouts.app')
@section('title', 'Artikel Edukasi')
@section('content')
<x-page-head title="Artikel Edukasi" :subtitle="$pengelola ? 'Kelola artikel edukasi kesehatan untuk orang tua/wali.' : 'Bacaan seputar kesehatan ibu dan anak untuk orang tua/wali.'">
    @if ($pengelola)
        <a href="{{ route('artikel-edukasi.create') }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Artikel</a>
    @endif
</x-page-head>

@if ($pengelola)
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('artikel-edukasi.index') }}" class="card quick">
                <span class="ico"><i class="bi bi-journal-text"></i></span>
                <div><strong class="fs-5">{{ $ringkasan['total'] }}</strong><div class="text-muted small">Total artikel</div></div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('artikel-edukasi.index', ['status' => 'dipublikasikan']) }}" class="card quick">
                <span class="ico"><i class="bi bi-check-circle"></i></span>
                <div><strong class="fs-5">{{ $ringkasan['terbit'] }}</strong><div class="text-muted small">Dipublikasikan</div></div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('artikel-edukasi.index', ['status' => 'draft']) }}" class="card quick">
                <span class="ico warm"><i class="bi bi-pencil-square"></i></span>
                <div><strong class="fs-5">{{ $ringkasan['draft'] }}</strong><div class="text-muted small">Draft (belum terlihat orang tua)</div></div>
            </a>
        </div>
    </div>
@endif

<form method="GET" class="filter-bar row g-2">
    <div class="{{ $pengelola ? 'col-md-4' : 'col-md-6' }} search-wrap">
        <i class="bi bi-search" style="left:1.6rem"></i>
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul atau isi artikel">
    </div>
    <div class="{{ $pengelola ? 'col-md-3' : 'col-md-4' }}">
        <select name="kategori" class="form-select">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\ArtikelEdukasi::KATEGORI as $kunci => $label)
                <option value="{{ $kunci }}" @selected($kategori === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @if ($pengelola)
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="dipublikasikan" @selected($status === 'dipublikasikan')>Dipublikasikan</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
            </select>
        </div>
    @endif
    <div class="col-md-2 d-grid">
        <button class="btn btn-success"><i class="bi bi-funnel"></i> Cari</button>
    </div>
</form>

@if ($pengelola)
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>Artikel</th><th>Kategori</th><th>Tgl. Publikasi</th><th>Status</th><th>Dibaca</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($artikel as $a)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar teal"><i class="bi {{ $a->kategoriIkon() }}"></i></span>
                                <div>
                                    <a href="{{ route('artikel-edukasi.show', $a) }}" class="fw-semibold text-decoration-none">{{ $a->judul }}</a>
                                    <div class="text-muted small">{{ $a->isiArtikel()->ringkasanTampil(80) }}</div>
                                    <div class="text-muted small">Oleh {{ $a->penulis?->nama ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="pk-badge teal">{{ $a->kategoriLabel() }}</span></td>
                        <td class="text-nowrap">{{ $a->tanggalPublikasiLabel() }}</td>
                        <td>
                            @if ($a->isDipublikasikan())
                                <span class="pk-badge teal"><i class="bi bi-check-circle"></i> Dipublikasikan</span>
                            @else
                                <span class="pk-badge warm"><i class="bi bi-pencil-square"></i> Draft</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ number_format($a->jumlah_dibaca, 0, ',', '.') }}x</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('artikel-edukasi.show', $a) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                            @if ($a->isDipublikasikan())
                                <form action="{{ route('artikel-edukasi.jadikan-draft', $a) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Tarik artikel ini menjadi draft? Orang tua tidak akan bisa membacanya.')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary btn-icon" title="Tarik jadi draft"><i class="bi bi-archive"></i></button>
                                </form>
                            @else
                                <form action="{{ route('artikel-edukasi.publikasikan', $a) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary btn-icon" title="Publikasikan"><i class="bi bi-send"></i></button>
                                </form>
                            @endif
                            <a href="{{ route('artikel-edukasi.edit', $a) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('artikel-edukasi.destroy', $a) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus artikel ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><i class="bi bi-journal-text"></i>Belum ada artikel edukasi.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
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
                        <p class="text-muted small flex-grow-1 mb-3">{{ $a->isiArtikel()->ringkasanTampil() }}</p>
                        <div class="text-muted small">
                            <i class="bi bi-calendar-event"></i> {{ $a->tanggalPublikasiLabel() }}
                            &middot; <i class="bi bi-clock"></i> {{ $a->isiArtikel()->waktuBaca() }} menit baca
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="empty"><i class="bi bi-journal-text"></i>Belum ada artikel edukasi.</div></div></div>
        @endforelse
    </div>
@endif
<div class="mt-3">{{ $artikel->links() }}</div>
@endsection
