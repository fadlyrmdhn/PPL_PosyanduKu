<?php

namespace App\View\Components;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;

/** Widget "Pengumuman Terbaru" untuk dashboard semua peran (hanya yang dipublikasikan). */
class PengumumanTerbaru extends Component
{
    public function render(): View
    {
        return view('components.pengumuman-terbaru', [
            'daftar' => $this->muatDaftar(),
        ]);
    }

    private function muatDaftar(): Collection
    {
        if (! class_exists(Pengumuman::class) || ! Schema::hasTable('pengumuman')) {
            return collect();
        }

        try {
            return Pengumuman::dipublikasikan()->terbaru()->limit(3)->get();
        } catch (QueryException) {
            return collect();
        }
    }
}
