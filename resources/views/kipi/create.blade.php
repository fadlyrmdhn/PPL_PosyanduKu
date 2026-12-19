@extends('layouts.app')
@section('title', 'Catat KIPI')
@section('content')
<x-page-head title="Catat KIPI" subtitle="Pilih balita terlebih dahulu untuk menampilkan riwayat imunisasinya.">
    <a href="{{ route('kipi.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-head>

{{-- Langkah 1: Pilih balita (tanpa JavaScript, cukup submit form GET) --}}
<form method="GET" action="{{ route('kipi.create') }}" class="filter-bar mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label small mb-1">1. Pilih Balita <span class="text-danger">*</span></label>
            <select name="balita" class="form-select">
                <option value="">-- Pilih balita --</option>
                @foreach ($balita as $b)
                    <option value="{{ $b->id }}" @selected($balitaTerpilih?->id == $b->id)>{{ $b->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-grid">
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-search"></i> Tampilkan Imunisasi
            </button>
        </div>
    </div>
</form>

@if ($balitaTerpilih)
    @if ($imunisasi->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-info-circle-fill"></i>
            Balita <strong>{{ $balitaTerpilih->nama }}</strong> belum memiliki catatan imunisasi. Catat imunisasi terlebih dahulu sebelum mencatat KIPI.
        </div>
    @else
        <div class="card">
            <div class="card-header">2. Isi Catatan KIPI — <strong>{{ $balitaTerpilih->nama }}</strong></div>
            <div class="card-body p-4">
                <form action="{{ route('kipi.store') }}" method="POST">
                    @csrf
                    @include('kipi._form', ['balitaTerpilih' => $balitaTerpilih, 'imunisasi' => $imunisasi])
                    <div class="mt-4">
                        <button class="btn btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
@endsection
