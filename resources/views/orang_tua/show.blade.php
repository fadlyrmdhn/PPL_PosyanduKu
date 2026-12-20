@extends('layouts.app')
@section('title', 'Detail Orang Tua/Wali')
@section('content')
<x-page-head title="Detail Orang Tua/Wali">
    <a href="{{ route('orang-tua.edit', $orangTua) }}" class="btn btn-success"><i class="bi bi-pencil"></i> Ubah</a>
    <a href="{{ route('orang-tua.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Kembali</a>
</x-page-head>

<div class="card mb-3"><div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
    <span class="avatar lg teal">{{ strtoupper(substr($orangTua->nama, 0, 1)) }}</span>
    <div>
        <h5 class="mb-1">{{ $orangTua->nama }}</h5>
        <span class="pk-badge warm">{{ ucfirst($orangTua->hubungan) }}</span>
        <span class="pk-badge teal"><i class="bi bi-emoji-smile"></i> {{ $orangTua->balita->count() }} balita</span>
    </div>
</div></div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-person-vcard"></i> Identitas Orang Tua/Wali</div>
    <div class="card-body">
        <dl class="row mb-0 detail-list">
            <dt class="col-sm-3">NIK</dt><dd class="col-sm-9">{{ $orangTua->nik }}</dd>
            <dt class="col-sm-3">Hubungan</dt><dd class="col-sm-9">{{ ucfirst($orangTua->hubungan) }}</dd>
            <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9">{{ $orangTua->no_hp ?: '-' }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $orangTua->alamat ?: '-' }}</dd>
            <dt class="col-sm-3">Akun login</dt>
            <dd class="col-sm-9 mb-0">
                @if ($orangTua->user)
                    {{ $orangTua->user->nama }} ({{ $orangTua->user->username }})
                @else
                    <span class="text-muted">Belum terhubung</span>
                @endif
            </dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-emoji-smile"></i> Balita Terhubung</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Balita</th>
                    <th>Tgl. Lahir</th>
                    <th>JK</th>
                    <th>Unit Posyandu</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orangTua->balita as $b)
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
                    <td>
                        @if ($b->unitPosyandu)
                            <span class="pk-badge teal"><i class="bi bi-geo-alt"></i> {{ $b->unitPosyandu->nama_pos }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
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
                    <td colspan="5">
                        <div class="empty">
                            <i class="bi bi-emoji-smile"></i>
                            Belum ada balita yang dikaitkan.
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
