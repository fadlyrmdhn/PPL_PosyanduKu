<?php

use App\Http\Controllers\UnitPosyanduController;
use Illuminate\Support\Facades\Route;

Route::resource('unit-posyandu', UnitPosyanduController::class)
    ->parameters(['unit-posyandu' => 'unitPosyandu'])
    ->middleware('role:admin,kader');
