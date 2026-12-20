@extends('layouts.app')

@section('title', 'Tambah Laporan Bulanan')

@section('content')

<x-page-head
    title="Tambah Laporan Bulanan"
    subtitle="Catat rekap kehadiran dan penimbangan balita per bulan."
/>

<div class="card p-4">
    <form action="{{ route('laporan-bulanan.store') }}" method="POST">
        @csrf

        @include('laporan_bulanan._form')
    </form>
</div>

@endsection
