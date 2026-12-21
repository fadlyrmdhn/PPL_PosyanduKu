<?php

namespace App\Http\Controllers;

use App\Services\DashboardDataService;

/** Halaman awal per peran dengan agregasi dinamis aman lintas-PBI. */
class DashboardController extends Controller
{
    public function __construct(private DashboardDataService $dashboardData) {}

    public function admin()
    {
        return view('dashboard.index', [
            'judul' => 'Beranda Admin',
            'data' => $this->dashboardData->forAdmin(),
        ]);
    }

    public function kader()
    {
        return view('dashboard.index', [
            'judul' => 'Beranda Kader',
            'data' => $this->dashboardData->forKader(),
        ]);
    }

    public function orangTua()
    {
        return view('dashboard.index', [
            'judul' => 'Beranda Orang Tua',
            'data' => $this->dashboardData->forOrangTua(auth()->id()),
        ]);
    }
}
