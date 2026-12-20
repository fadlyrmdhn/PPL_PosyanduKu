<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;

/**
 * Widget dashboard Orang Tua: pengumuman terbaru dan 3 artikel edukasi terbit terbaru.
 */
class OrtuInfo extends Component
{
    public function render(): View
    {
        return view('components.ortu-info', [
            'artikel' => $this->muatArtikelTerbaru(),
        ]);
    }

    private function muatArtikelTerbaru(): Collection
    {
        $kelasArtikel = 'App\\Models\\ArtikelEdukasi';

        if (! class_exists($kelasArtikel) || ! Schema::hasTable('artikel_edukasi')) {
            return collect();
        }

        try {
            return $kelasArtikel::query()
                ->where('status', 'dipublikasikan')
                ->orderByRaw('tanggal_publikasi IS NULL DESC')
                ->orderByDesc('tanggal_publikasi')
                ->orderByDesc('id')
                ->limit(3)
                ->get();
        } catch (QueryException) {
            return collect();
        }
    }
}
