<?php

namespace App\View\Components;

use App\Models\ArtikelEdukasi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;

/** Widget "Artikel Edukasi" untuk dashboard semua peran (hanya yang dipublikasikan). */
class ArtikelTerbaru extends Component
{
    public function render(): View
    {
        return view('components.artikel-terbaru', [
            'daftar' => $this->muatDaftar(),
        ]);
    }

    private function muatDaftar(): Collection
    {
        if (! class_exists(ArtikelEdukasi::class) || ! Schema::hasTable('artikel_edukasi')) {
            return collect();
        }

        try {
            return ArtikelEdukasi::dipublikasikan()->terbaru()->limit(3)->get();
        } catch (QueryException) {
            return collect();
        }
    }
}
