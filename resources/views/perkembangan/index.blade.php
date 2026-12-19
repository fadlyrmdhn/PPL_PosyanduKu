@extends('layouts.app')
@section('title', 'Pemantauan Perkembangan Anak')
@section('content')
@use('App\Models\PemantauanPerkembangan')

<x-page-head title="Pemantauan Perkembangan Anak" subtitle="Pilih balita untuk melihat riwayat atau mencatat pemantauan perkembangan.">
    @if ($balitaTerpilih)
        <a href="{{ route('perkembangan.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left"></i> Pilih Balita Lain
        </a>
        <a href="{{ route('perkembangan.create', ['balita_id' => $balitaTerpilih->id]) }}" class="btn btn-success">
            <i class="bi bi-plus-lg"></i> Catat Perkembangan
        </a>
    @else
        <a href="{{ route('perkembangan.create') }}" class="btn btn-success">
            <i class="bi bi-plus-lg"></i> Catat Perkembangan
        </a>
    @endif
</x-page-head>

@if ($balitaTerpilih)
    @php $kelas = $balitaTerpilih->jenis_kelamin === 'L' ? 'boy' : 'girl'; @endphp
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar {{ $kelas }}">{{ strtoupper(substr($balitaTerpilih->nama, 0, 1)) }}</span>
                <div>
                    <h6 class="mb-1">{{ $balitaTerpilih->nama }}</h6>
                    <div class="text-muted small">
                        NIK {{ $balitaTerpilih->nik }} &middot;
                        Lahir {{ $balitaTerpilih->tanggal_lahir->format('d-m-Y') }} &middot;
                        {{ $balitaTerpilih->unitPosyandu?->nama_pos ?? '-' }}
                    </div>
                </div>
            </div>
            <span class="pk-badge {{ $kelas }}">
                <i class="bi bi-gender-{{ $kelas === 'boy' ? 'male' : 'female' }}"></i>
                {{ $kelas === 'boy' ? 'Laki-laki' : 'Perempuan' }}
            </span>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-clipboard2-check"></i>
            Riwayat Pemantauan Perkembangan — <strong>{{ $balitaTerpilih->nama }}</strong>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tgl. Kunjungan</th>
                        <th>Usia</th>
                        <th>Motorik</th>
                        <th>Bahasa</th>
                        <th>Sosial</th>
                        <th>Interpretasi</th>
                        <th>Catatan</th>
                        <th>Dicatat Oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $item)
                        <tr>
                            <td>{{ $item->tanggal_kunjungan->format('d-m-Y') }}</td>
                            <td>{{ $item->usia_bulan }} bulan</td>
                            <td>
                                <span class="pk-badge {{ PemantauanPerkembangan::badgeAspek($item->motorik) }}">
                                    {{ PemantauanPerkembangan::labelAspek($item->motorik) }}
                                </span>
                            </td>
                            <td>
                                <span class="pk-badge {{ PemantauanPerkembangan::badgeAspek($item->bahasa) }}">
                                    {{ PemantauanPerkembangan::labelAspek($item->bahasa) }}
                                </span>
                            </td>
                            <td>
                                <span class="pk-badge {{ PemantauanPerkembangan::badgeAspek($item->sosial) }}">
                                    {{ PemantauanPerkembangan::labelAspek($item->sosial) }}
                                </span>
                            </td>
                            <td>
                                <span class="pk-badge {{ PemantauanPerkembangan::badgeInterpretasi($item->interpretasi) }}">
                                    {{ $item->interpretasi }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $item->catatan ?: '-' }}</td>
                            <td class="text-muted small">{{ $item->pencatat?->nama ?? '-' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('perkembangan.edit', $item) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('perkembangan.destroy', $item) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus data pemantauan perkembangan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="empty">
                                    <i class="bi bi-clipboard2-check"></i>
                                    Belum ada data pemantauan perkembangan untuk balita ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <form method="GET" action="{{ route('perkembangan.index') }}" class="filter-bar row g-2">
        <div class="col-md-10 search-wrap">
            <i class="bi bi-search" style="left:1.6rem"></i>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau NIK balita">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-success"><i class="bi bi-search"></i> Cari</button>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Balita</th>
                        <th>Tgl. Lahir</th>
                        <th>JK</th>
                        <th>Posyandu</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarBalita as $b)
                        @php $kelas = $b->jenis_kelamin === 'L' ? 'boy' : 'girl'; @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar {{ $kelas }}">{{ strtoupper(substr($b->nama, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $b->nama }}</strong>
                                        <div class="text-muted small">{{ $b->nik }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $b->tanggal_lahir->format('d-m-Y') }}</td>
                            <td>
                                <span class="pk-badge {{ $kelas }}">
                                    <i class="bi bi-gender-{{ $b->jenis_kelamin === 'L' ? 'male' : 'female' }}"></i>
                                    {{ $b->jenis_kelamin }}
                                </span>
                            </td>
                            <td><span class="pk-badge teal">{{ $b->unitPosyandu?->nama_pos ?? '-' }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('perkembangan.index', ['balita_id' => $b->id]) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-clock-history"></i> Lihat Riwayat
                                </a>
                                <a href="{{ route('perkembangan.create', ['balita_id' => $b->id]) }}" class="btn btn-sm btn-success">
                                    <i class="bi bi-plus-lg"></i> Catat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty">
                                    <i class="bi bi-emoji-smile"></i>
                                    Belum ada data balita.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $daftarBalita->links() }}</div>
@endif
@endsection

