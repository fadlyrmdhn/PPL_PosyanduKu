@extends('layouts.app')
@section('title', 'Pengukuran Pertumbuhan')
@section('content')
<x-page-head title="Pengukuran Pertumbuhan & Status Gizi" subtitle="Pilih balita untuk melihat riwayat pengukuran dan perhitungan Z-score WHO 2006.">
    @if ($balita)
        <a href="{{ route('pengukuran.create', ['balita_id' => $balita->id]) }}" class="btn btn-success">
            <i class="bi bi-plus-lg"></i> Catat Pengukuran Baru
        </a>
    @else
        <a href="{{ route('pengukuran.create') }}" class="btn btn-success">
            <i class="bi bi-plus-lg"></i> Catat Pengukuran
        </a>
    @endif
</x-page-head>

{{-- Pilih Balita --}}
<form method="GET" action="{{ route('pengukuran.index') }}" class="filter-bar row g-2 align-items-end mb-4">
    <div class="col-md-10">
        <label class="form-label" for="balitaSelect">Pilih Balita</label>
        <select id="balitaSelect" name="balita_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- Pilih Balita --</option>
            @foreach ($balitaList as $b)
                <option value="{{ $b->id }}" @selected(optional($balita)->id == $b->id)>
                    {{ $b->nama }} ({{ $b->jenis_kelamin }}) — lahir {{ $b->tanggal_lahir->format('d M Y') }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Tampilkan</button>
    </div>
</form>

@if ($balita)
    @php
        $kelas = $balita->jenis_kelamin === 'L' ? 'boy' : 'girl';
        $badgeSg = fn (string $kat) => match (\App\Models\StatusGizi::warnaBadge($kat)) {
            'green'  => 'badge-sg-normal',
            'yellow' => 'badge-sg-kurang',
            'red'    => 'badge-sg-buruk',
            default  => 'badge-sg-lebih',
        };
    @endphp

    {{-- Header Balita --}}
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar lg {{ $kelas }}">{{ strtoupper(substr($balita->nama, 0, 1)) }}</span>
                <div>
                    <h5 class="mb-1">{{ $balita->nama }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <x-badge :variant="$kelas" :icon="$balita->jenis_kelamin === 'L' ? 'bi-gender-male' : 'bi-gender-female'">
                            {{ $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                        </x-badge>
                        <x-badge variant="violet" icon="bi-calendar3">Lahir {{ $balita->tanggal_lahir->format('d M Y') }}</x-badge>
                    </div>
                </div>
            </div>
            <a href="{{ route('pengukuran.create', ['balita_id' => $balita->id]) }}" class="btn btn-success">
                <i class="bi bi-plus-lg"></i> Catat Pengukuran Baru
            </a>
        </div>
    </div>

    {{-- Riwayat Pengukuran --}}
    <div class="card">
        <div class="card-header"><i class="bi bi-graph-up-arrow"></i> Riwayat Pengukuran &amp; Status Gizi</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Usia (bln)</th>
                        <th>BB (kg)</th>
                        <th>TB (cm)</th>
                        <th>Status BB/U</th>
                        <th>Status TB/U</th>
                        <th>Status BB/TB</th>
                        <th>Dicatat oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($riwayat as $p)
                    @php $sg = $p->statusGizi; @endphp
                    <tr>
                        <td class="text-nowrap"><strong>{{ $p->tanggal_ukur->format('d M Y') }}</strong></td>
                        <td>{{ $p->usia_bulan }} bln</td>
                        <td>{{ number_format((float) $p->berat_badan, 1) }}</td>
                        <td>{{ number_format((float) $p->tinggi_badan, 1) }}</td>
                        <td>
                            @if ($sg?->kategori_bb_u)
                                <span class="{{ $badgeSg($sg->kategori_bb_u) }}">{{ $sg->kategori_bb_u }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($sg?->kategori_tb_u)
                                <span class="{{ $badgeSg($sg->kategori_tb_u) }}">{{ $sg->kategori_tb_u }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($sg?->kategori_bb_tb)
                                <span class="{{ $badgeSg($sg->kategori_bb_tb) }}">{{ $sg->kategori_bb_tb }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $p->user?->nama ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('pengukuran.show', $p) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail" aria-label="Detail"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('pengukuran.edit', $p) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('pengukuran.destroy', $p) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus data pengukuran ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-empty-state icon="bi-graph-up-arrow" title="Belum ada riwayat pengukuran untuk balita ini." description="Klik Catat Pengukuran Baru untuk menambahkan pengukuran pertama." />
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-body">
            <x-empty-state icon="bi-person-check" title="Pilih balita terlebih dahulu" description="Gunakan dropdown di atas untuk melihat riwayat pengukuran dan status gizi." />
        </div>
    </div>
@endif
@endsection
