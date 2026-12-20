<?php

use App\Http\Controllers\ArtikelEdukasiController;
use App\Models\ArtikelEdukasi;
use Illuminate\Support\Facades\Route;

// Kelola artikel edukasi (FR-08): Admin dan Kader (lihat ArtikelEdukasi::PENGELOLA).
// Didaftarkan lebih dulu agar /artikel-edukasi/create tidak tertangkap route show.
Route::middleware('role:'.implode(',', ArtikelEdukasi::PENGELOLA))->group(function () {
    Route::resource('artikel-edukasi', ArtikelEdukasiController::class)
        ->parameters(['artikel-edukasi' => 'artikel'])
        ->except(['index', 'show']);

    Route::post('artikel-edukasi/{artikel}/publikasikan', [ArtikelEdukasiController::class, 'publikasikan'])
        ->name('artikel-edukasi.publikasikan');
    Route::post('artikel-edukasi/{artikel}/jadikan-draft', [ArtikelEdukasiController::class, 'jadikanDraft'])
        ->name('artikel-edukasi.jadikan-draft');
});

// Baca artikel: semua peran. Orang Tua dan peran non-pengelola hanya melihat yang sudah dipublikasikan.
Route::middleware('role:admin,kader,orang_tua')->group(function () {
    Route::resource('artikel-edukasi', ArtikelEdukasiController::class)
        ->parameters(['artikel-edukasi' => 'artikel'])
        ->only(['index', 'show']);
});
