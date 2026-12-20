@extends('layouts.app')

@section('title', 'Laporan Bulanan')

@section('content')

<x-page-head
    title="Laporan Bulanan"
    subtitle="Rekap jumlah balita hadir dan ditimbang pada setiap periode."
>
    <a href="{{ route('laporan-bulanan.create') }}" class="btn btn-success">
        <i class="bi bi-plus-lg"></i> Tambah Laporan
    </a>
</x-page-head>

@php
    $namaBulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];
@endphp

<form method="GET" class="filter-bar row g-2 mb-3">

    <div class="col-md-3">
        <select name="bulan" class="form-select">
            <option value="">Semua bulan</option>

            @foreach ($namaBulan as $angka => $nama)
                <option value="{{ $angka }}"
                    @selected(request('bulan') == $angka)>
                    {{ $nama }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <input type="number" name="tahun"
               value="{{ request('tahun') }}"
               class="form-control"
               placeholder="Tahun">
    </div>

    <div class="col-md-4">
        <select name="id_unit" class="form-select">
            <option value="">Semua unit Posyandu</option>

            @foreach ($units as $unit)
                <option value="{{ $unit->id }}"
                    @selected(request('id_unit') == $unit->id)>
                    {{ $unit->nama_pos }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-2 d-grid">
        <button class="btn btn-success">
            <i class="bi bi-funnel"></i> Filter
        </button>
    </div>

</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">

            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Unit Posyandu</th>
                    <th>Balita Hadir</th>
                    <th>Ditimbang</th>
                    <th>Pembuat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($laporan as $item)
                    <tr>
                        <td>
                            <strong>
                                {{ $namaBulan[$item->bulan] }}
                                {{ $item->tahun }}
                            </strong>
                        </td>

                        <td>
                            {{ $item->unitPosyandu?->nama_pos ?? '-' }}
                        </td>

                        <td>
                            {{ number_format($item->jumlah_balita_hadir) }}
                        </td>

                        <td>
                            {{ number_format($item->jumlah_balita_ditimbang) }}
                        </td>

                        <td>
                            {{ $item->user?->nama ?? '-' }}
                        </td>

                        <td class="text-end text-nowrap">

                            <a href="{{ route('laporan-bulanan.show', $item) }}"
                               class="btn btn-sm btn-outline-secondary btn-icon"
                               title="Detail">
                                <i class="bi bi-eye"></i>
                            </a>

                            <a href="{{ route('laporan-bulanan.edit', $item) }}"
                               class="btn btn-sm btn-outline-primary btn-icon"
                               title="Ubah">
                                <i class="bi bi-pencil"></i>
                            </a>

                            <form action="{{ route('laporan-bulanan.destroy', $item) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-sm btn-outline-danger btn-icon"
                                        title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <i class="bi bi-file-earmark-text"></i>
                                Belum ada laporan bulanan.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>
</div>

<div class="mt-3">
    {{ $laporan->links() }}
</div>

@endsection
