@extends('layouts.app')
@section('title', $judul)
@section('content')
@php
    $role = auth()->user()->role;
    $data = $data ?? [];
@endphp

@if ($role === 'admin')
    @include('dashboard._admin', ['data' => $data, 'judul' => $judul])
@elseif ($role === 'kader')
    @include('dashboard._kader', ['data' => $data, 'judul' => $judul])
@else
    @include('dashboard._orang_tua', ['data' => $data, 'judul' => $judul])
@endif
@endsection
