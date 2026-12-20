<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-journal-text"></i> Artikel Edukasi</span>
        <a href="{{ route('artikel-edukasi.index') }}" class="btn btn-sm btn-outline-primary">Lihat semua</a>
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($daftar as $a)
            <li class="list-group-item d-flex align-items-center gap-3 py-3">
                <span class="avatar teal"><i class="bi {{ $a->kategoriIkon() }}"></i></span>
                <div class="flex-grow-1">
                    <a href="{{ route('artikel-edukasi.show', $a) }}" class="fw-semibold text-decoration-none">{{ $a->judul }}</a>
                    <div class="text-muted small">{{ $a->kategoriLabel() }} &middot; {{ $a->tanggalPublikasiLabel() }} &middot; {{ $a->isiArtikel()->waktuBaca() }} menit baca</div>
                </div>
            </li>
        @empty
            <li class="list-group-item"><div class="empty py-3"><i class="bi bi-journal-text"></i>Belum ada artikel edukasi.</div></li>
        @endforelse
    </ul>
</div>
