<?php

use App\Http\Controllers\MenuMpasiController;
use App\Http\Controllers\PengukuranController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::resource('menu-mpasi', MenuMpasiController::class);
});

Route::middleware('role:kader,admin')->group(function () {
    Route::resource('pengukuran', PengukuranController::class);
});
