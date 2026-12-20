@extends('layouts.app')
@section('title', 'Tambah Akun Pengguna')
@section('content')
<x-page-head title="Tambah Akun Pengguna" subtitle="Buat akun baru untuk Admin, Kader, atau Orang Tua/Wali.">
    <x-back-button :href="route('admin.users.index')" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.users._form')
            <div class="mt-4 d-flex gap-2">
                <x-button type="submit" variant="primary" icon="bi-check-lg" loadingText="Menyimpan...">Simpan Akun</x-button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
