@extends('layouts.app')
@section('title', 'Ubah Menu MPASI')
@section('content')
<x-page-head title="Ubah Menu MPASI" :subtitle="$menuMpasi->nama_menu">
    <x-back-button :href="route('menu-mpasi.show', $menuMpasi)" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('menu-mpasi.update', $menuMpasi) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            @include('menu_mpasi._form', ['menu' => $menuMpasi])
            <div class="mt-4 d-flex gap-2">
                <x-button type="submit" variant="primary" icon="bi-check-lg" loadingText="Memperbarui...">Simpan Perubahan</x-button>
                <a href="{{ route('menu-mpasi.show', $menuMpasi) }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
