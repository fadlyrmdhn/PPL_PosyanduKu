<?php

use App\Http\Controllers\ArtikelEdukasiController;
use Illuminate\Support\Facades\Route;

// Baca artikel: semua peran. Orang Tua dan peran non-pengelola hanya melihat yang sudah dipublikasikan.
Route::middleware('role:admin,kader,orang_tua')->group(function () {
    Route::resource('artikel-edukasi', ArtikelEdukasiController::class)
        ->parameters(['artikel-edukasi' => 'artikel'])
        ->only(['index', 'show']);
});
