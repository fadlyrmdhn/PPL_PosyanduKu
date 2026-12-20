@php
    $kpi = $data['kpi'] ?? [];
    $aktivitas = $data['aktivitas'] ?? collect();
    $jadwalTerdekat = $data['jadwalTerdekat'] ?? collect();
@endphp

{{-- Hero & Quick Actions --}}
<div class="hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
        <div>
            <span class="pk-badge" style="background: rgba(255,255,255,.2); color: #fff;">
                <i class="bi bi-stars"></i> {{ $judul }}
            </span>
            <h3 class="mt-2 mb-1">Halo, {{ auth()->user()->nama }}!</h3>
            <p class="mb-0 opacity-75">Pantau layanan balita, pemeriksaan ibu hamil, dan prioritas klinis posyandu hari ini.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Route::has('balita.create'))
                <a href="{{ route('balita.create') }}" dusk="btn-tambah-balita" class="btn btn-light fw-semibold" style="color: var(--pk-primary-dark);">
                    <i class="bi bi-plus-lg"></i> Tambah Balita
                </a>
            @endif
            @if (Route::has('ibu-hamil.create'))
                <a href="{{ route('ibu-hamil.create') }}" dusk="btn-tambah-bumil" class="btn text-white border border-white border-opacity-50" style="background: rgba(255,255,255,.16);">
                    <i class="bi bi-heart-pulse"></i> Catat Bumil
                </a>
            @endif
        </div>
    </div>
</div>

{{-- KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-total-balita"
            label="Total Balita"
            :value="number_format($kpi['total_balita'] ?? 0)"
            icon="bi-emoji-smile-fill"
            tone="violet"
            subtitle="Orang tua/wali: {{ number_format($kpi['total_orang_tua'] ?? 0) }}"
            :href="Route::has('balita.index') ? route('balita.index') : null"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-total-bumil"
            label="Ibu Hamil Aktif"
            :value="number_format($kpi['total_bumil'] ?? 0)"
            icon="bi-heart-pulse-fill"
            tone="purple"
            subtitle="Terdaftar di unit posyandu"
            :href="Route::has('ibu-hamil.index') ? route('ibu-hamil.index') : null"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-pemeriksaan-bulan-ini"
            label="Pemeriksaan Bulan Ini"
            :value="number_format($kpi['pemeriksaan_bulan_ini'] ?? 0)"
            icon="bi-clipboard2-pulse-fill"
            tone="emerald"
            subtitle="Bumil, pengukuran & imunisasi"
            :href="Route::has('pengukuran.index') ? route('pengukuran.index') : null"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-perlu-perhatian"
            label="Perlu Perhatian"
            :value="number_format($kpi['perlu_perhatian'] ?? 0)"
            icon="bi-exclamation-triangle-fill"
            :tone="($kpi['perlu_perhatian'] ?? 0) > 0 ? 'rose' : 'emerald'"
            subtitle="Risiko bumil, gizi, &amp; KIPI"
            :badge="($kpi['perlu_perhatian'] ?? 0) > 0 ? 'Prioritas' : 'Aman'"
            :badgeVariant="($kpi['perlu_perhatian'] ?? 0) > 0 ? 'danger' : 'success'"
            :href="Route::has('kipi.index') ? route('kipi.index') : null"
        />
    </div>
</div>

{{-- Pintasan Layanan Kader --}}
<div class="row g-3 mb-4">
    @if (Route::has('pengukuran.index'))
        <div class="col-6 col-lg-3">
            <a href="{{ route('pengukuran.index') }}" class="card quick">
                <span class="ico"><i class="bi bi-graph-up-arrow"></i></span>
                <div class="min-w-0"><strong>Pengukuran Gizi</strong><div class="text-muted small">BB, TB &amp; Z-Score</div></div>
            </a>
        </div>
    @endif
    @if (Route::has('perkembangan.index'))
        <div class="col-6 col-lg-3">
            <a href="{{ route('perkembangan.index') }}" class="card quick">
                <span class="ico pink"><i class="bi bi-clipboard2-check"></i></span>
                <div class="min-w-0"><strong>Perkembangan Anak</strong><div class="text-muted small">Motorik, bahasa, sosial</div></div>
            </a>
        </div>
    @endif
    @if (Route::has('kipi.index'))
        <div class="col-6 col-lg-3">
            <a href="{{ route('kipi.index') }}" class="card quick">
                <span class="ico warm"><i class="bi bi-shield-exclamation"></i></span>
                <div class="min-w-0"><strong>Data &amp; Rekap KIPI</strong><div class="text-muted small">Pantau pasca imunisasi</div></div>
            </a>
        </div>
    @endif
    @if (Route::has('laporan-bulanan.index'))
        <div class="col-6 col-lg-3">
            <a href="{{ route('laporan-bulanan.index') }}" class="card quick">
                <span class="ico"><i class="bi bi-file-earmark-bar-graph"></i></span>
                <div class="min-w-0"><strong>Laporan Bulanan</strong><div class="text-muted small">Rekap kehadiran balita</div></div>
            </a>
        </div>
    @endif
</div>

{{-- Aktivitas Terbaru & Filter Interaktif --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100" id="pkKaderActivities">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-activity"></i> Aktivitas Layanan &amp; Prioritas Terbaru</span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="pk-tabs" role="tablist" aria-label="Filter kategori aktivitas">
                        <button type="button" class="pk-tab active" data-filter-tab="semua">Semua</button>
                        <button type="button" class="pk-tab" data-filter-tab="balita">Balita &amp; Anak</button>
                        <button type="button" class="pk-tab" data-filter-tab="ibu_hamil">Ibu Hamil</button>
                        <button type="button" class="pk-tab" data-filter-tab="kipi">KIPI</button>
                    </div>
                </div>
            </div>
            <div class="card-body border-bottom py-2 px-3 bg-light bg-opacity-50" style="border-color: var(--pk-line) !important;">
                <div class="row g-2 align-items-center">
                    <div class="col-sm-7 search-wrap">
                        <i class="bi bi-search" style="left: 1.5rem;"></i>
                        <input type="text" id="pkActivitySearch" class="form-control form-control-sm" placeholder="Cari nama peserta, reaksi, atau unit...">
                    </div>
                    <div class="col-sm-5 d-flex justify-content-sm-end">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="pkPriorityOnly">
                            <label class="form-check-label small fw-semibold" for="pkPriorityOnly">Hanya perlu perhatian</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" dusk="table-recent-activities">
                    <thead>
                        <tr>
                            <th>Peserta</th>
                            <th>Layanan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="pkActivityRows">
                        @forelse ($aktivitas as $row)
                            <tr class="pk-activity-row"
                                data-kategori="{{ $row['kategori'] }}"
                                data-prioritas="{{ $row['prioritas'] ? '1' : '0' }}"
                                data-search="{{ strtolower($row['judul'].' '.$row['detail'].' '.$row['unit'].' '.$row['label_kategori']) }}">
                                <td>
                                    <strong>{{ $row['judul'] }}</strong>
                                    <div class="text-muted small">{{ $row['detail'] }}</div>
                                </td>
                                <td>
                                    <x-badge variant="violet">{{ $row['label_kategori'] }}</x-badge>
                                    <div class="text-muted small mt-1">{{ $row['unit'] }}</div>
                                </td>
                                <td class="text-nowrap">{{ $row['tanggal']?->format('d-m-Y') ?? '-' }}</td>
                                <td><x-badge :variant="$row['status_variant']">{{ $row['status'] }}</x-badge></td>
                                <td class="text-end">
                                    @if ($row['url'])
                                        <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail" aria-label="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="pkActivityEmptyServer">
                                <td colspan="5">
                                    <x-empty-state icon="bi-activity" title="Belum ada aktivitas tercatat" description="Mulai catat pengukuran, pemeriksaan kehamilan, atau imunisasi balita." />
                                </td>
                            </tr>
                        @endforelse
                        <tr id="pkActivityEmptyFilter" class="d-none">
                            <td colspan="5">
                                <x-empty-state icon="bi-funnel" title="Tidak ada data yang cocok" description="Ubah filter kategori atau kata kunci pencarian." />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        {{-- Jadwal Posyandu Terdekat --}}
        <x-card title="Jadwal Posyandu Terdekat" icon="bi-calendar-event" :flush="true">
            @if (Route::has('jadwal.index'))
                <x-slot:actions>
                    <a href="{{ route('jadwal.index') }}" class="btn btn-sm btn-outline-primary">Semua</a>
                </x-slot:actions>
            @endif
            <ul class="list-group list-group-flush">
                @forelse ($jadwalTerdekat as $j)
                    <li class="list-group-item d-flex align-items-start gap-3 py-3">
                        <span class="avatar teal"><i class="bi {{ $j->iconJenis() }}"></i></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-truncate">{{ $j->nama_kegiatan }}</div>
                            <div class="text-muted small">
                                {{ $j->tanggal?->format('d-m-Y') ?? '-' }} &middot; {{ $j->unit?->nama_pos ?? '-' }}
                            </div>
                        </div>
                        <x-badge variant="warm">{{ $j->labelJenis() }}</x-badge>
                    </li>
                @empty
                    <li class="list-group-item">
                        <x-empty-state class="py-3" icon="bi-calendar3" title="Belum ada jadwal terdekat" />
                    </li>
                @endforelse
            </ul>
        </x-card>

        <x-pengumuman-terbaru />
    </div>
</div>

<x-artikel-terbaru />

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('pkKaderActivities');
    if (!root) return;
    const tabs = root.querySelectorAll('[data-filter-tab]');
    const searchInput = document.getElementById('pkActivitySearch');
    const priorityToggle = document.getElementById('pkPriorityOnly');
    const rows = root.querySelectorAll('.pk-activity-row');
    const emptyFilter = document.getElementById('pkActivityEmptyFilter');
    let activeTab = 'semua';

    const applyFilter = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const onlyPriority = Boolean(priorityToggle?.checked);
        let visible = 0;

        rows.forEach((row) => {
            const matchTab = activeTab === 'semua' || row.dataset.kategori === activeTab;
            const matchPrio = !onlyPriority || row.dataset.prioritas === '1';
            const matchText = !q || (row.dataset.search || '').includes(q);
            const show = matchTab && matchPrio && matchText;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyFilter && rows.length > 0) {
            emptyFilter.classList.toggle('d-none', visible > 0);
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeTab = tab.dataset.filterTab || 'semua';
            applyFilter();
        });
    });
    searchInput?.addEventListener('input', applyFilter);
    priorityToggle?.addEventListener('change', applyFilter);
});
</script>
@endpush
