<div class="row g-4">
    <div class="col-lg-6">
        <x-pengumuman-terbaru />
    </div>
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-text"></i> Artikel Edukasi Terbaru</span>
                @if (\Illuminate\Support\Facades\Route::has('artikel-edukasi.index'))
                    <a href="{{ route('artikel-edukasi.index') }}" class="btn btn-sm btn-outline-primary">Lihat semua</a>
                @endif
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($artikel as $a)
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <span class="avatar teal">
                            <i class="bi {{ method_exists($a, 'kategoriIkon') ? $a->kategoriIkon() : 'bi-journal-text' }}"></i>
                        </span>
                        <div class="flex-grow-1">
                            @if (\Illuminate\Support\Facades\Route::has('artikel-edukasi.show'))
                                <a href="{{ route('artikel-edukasi.show', $a) }}" class="fw-semibold text-decoration-none">{{ $a->judul }}</a>
                            @else
                                <span class="fw-semibold">{{ $a->judul }}</span>
                            @endif
                            <div class="text-muted small">
                                {{ method_exists($a, 'kategoriLabel') ? $a->kategoriLabel() : ucfirst((string) ($a->kategori ?? 'Edukasi')) }}
                                @if (method_exists($a, 'tanggalPublikasiLabel'))
                                    &middot; {{ $a->tanggalPublikasiLabel() }}
                                @elseif ($a->tanggal_publikasi)
                                    &middot; {{ \Illuminate\Support\Carbon::parse($a->tanggal_publikasi)->format('d-m-Y') }}
                                @endif
                                @if (method_exists($a, 'waktuBaca'))
                                    &middot; {{ $a->waktuBaca() }} menit baca
                                @endif
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item">
                        <div class="empty py-3">
                            <i class="bi bi-journal-text"></i>
                            Belum ada artikel edukasi yang dipublikasikan.
                        </div>
                    </li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
