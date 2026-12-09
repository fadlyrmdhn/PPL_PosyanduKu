@extends('layouts.app')
@section('title', 'Detail Ibu Hamil')
@section('content')
<x-page-head title="Detail Ibu Hamil">
    <a href="{{ route('ibu-hamil.pemeriksaan.create', $ibuHamil) }}" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Pemeriksaan</a>
    <a href="{{ route('ibu-hamil.edit', $ibuHamil) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Ubah</a>
    <form action="{{ route('ibu-hamil.destroy', $ibuHamil) }}" method="POST" class="d-inline"
          onsubmit="return confirm('Menghapus data ibu hamil ini juga akan menghapus seluruh riwayat pemeriksaannya.')">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
    </form>
    <a href="{{ route('ibu-hamil.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="card mb-3"><div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
    <span class="avatar lg girl">{{ strtoupper(substr($ibuHamil->nama, 0, 1)) }}</span>
    <div>
        <h5 class="mb-1">{{ $ibuHamil->nama }}</h5>
        <span class="pk-badge warm"><i class="bi bi-calendar-heart"></i> {{ $ibuHamil->umur }} tahun</span>
        <span class="pk-badge teal"><i class="bi bi-geo-alt"></i> {{ $ibuHamil->unit->nama_pos }} ({{ $ibuHamil->unit->rw_dusun }})</span>
    </div>
</div></div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-person-vcard"></i> Identitas Ibu Hamil</div>
    <div class="card-body">
        <dl class="row mb-0 detail-list">
            <dt class="col-sm-3">NIK</dt><dd class="col-sm-9">{{ $ibuHamil->nik }}</dd>
            <dt class="col-sm-3">Tanggal lahir</dt><dd class="col-sm-9">{{ $ibuHamil->tanggal_lahir->format('d-m-Y') }} ({{ $ibuHamil->umur }} tahun)</dd>
            <dt class="col-sm-3">Unit posyandu</dt><dd class="col-sm-9">{{ $ibuHamil->unit->nama_pos }} ({{ $ibuHamil->unit->rw_dusun }})</dd>
            <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9">{{ $ibuHamil->no_hp ?: '-' }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9 mb-0">{{ $ibuHamil->alamat ?: '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-clipboard2-pulse"></i> Riwayat Pemeriksaan Kehamilan</span>
        <a href="{{ route('ibu-hamil.pemeriksaan.create', $ibuHamil) }}" class="btn btn-sm btn-success">
            <i class="bi bi-plus-lg"></i> Tambah Pemeriksaan
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Tanggal Periksa</th>
                    <th>Usia Kandungan</th>
                    <th>Berat Badan</th>
                    <th>Tekanan Darah</th>
                    <th>Keluhan</th>
                    <th>Pencatat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($ibuHamil->pemeriksaan as $p)
                <tr>
                    <td class="text-nowrap"><strong>{{ $p->tanggal_periksa->format('d-m-Y') }}</strong></td>
                    <td class="text-nowrap"><span class="pk-badge teal">{{ $p->usia_kandungan }} minggu</span></td>
                    <td class="text-nowrap">{{ number_format((float) $p->berat_badan, 2, ',', '.') }} kg</td>
                    <td class="text-nowrap"><span class="pk-badge warm">{{ $p->tekanan_darah }} mmHg</span></td>
                    <td>{{ $p->keluhan ?: '-' }}</td>
                    <td class="text-muted small">{{ $p->pencatat?->nama ?? '-' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('ibu-hamil.pemeriksaan.edit', [$ibuHamil, $p]) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Ubah">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('ibu-hamil.pemeriksaan.destroy', [$ibuHamil, $p]) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus data pemeriksaan ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            <i class="bi bi-clipboard2-pulse"></i>
                            Belum ada riwayat pemeriksaan kehamilan.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
