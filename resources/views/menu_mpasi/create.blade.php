@extends('layouts.app')
@section('title', 'Tambah Menu MPASI')
@section('content')
<x-page-head title="Tambah Menu MPASI" subtitle="Lengkapi resep, rentang usia, dan informasi kandungan gizi.">
    <x-back-button :href="route('menu-mpasi.index')" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('menu-mpasi.store') }}" enctype="multipart/form-data">
            @csrf
            @include('menu_mpasi._form')
            <div class="mt-4 d-flex gap-2">
                <x-button type="submit" variant="primary" icon="bi-check-lg">Simpan</x-button>
                <a href="{{ route('menu-mpasi.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
