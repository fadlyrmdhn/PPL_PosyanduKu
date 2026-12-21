@extends('layouts.app')
@section('title', 'Tambah Pemeriksaan Kehamilan')
@section('content')
<x-page-head title="Tambah Pemeriksaan Kehamilan" :subtitle="'Ibu Hamil: '.$ibuHamil->nama">
    <x-back-button :href="route('ibu-hamil.show', $ibuHamil)" />
</x-page-head>
<div class="card"><div class="card-body p-4">
    <form action="{{ route('ibu-hamil.pemeriksaan.store', $ibuHamil) }}" method="POST">
        @csrf
        @include('pemeriksaan_kehamilan._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
            <a href="{{ route('ibu-hamil.show', $ibuHamil) }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div></div>
@endsection
