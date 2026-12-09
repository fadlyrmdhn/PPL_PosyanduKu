@extends('layouts.app')
@section('title', 'Ubah Catatan KIPI')
@section('content')
<x-page-head title="Ubah Catatan KIPI">
    <a href="{{ route('kipi.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form action="{{ route('kipi.update', $kipi) }}" method="POST">
            @csrf @method('PUT')
            @include('kipi._form', [
                'kipi' => $kipi,
                'balitaTerpilih' => $kipi->balita,
                'imunisasi' => $imunisasi,
            ])
            <div class="mt-4">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Perbarui</button>
            </div>
        </form>
    </div>
</div>
@endsection
