@extends('layouts.app')
@section('title', 'Tambah Ibu Hamil')
@section('content')
<x-page-head title="Tambah Ibu Hamil" subtitle="Lengkapi identitas ibu hamil dan unit posyandu.">
    <x-back-button :href="route('ibu-hamil.index')" />
</x-page-head>
<div class="card"><div class="card-body p-4">
    <form action="{{ route('ibu-hamil.store') }}" method="POST">
        @csrf
        @include('ibu_hamil._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
            <a href="{{ route('ibu-hamil.index') }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div></div>
@endsection
