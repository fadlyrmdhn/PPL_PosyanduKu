@extends('layouts.app')

@section('title', 'Ubah Laporan Bulanan')

@section('content')

<x-page-head
    title="Ubah Laporan Bulanan"
    subtitle="Perbarui data laporan periode terpilih."
/>

<div class="card p-4">
    <form action="{{ route('laporan-bulanan.update', $laporanBulanan) }}"
          method="POST">
        @csrf
        @method('PUT')

        @include('laporan_bulanan._form')
    </form>
</div>

@endsection
