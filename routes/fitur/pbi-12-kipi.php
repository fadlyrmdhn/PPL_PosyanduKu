<?php

use App\Http\Controllers\KipiController;
use Illuminate\Support\Facades\Route;

// ── PBI-12: Data KIPI (Kader saja) ───────────────────────────────────────────
Route::middleware('role:kader')->group(function () {
    Route::resource('kipi', KipiController::class);
});
