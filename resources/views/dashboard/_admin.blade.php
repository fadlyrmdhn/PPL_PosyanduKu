@php
    $kpi = $data['kpi'] ?? [];
    $tren = $data['trenBulanan'] ?? ['items' => [], 'max' => 1];
    $unitPerforma = $data['unitPerforma'] ?? collect();
    $maxGrafik = max(1, (int) ($tren['max'] ?? 1));
@endphp

{{-- Hero --}}
<div class="hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
        <div>
            <span class="pk-badge" style="background: rgba(255,255,255,.2); color: #fff;">
                <i class="bi bi-stars"></i> {{ $judul }}
            </span>
            <h3 class="mt-2 mb-1">Halo, {{ auth()->user()->nama }}!</h3>
            <p class="mb-0 opacity-75">Ringkasan operasional posyandu, tren pelayanan 6 bulan, dan kelengkapan data unit.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Route::has('unit-posyandu.index'))
                <a href="{{ route('unit-posyandu.index') }}" class="btn btn-light fw-semibold" style="color: var(--pk-primary-dark);">
                    <i class="bi bi-geo-alt"></i> Kelola Unit
                </a>
            @endif
            @if (Route::has('kader.index'))
                <a href="{{ route('kader.index') }}" class="btn text-white border border-white border-opacity-50" style="background: rgba(255,255,255,.16);">
                    <i class="bi bi-person-badge"></i> Data Kader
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
            subtitle="Unit Posyandu: {{ number_format($kpi['total_unit'] ?? 0) }} pos"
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
            subtitle="Orang Tua/Wali: {{ number_format($kpi['total_orang_tua'] ?? 0) }}"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-pemeriksaan-bulan-ini"
            label="Layanan Bulan Ini"
            :value="number_format($kpi['pemeriksaan_bulan_ini'] ?? 0)"
            icon="bi-graph-up-arrow"
            tone="emerald"
            subtitle="Kader aktif: {{ number_format($kpi['total_kader_aktif'] ?? 0) }} kader"
            :href="Route::has('pengukuran.index') ? route('pengukuran.index') : null"
        />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            dusk="stat-perlu-perhatian"
            label="Perlu Perhatian"
            :value="number_format($kpi['perlu_perhatian'] ?? 0)"
            icon="bi-exclamation-triangle-fill"
            :tone="($kpi['perlu_perhatian'] ?? 0) > 0 ? 'amber' : 'emerald'"
            subtitle="Stok &amp; kasus prioritas"
            :badge="($kpi['laporan_bulan_ini'] ?? 0).' lap. bln ini'"
            badgeVariant="violet"
            :href="Route::has('stok-vitamin-obat.index') ? route('stok-vitamin-obat.index') : null"
        />
    </div>
</div>

{{-- Tren 6 Bulan & Peringatan Stok --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100" id="pkAdminTrendCard">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-bar-chart-fill"></i> Tren Pelayanan 6 Bulan Terakhir</span>
                <div class="pk-tabs" role="tablist" aria-label="Pilih periode grafik">
                    <button type="button" class="pk-tab active" data-period="6">6 Bulan</button>
                    <button type="button" class="pk-tab" data-period="3">3 Bulan</button>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex align-items-center gap-3 small">
                        <span class="d-inline-flex align-items-center gap-1">
                            <span style="width: 10px; height: 10px; border-radius: 3px; background: #7C3AED; display: inline-block;"></span>
                            Pemeriksaan &amp; Pengukuran
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span style="width: 10px; height: 10px; border-radius: 3px; background: #C084FC; display: inline-block;"></span>
                            Imunisasi
                        </span>
                    </div>
                    <span id="pkChartTooltip" class="small text-muted fw-semibold">Arahkan kursor ke batang untuk detail</span>
                </div>

                <div class="pk-chart-grid" id="pkChartGrid">
                    @foreach ($tren['items'] as $idx => $item)
                        @php
                            $hPeriksa = $maxGrafik > 0 ? max(4, (int) round(($item['pemeriksaan'] / $maxGrafik) * 100)) : 4;
                            $hImun = $maxGrafik > 0 ? max(4, (int) round(($item['imunisasi'] / $maxGrafik) * 100)) : 4;
                        @endphp
                        <div class="pk-chart-col" data-month-index="{{ $idx }}">
                            <div class="pk-chart-bars">
                                <div class="pk-chart-bar primary"
                                     style="height: {{ $hPeriksa }}%;"
                                     data-tooltip="{{ $item['label'] }}: {{ $item['pemeriksaan'] }} pemeriksaan/pengukuran"
                                     title="{{ $item['label'] }}: {{ $item['pemeriksaan'] }} pemeriksaan"></div>
                                <div class="pk-chart-bar accent"
                                     style="height: {{ $hImun }}%;"
                                     data-tooltip="{{ $item['label'] }}: {{ $item['imunisasi'] }} imunisasi"
                                     title="{{ $item['label'] }}: {{ $item['imunisasi'] }} imunisasi"></div>
                            </div>
                            <span class="pk-chart-label">{{ $item['short'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <x-stok-peringatan />
    </div>
</div>

{{-- Performa Per Unit Posyandu --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-building-check"></i> Ringkasan &amp; Kelengkapan Data per Unit Posyandu</span>
        <div class="search-wrap" style="min-width: 220px;">
            <i class="bi bi-search"></i>
            <input type="text" id="pkUnitSearch" class="form-control form-control-sm" placeholder="Filter unit posyandu...">
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0" dusk="table-recent-activities">
            <thead>
                <tr>
                    <th>Unit Posyandu</th>
                    <th class="text-center">Balita</th>
                    <th class="text-center">Ibu Hamil</th>
                    <th class="text-center">Kader</th>
                    <th>Laporan Bulan Ini</th>
                    <th>Kelengkapan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($unitPerforma as $row)
                    @php $u = $row['unit']; @endphp
                    <tr class="pk-unit-row" data-unit="{{ strtolower($u->nama_pos.' '.$u->rw_dusun) }}">
                        <td>
                            <a href="{{ Route::has('unit-posyandu.show') ? route('unit-posyandu.show', $u) : '#' }}" class="fw-semibold text-decoration-none">
                                {{ $u->nama_pos }}
                            </a>
                            <div class="text-muted small">{{ $u->rw_dusun }}</div>
                        </td>
                        <td class="text-center">{{ $row['balita_count'] }}</td>
                        <td class="text-center">{{ $row['bumil_count'] }}</td>
                        <td class="text-center">{{ $row['kader_count'] }}</td>
                        <td>
                            @if ($row['sudah_lapor'])
                                <x-badge variant="success" icon="bi-check-circle">Tercatat</x-badge>
                            @else
                                <x-badge variant="warning" icon="bi-clock">Belum ada</x-badge>
                            @endif
                        </td>
                        <td style="min-width: 140px;">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px; background: var(--pk-line);">
                                    <div class="progress-bar" style="width: {{ $row['skor'] }}%; background: var(--pk-primary);"></div>
                                </div>
                                <span class="small fw-semibold tabular-nums">{{ $row['skor'] }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-geo-alt" title="Belum ada unit posyandu" description="Tambahkan unit posyandu untuk melihat performa per wilayah." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Pintasan Admin + Pengumuman & Artikel --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="{{ route('balita.index') }}" class="card quick">
            <span class="ico"><i class="bi bi-emoji-smile"></i></span>
            <div><strong>Data Balita</strong><div class="text-muted small">Lihat dan kelola data balita</div></div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('orang-tua.index') }}" class="card quick">
            <span class="ico pink"><i class="bi bi-people"></i></span>
            <div><strong>Orang Tua/Wali</strong><div class="text-muted small">Kelola data orang tua dan wali</div></div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('unit-posyandu.index') }}" class="card quick">
            <span class="ico warm"><i class="bi bi-geo-alt"></i></span>
            <div><strong>Unit Posyandu</strong><div class="text-muted small">Atur pos dan wilayah layanan</div></div>
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-pengumuman-terbaru />
    </div>
    <div class="col-lg-6">
        <x-artikel-terbaru />
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartCard = document.getElementById('pkAdminTrendCard');
    if (chartCard) {
        const tooltip = document.getElementById('pkChartTooltip');
        const cols = chartCard.querySelectorAll('.pk-chart-col');
        const grid = document.getElementById('pkChartGrid');
        chartCard.querySelectorAll('.pk-chart-bar').forEach((bar) => {
            bar.addEventListener('mouseenter', () => {
                if (tooltip) tooltip.textContent = bar.dataset.tooltip || '';
            });
        });
        chartCard.querySelectorAll('[data-period]').forEach((btn) => {
            btn.addEventListener('click', () => {
                chartCard.querySelectorAll('[data-period]').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                const period = Number(btn.dataset.period || 6);
                if (grid) grid.style.gridTemplateColumns = `repeat(${period}, minmax(0, 1fr))`;
                cols.forEach((col, i) => {
                    col.classList.toggle('d-none', period === 3 && i < 3);
                });
            });
        });
    }

    const unitSearch = document.getElementById('pkUnitSearch');
    if (unitSearch) {
        const unitRows = document.querySelectorAll('.pk-unit-row');
        unitSearch.addEventListener('input', () => {
            const q = unitSearch.value.trim().toLowerCase();
            unitRows.forEach((r) => {
                r.classList.toggle('d-none', Boolean(q) && !(r.dataset.unit || '').includes(q));
            });
        });
    }
});
</script>
@endpush
