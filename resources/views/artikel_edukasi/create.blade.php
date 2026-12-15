@extends('layouts.app')
@section('title', 'Tambah Artikel')
@section('content')
<x-page-head title="Tambah Artikel Edukasi" subtitle="Tulis artikel kesehatan untuk orang tua/wali." />
<div class="card"><div class="card-body p-4">
    <form action="{{ route('artikel-edukasi.store') }}" method="POST">
        @csrf
        @include('artikel_edukasi._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
            <a href="{{ route('artikel-edukasi.index') }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div></div>
@endsection
