<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtikelEdukasiRequest;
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
        $kategori = $this->nilaiPilihan($request->kategori, array_keys(ArtikelEdukasi::KATEGORI));
        $status = $pengelola ? $this->nilaiPilihan($request->status, ArtikelEdukasi::STATUS) : null;
        $q = is_string($request->q) ? trim($request->q) : '';

        $artikel = ArtikelEdukasi::daftar($pengelola, $kategori, $status, $q)->withQueryString();
        $ringkasan = $pengelola ? ArtikelEdukasi::ringkasanStatus() : null;

        return view('artikel_edukasi.index', compact('artikel', 'pengelola', 'q', 'kategori', 'status', 'ringkasan'));
    }

    public function show(Request $request, ArtikelEdukasi $artikel)
    {
        $pengelola = ArtikelEdukasi::dapatDikelola($request->user());

        abort_unless($pengelola || $artikel->isDipublikasikan(), 403, 'Artikel ini belum dipublikasikan.');

        // Hitung pembaca sungguhan saja (bukan pratinjau pengelola). toBase() agar updated_at tidak berubah.
        if (! $pengelola) {
            ArtikelEdukasi::whereKey($artikel->getKey())->toBase()->increment('jumlah_dibaca');
        }

        $artikel->load('penulis');
        $terkait = $artikel->terkait();

        return view('artikel_edukasi.show', compact('artikel', 'pengelola', 'terkait'));
    }

    public function create()
    {
        return view('artikel_edukasi.create', [
            'artikel' => new ArtikelEdukasi(['status' => ArtikelEdukasi::STATUS_DRAFT]),
        ]);
    }

    public function store(ArtikelEdukasiRequest $request)
    {
        $data = $this->siapkan($request->validated());
        $data['id_user'] = $request->user()->id;

        ArtikelEdukasi::create($data);

        return redirect()->route('artikel-edukasi.index')->with('success', 'Data artikel edukasi berhasil ditambahkan.');
    }

    public function edit(ArtikelEdukasi $artikel)
    {
        return view('artikel_edukasi.edit', compact('artikel'));
    }

    public function update(ArtikelEdukasiRequest $request, ArtikelEdukasi $artikel)
    {
        $artikel->update($this->siapkan($request->validated()));

        return redirect()->route('artikel-edukasi.show', $artikel)->with('success', 'Data artikel edukasi berhasil diperbarui.');
    }

    /** Tombol cepat untuk menerbitkan draft. */
    public function publikasikan(ArtikelEdukasi $artikel)
    {
        if ($artikel->isDipublikasikan()) {
            return back()->with('success', 'Artikel sudah dipublikasikan.');
        }

        $artikel->publikasikan();

        return back()->with('success', 'Data artikel edukasi berhasil dipublikasikan.');
    }

    /** Menarik artikel kembali menjadi draft agar tidak terlihat oleh Orang Tua. */
    public function jadikanDraft(ArtikelEdukasi $artikel)
    {
        if (! $artikel->isDipublikasikan()) {
            return back()->with('success', 'Artikel sudah berstatus draft.');
        }

        $artikel->jadikanDraft();

        return back()->with('success', 'Artikel berhasil ditarik menjadi draft.');
    }

    public function destroy(ArtikelEdukasi $artikel)
    {
        $artikel->delete();

        return redirect()->route('artikel-edukasi.index')->with('success', 'Data artikel edukasi berhasil dihapus.');
    }

    /** Dipublikasikan tanpa tanggal: isi otomatis dengan waktu sekarang (WIB). Ringkasan kosong disimpan null. */
    private function siapkan(array $data): array
    {
        if ($data['status'] === ArtikelEdukasi::STATUS_DIPUBLIKASIKAN && empty($data['tanggal_publikasi'])) {
            $data['tanggal_publikasi'] = ArtikelEdukasi::sekarang();
        }

        $data['ringkasan'] = filled($data['ringkasan'] ?? null) ? trim($data['ringkasan']) : null;

        return $data;
    }

    /** Nilai string yang termasuk daftar pilihan, atau null bila tidak dikenal. */
    private function nilaiPilihan(mixed $nilai, array $pilihan): ?string
    {
        return is_string($nilai) && in_array($nilai, $pilihan, true) ? $nilai : null;
    }
}
