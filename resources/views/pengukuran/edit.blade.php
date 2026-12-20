@extends('layouts.app')
@section('title', 'Ubah Pengukuran')
@section('content')
<x-page-head title="Ubah Data Pengukuran" :subtitle="$pengukuran->balita?->nama">
    <x-back-button :href="route('pengukuran.show', $pengukuran)" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('pengukuran.update', $pengukuran) }}">
            @csrf @method('PUT')
            @include('pengukuran._form', ['pengukuran' => $pengukuran])
            <div class="mt-4 d-flex gap-2 flex-wrap">
                <x-button type="submit" variant="primary" icon="bi-check-lg" loadingText="Memperbarui...">Simpan &amp; Hitung Ulang Status Gizi</x-button>
                <a href="{{ route('pengukuran.show', $pengukuran) }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
