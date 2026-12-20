@extends('layouts.app')
@section('title', 'Data KIPI')
@section('content')
<x-page-head title="Data KIPI" subtitle="Catatan Kejadian Ikutan Pasca Imunisasi pada balita.">
    <a href="{{ route('kipi.rekap') }}" class="btn btn-outline-primary">
        <i class="bi bi-bar-chart-line"></i> Rekap KIPI
    </a>
    <a href="{{ route('kipi.create') }}" class="btn btn-success">
        <i class="bi bi-plus-lg"></i> Catat KIPI
    </a>
</x-page-head>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="{{ route('kipi.index') }}" class="card quick">
            <span class="ico"><i class="bi bi-clipboard2-pulse"></i></span>
            <div>
                <strong class="fs-5">{{ $ringkasan['total'] }}</strong>
                <div class="text-muted small">Total Kasus KIPI</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kipi.index', ['keparahan' => 'ringan']) }}" class="card quick">
            <span class="ico"><i class="bi bi-check-circle"></i></span>
            <div>
                <strong class="fs-5">{{ $ringkasan['ringan'] }}</strong>
                <div class="text-muted small">Reaksi Ringan</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kipi.index', ['keparahan' => 'sedang']) }}" class="card quick">
            <span class="ico warm"><i class="bi bi-exclamation-diamond"></i></span>
            <div>
                <strong class="fs-5">{{ $ringkasan['sedang'] }}</strong>
                <div class="text-muted small">Reaksi Sedang</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kipi.index', ['keparahan' => 'berat']) }}" class="card quick">
            <span class="ico pink"><i class="bi bi-exclamation-octagon"></i></span>
            <div>
                <strong class="fs-5">{{ $ringkasan['berat'] }}</strong>
                <div class="text-muted small">Reaksi Berat</div>
            </div>
        </a>
    </div>
</div>

<form method="GET" action="{{ route('kipi.index') }}" class="filter-bar row g-2 mb-3">
    <div class="col-md-4 search-wrap">
        <i class="bi bi-search" style="left:1.6rem"></i>
        <input type="text" name="q" value="{{ $cari }}" class="form-control" placeholder="Cari nama balita">
    </div>
    <div class="col-md-2">
        <select name="keparahan" class="form-select">
            <option value="">Semua keparahan</option>
            @foreach (\App\Models\Kipi::TINGKAT_KEPARAHAN as $opsi)
                <option value="{{ $opsi }}" @selected($keparahan === $opsi)>{{ ucfirst($opsi) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="vaksin" class="form-select">
            <option value="">Semua vaksin</option>
            @foreach ($vaksinList as $v)
                <option value="{{ $v->id }}" @selected($idVaksin === $v->id)>{{ $v->nama_vaksin }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="dari" value="{{ $dari }}" class="form-control" title="Dari tanggal">
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-success flex-grow-1"><i class="bi bi-funnel"></i> Cari</button>
        @if ($cari !== '' || $keparahan || $idVaksin || $dari || $sampai)
            <a href="{{ route('kipi.index') }}" class="btn btn-light border" title="Reset filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        @endif
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Balita</th>
                    <th>Vaksin</th>
                    <th>Jenis Reaksi</th>
                    <th>Tingkat Keparahan</th>
                    <th>Tgl. Kejadian</th>
                    <th>Dicatat Oleh</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($kipi as $k)
                <tr>
                    <td>
                        <strong>{{ $k->balita->nama }}</strong>
                        <div class="text-muted small">{{ $k->balita->nik }}</div>
                    </td>
                    <td>
                        {{ $k->imunisasi->vaksin->nama_vaksin }}
                        <div class="text-muted small">Imunisasi: {{ $k->imunisasi->tanggal_pemberian->format('d-m-Y') }}</div>
                    </td>
                    <td>
                        {{ $k->jenis_reaksi }}
                        <div class="text-muted small">{{ \Illuminate\Support\Str::limit($k->tindak_lanjut, 55) }}</div>
                    </td>
                    <td>
                        <span class="{{ $k->badgeClass() }}">{{ $k->labelKeparahan() }}</span>
                    </td>
                    <td class="text-nowrap">{{ $k->tanggal_kejadian->format('d-m-Y') }}</td>
                    <td class="text-muted small">{{ $k->pencatat->nama }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('kipi.show', $k) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('kipi.edit', $k) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('kipi.destroy', $k) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus catatan KIPI ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><i class="bi bi-exclamation-triangle"></i>Belum ada catatan KIPI.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $kipi->links() }}</div>
@endsection
