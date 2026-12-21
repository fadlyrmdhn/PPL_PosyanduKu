@extends('layouts.app')
@section('title', 'Ubah Data Ibu Hamil')
@section('content')
<x-page-head title="Ubah Data Ibu Hamil" :subtitle="$ibuHamil->nama">
    <x-back-button :href="route('ibu-hamil.show', $ibuHamil)" />
</x-page-head>
<div class="card"><div class="card-body p-4">
    <form action="{{ route('ibu-hamil.update', $ibuHamil) }}" method="POST">
        @csrf @method('PUT')
        @include('ibu_hamil._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-success"><i class="bi bi-check-lg"></i> Perbarui</button>
            <a href="{{ route('ibu-hamil.show', $ibuHamil) }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div></div>
@endsection
