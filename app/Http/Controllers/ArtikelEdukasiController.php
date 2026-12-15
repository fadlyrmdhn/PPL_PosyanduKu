<?php

namespace App\Http\Controllers;

use App\Models\ArtikelEdukasi;
use Illuminate\Http\Request;

/**
 * PBI-06 Artikel Edukasi (FR-08).
 * Admin dan Kader mengelola artikel; Orang Tua hanya membaca artikel yang sudah dipublikasikan.
 */
class ArtikelEdukasiController extends Controller
{
    public function index(Request $request)
    {
        $pengelola = ArtikelEdukasi::dapatDikelola($request->user());
        // Nilai filter yang tidak dikenal (termasuk berbentuk array) diabaikan.
        $kategori = is_string($request->kategori) && array_key_exists($request->kategori, ArtikelEdukasi::KATEGORI) ? $request->kategori : null;
        $q = is_string($request->q) ? trim($request->q) : '';

        $artikel = ArtikelEdukasi::with('penulis')
            // Orang Tua hanya melihat yang sudah dipublikasikan.
            ->when(! $pengelola, fn ($query) => $query->dipublikasikan())
            ->when($kategori, fn ($query, $k) => $query->kategori($k))
            ->when($q !== '', fn ($query) => $query->cari($q))
            ->terbaru()
            ->paginate(9)
            ->withQueryString();

        return view('artikel_edukasi.index', compact('artikel', 'q', 'kategori'));
    }

    public function show(Request $request, ArtikelEdukasi $artikel)
    {
        $pengelola = ArtikelEdukasi::dapatDikelola($request->user());

        abort_unless($pengelola || $artikel->isDipublikasikan(), 403, 'Artikel ini belum dipublikasikan.');

        $artikel->load('penulis');

        return view('artikel_edukasi.show', compact('artikel', 'pengelola'));
    }
}
