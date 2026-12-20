<?php

namespace App\View\Components;

use App\Models\ArtikelEdukasi;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** Widget "Artikel Edukasi" untuk dashboard semua peran (hanya yang dipublikasikan). */
class ArtikelTerbaru extends Component
{
    public function render(): View
    {
        return view('components.artikel-terbaru', [
            'daftar' => ArtikelEdukasi::dipublikasikan()->terbaru()->limit(3)->get(),
        ]);
    }
}
