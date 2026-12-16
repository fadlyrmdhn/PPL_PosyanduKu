@extends('layouts.app')
@section('title', 'Catat Pemantauan Perkembangan')
@section('content')
<x-page-head title="Catat Pemantauan Perkembangan" subtitle="Isi hasil pemeriksaan aspek motorik, bahasa, dan sosial balita.">
    <a href="{{ route('perkembangan.index', $balitaTerpilih ? ['balita_id' => $balitaTerpilih->id] : []) }}" class="btn btn-light border">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</x-page-head>

<div class="card">
    <div class="card-body p-4">
        <form action="{{ route('perkembangan.store') }}" method="POST">
            @csrf
            @include('perkembangan._form', ['balitaList' => $balitaList, 'balitaTerpilih' => $balitaTerpilih])
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
                <a href="{{ route('perkembangan.index', $balitaTerpilih ? ['balita_id' => $balitaTerpilih->id] : []) }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

