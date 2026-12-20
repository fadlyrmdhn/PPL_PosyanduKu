@extends('layouts.app')
@section('title', 'Detail Pengukuran')
@section('content')
@php
    $balita = $pengukuran->balita;
    $sg = $pengukuran->statusGizi;
    $badgeSg = fn (string $kat) => match (\App\Models\StatusGizi::warnaBadge($kat)) {
        'green'  => 'badge-sg-normal',
        'yellow' => 'badge-sg-kurang',
        'red'    => 'badge-sg-buruk',
        default  => 'badge-sg-lebih',
    };
@endphp

<x-page-head title="Detail Pengukuran — {{ $balita?->nama ?? '-' }}" subtitle="Hasil pengukuran pertumbuhan dan perhitungan status gizi otomatis WHO 2006.">
    <a href="{{ route('pengukuran.edit', $pengukuran) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Ubah</a>
    <form method="POST" action="{{ route('pengukuran.destroy', $pengukuran) }}" class="d-inline"
          onsubmit="return confirm('Hapus data pengukuran ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
    </form>
    <x-back-button :href="$balita ? route('pengukuran.index', ['balita_id' => $balita->id]) : route('pengukuran.index')" label="Riwayat" />
</x-page-head>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-emoji-smile"></i> Data Balita</div>
            <div class="card-body">
                <dl class="row mb-0 detail-list">
                    <dt class="col-sm-5">Nama</dt><dd class="col-sm-7">{{ $balita?->nama ?? '-' }}</dd>
                    <dt class="col-sm-5">Jenis Kelamin</dt><dd class="col-sm-7">{{ $balita?->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                    <dt class="col-sm-5">Tanggal Lahir</dt><dd class="col-sm-7 mb-0">{{ $balita?->tanggal_lahir?->format('d M Y') ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-rulers"></i> Hasil Pengukuran</div>
            <div class="card-body">
                <dl class="row mb-0 detail-list">
                    <dt class="col-sm-5">Tanggal Ukur</dt><dd class="col-sm-7">{{ $pengukuran->tanggal_ukur->format('d M Y') }}</dd>
                    <dt class="col-sm-5">Usia Saat Ukur</dt><dd class="col-sm-7"><strong>{{ $pengukuran->usia_bulan }} bulan</strong></dd>
                    <dt class="col-sm-5">Berat Badan</dt><dd class="col-sm-7">{{ number_format((float) $pengukuran->berat_badan, 2) }} kg</dd>
                    <dt class="col-sm-5">Tinggi/Panjang Badan</dt><dd class="col-sm-7">{{ number_format((float) $pengukuran->tinggi_badan, 2) }} cm</dd>
                    <dt class="col-sm-5">Cara Ukur</dt><dd class="col-sm-7">{{ ucfirst($pengukuran->cara_ukur) }}</dd>
                    @if ($pengukuran->lingkar_kepala)
                        <dt class="col-sm-5">Lingkar Kepala</dt><dd class="col-sm-7">{{ number_format((float) $pengukuran->lingkar_kepala, 1) }} cm</dd>
                    @endif
                    @if ($pengukuran->lila)
                        <dt class="col-sm-5">LiLA</dt><dd class="col-sm-7">{{ number_format((float) $pengukuran->lila, 1) }} cm</dd>
                    @endif
                    <dt class="col-sm-5">Dicatat oleh</dt><dd class="col-sm-7 mb-0">{{ $pengukuran->user?->nama ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-clipboard2-pulse"></i> Status Gizi Otomatis (WHO 2006)</div>
    @if ($sg)
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Indikator</th>
                        <th>Z-Score</th>
                        <th>Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>BB/U (Berat Badan per Umur)</td>
                        <td>{{ $sg->zscore_bb_u !== null ? number_format((float) $sg->zscore_bb_u, 3) : '-' }}</td>
                        <td>
                            @if ($sg->kategori_bb_u)
                                <span class="{{ $badgeSg($sg->kategori_bb_u) }}">{{ $sg->kategori_bb_u }}</span>
                            @else - @endif
                        </td>
                    </tr>
                    <tr>
                        <td>TB/U (Tinggi Badan per Umur)</td>
                        <td>{{ $sg->zscore_tb_u !== null ? number_format((float) $sg->zscore_tb_u, 3) : '-' }}</td>
                        <td>
                            @if ($sg->kategori_tb_u)
                                <span class="{{ $badgeSg($sg->kategori_tb_u) }}">{{ $sg->kategori_tb_u }}</span>
                            @else - @endif
                        </td>
                    </tr>
                    <tr>
                        <td>BB/TB (Berat Badan per Tinggi Badan)</td>
                        <td>{{ $sg->zscore_bb_tb !== null ? number_format((float) $sg->zscore_bb_tb, 3) : '-' }}</td>
                        <td>
                            @if ($sg->kategori_bb_tb)
                                <span class="{{ $badgeSg($sg->kategori_bb_tb) }}">{{ $sg->kategori_bb_tb }}</span>
                            @else - @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted small">
            Ambang batas WHO 2006 — Normal: z-score ≥ −2 s.d. ≤ 2 | Kurang/Pendek/Kurus: &lt; −2 | Buruk/Sangat Pendek/Sangat Kurus: &lt; −3
        </div>
    @else
        <div class="card-body">
            <x-empty-state icon="bi-info-circle" title="Status gizi belum tersedia" description="Data referensi antropometri tidak ditemukan untuk usia atau tinggi ini." />
        </div>
    @endif
</div>
@endsection
