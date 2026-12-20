
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LaporanBulananController;

Route::middleware(['auth', 'role:kader'])->group(function () {
Route::resource('laporan-bulanan', LaporanBulananController::class)->parameters(['laporan-bulanan' => 'laporanBulanan'])->names('laporan-bulanan');
});
