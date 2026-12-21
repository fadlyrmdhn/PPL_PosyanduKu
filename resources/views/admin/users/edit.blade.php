@extends('layouts.app')
@section('title', 'Ubah Akun Pengguna')
@section('content')
<x-page-head title="Ubah Akun Pengguna" :subtitle="$user->nama.' ('.$user->email.')'">
    <x-back-button :href="route('admin.users.index')" />
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf @method('PUT')
            @include('admin.users._form', ['user' => $user])
            <div class="mt-4 d-flex gap-2">
                <x-button type="submit" variant="primary" icon="bi-check-lg" loadingText="Memperbarui...">Simpan Perubahan</x-button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
