<?php

use App\Http\Controllers\IbuHamilController;
use App\Http\Controllers\PemeriksaanKehamilanController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:kader')->group(function () {
    Route::resource('ibu-hamil', IbuHamilController::class)
        ->parameters(['ibu-hamil' => 'ibuHamil']);
    Route::resource('ibu-hamil.pemeriksaan', PemeriksaanKehamilanController::class)
        ->parameters(['ibu-hamil' => 'ibuHamil', 'pemeriksaan' => 'pemeriksaan'])
        ->except(['index', 'show']);
});
