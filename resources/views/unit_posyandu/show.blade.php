@extends('layouts.app')
@section('title', 'Detail Unit Posyandu')
@section('content')
<x-page-head title="Detail Unit Posyandu">
    <a href="{{ route('unit-posyandu.edit', $unit) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    <a href="{{ route('unit-posyandu.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="card mb-3"><div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
    <span class="avatar lg teal"><i class="bi bi-geo-alt-fill"></i></span>
    <div>
        <h5 class="mb-1">{{ $unit->nama_pos }}</h5>
        <span class="pk-badge teal">{{ $unit->rw_dusun }}</span>
        <span class="pk-badge warm"><i class="bi bi-emoji-smile"></i> {{ $unit->balita->count() }} balita</span>
        @if ($unit->relationLoaded('kader'))
            <span class="pk-badge teal"><i class="bi bi-people"></i> {{ $unit->kader->count() }} kader</span>
        @endif
    </div>
</div></div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-info-circle"></i> Informasi Unit Posyandu</div>
    <div class="card-body">
        <dl class="row mb-0 detail-list">
            <dt class="col-sm-3">Nama pos</dt><dd class="col-sm-9">{{ $unit->nama_pos }}</dd>
            <dt class="col-sm-3">RW/Dusun</dt><dd class="col-sm-9">{{ $unit->rw_dusun }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $unit->alamat ?: '-' }}</dd>
            <dt class="col-sm-3">Jumlah balita</dt><dd class="col-sm-9 mb-0">{{ $unit->balita->count() }} balita terdaftar</dd>
        </dl>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-emoji-smile"></i> Daftar Balita Terdaftar</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Balita</th>
                    <th>Tgl. Lahir</th>
                    <th>JK</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($unit->balita as $b)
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
                    <td class="text-nowrap">{{ $b->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td>
                    <td>
                        <span class="pk-badge {{ $kelas }}">
                            <i class="bi bi-gender-{{ $b->jenis_kelamin === 'L' ? 'male' : 'female' }}"></i>
                            {{ $b->jenis_kelamin }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        @if (Route::has('balita.show'))
                            <a href="{{ route('balita.show', $b) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detail Balita" aria-label="Detail Balita">
                                <i class="bi bi-eye"></i>
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <div class="empty">
                            <i class="bi bi-emoji-smile"></i>
                            Belum ada balita terdaftar pada unit posyandu ini.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($unit->relationLoaded('kader'))
<div class="card">
    <div class="card-header"><i class="bi bi-people"></i> Kader Terdaftar</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Nama Kader</th>
                    <th>No. HP</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($unit->kader as $k)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar {{ $k->jenis_kelamin === 'L' ? 'boy' : 'girl' }}">
                                {{ strtoupper(substr($k->nama, 0, 1)) }}
                            </span>
                            <div>
                                <strong>{{ $k->nama }}</strong>
                                <div class="text-muted small">{{ $k->nik }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $k->no_hp ?: '-' }}</td>
                    <td><span class="pk-badge {{ $k->badgeStatus() }}">{{ $k->labelStatus() }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">
                        <div class="empty">
                            <i class="bi bi-people"></i>
                            Belum ada kader terdaftar pada unit posyandu ini.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
