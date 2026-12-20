@extends('layouts.app')
@section('title', 'Catat Pengukuran')
@section('content')
<x-page-head title="Catat Pengukuran Baru" subtitle="Catat berat badan, tinggi badan, dan indikator antropometri balita.">
    <x-back-button :href="route('pengukuran.index')" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('pengukuran.store') }}">
            @csrf
            @include('pengukuran._form')
            <div class="mt-4 d-flex gap-2 flex-wrap">
                <x-button type="submit" variant="primary" icon="bi-check-lg" loadingText="Menyimpan...">Simpan &amp; Hitung Status Gizi</x-button>
                <a href="{{ route('pengukuran.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
