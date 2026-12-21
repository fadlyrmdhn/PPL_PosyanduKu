@extends('layouts.app')
@section('title', 'Ubah Pemantauan Perkembangan')
@section('content')
<x-page-head title="Ubah Pemantauan Perkembangan" subtitle="Perbarui catatan kunjungan perkembangan anak.">
    <a href="{{ route('perkembangan.index', ['balita_id' => $perkembangan->id_balita]) }}" class="btn btn-light border">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form action="{{ route('perkembangan.update', $perkembangan) }}" method="POST">
            @csrf @method('PUT')
            @include('perkembangan._form', [
                'perkembangan' => $perkembangan,
                'balitaList'   => $balitaList,
            ])
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Perbarui</button>
                <a href="{{ route('perkembangan.index', ['balita_id' => $perkembangan->id_balita]) }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

