@extends('layouts.app')
@section('title', 'Ubah Artikel')
@section('content')
<x-page-head title="Ubah Artikel Edukasi" :subtitle="$artikel->judul" />
<div class="card"><div class="card-body p-4">
    <form action="{{ route('artikel-edukasi.update', $artikel) }}" method="POST">
        @csrf @method('PUT')
        @include('artikel_edukasi._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-success"><i class="bi bi-check-lg"></i> Perbarui</button>
            <a href="{{ route('artikel-edukasi.show', $artikel) }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div></div>
@endsection
