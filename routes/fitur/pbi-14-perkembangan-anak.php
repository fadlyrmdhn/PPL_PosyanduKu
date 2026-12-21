<?php

use App\Http\Controllers\PerkembanganController;
use Illuminate\Support\Facades\Route;

// ── PBI-14: Pemantauan Perkembangan Anak (Kader saja, FR-16) ─────────────────
Route::middleware('role:kader')->group(function () {
    Route::resource('perkembangan', PerkembanganController::class)
        ->parameters(['perkembangan' => 'perkembangan'])
        ->except(['show']);
});

