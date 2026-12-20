@php
    $kpi = $data['kpi'] ?? [];
@endphp

{{-- Hero --}}
<div class="hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
        <div>
            <span class="pk-badge" style="background: rgba(255,255,255,.2); color: #fff;">
                <i class="bi bi-stars"></i> {{ $judul }}
            </span>
            <h3 class="mt-2 mb-1">Halo, {{ auth()->user()->nama }}!</h3>
            <p class="mb-0 opacity-75">Pantau perkembangan buah hati, jadwal imunisasi terdekat, dan bacaan kesehatan keluarga.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Route::has('anak.index'))
                <a href="{{ route('anak.index') }}" class="btn btn-light fw-semibold" style="color: var(--pk-primary-dark);">
                    <i class="bi bi-syringe"></i> Imunisasi Anak
                </a>
            @endif
            @if (Route::has('artikel-edukasi.index'))
                <a href="{{ route('artikel-edukasi.index') }}" class="btn text-white border border-white border-opacity-50" style="background: rgba(255,255,255,.16);">
                    <i class="bi bi-journal-text"></i> Artikel Edukasi
                </a>
            @endif
        </div>
    </div>
</div>

{{-- Ringkasan Keluarga --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Anak Terhubung"
            :value="number_format($kpi['total_anak'] ?? 0)"
            icon="bi-emoji-smile-fill"
            tone="violet"
            subtitle="Terdaftar pada akun"
            :href="Route::has('anak.index') ? route('anak.index') : null"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Jadwal Terdekat"
            :value="number_format($kpi['jadwal_terdekat'] ?? 0)"
            icon="bi-calendar2-heart-fill"
            tone="emerald"
            subtitle="Imunisasi terjadwal"
            :href="Route::has('anak.index') ? route('anak.index') : null"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Pengumuman"
            :value="number_format($kpi['pengumuman_tersedia'] ?? 0)"
            icon="bi-megaphone-fill"
            tone="amber"
            subtitle="Informasi posyandu"
            :href="Route::has('pengumuman.index') ? route('pengumuman.index') : null"
        />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card
            label="Artikel Edukasi"
            :value="number_format($kpi['artikel_tersedia'] ?? 0)"
            icon="bi-journal-richtext"
            tone="purple"
            subtitle="Bacaan ibu &amp; anak"
            :href="Route::has('artikel-edukasi.index') ? route('artikel-edukasi.index') : null"
        />
    </div>
</div>

<x-ortu-anak />
<x-ortu-info />
