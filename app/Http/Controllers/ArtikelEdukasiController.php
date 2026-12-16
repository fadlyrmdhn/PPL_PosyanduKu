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
        $status = $pengelola && in_array($request->status, ArtikelEdukasi::STATUS, true) ? $request->status : null;
        $q = is_string($request->q) ? trim($request->q) : '';

        $artikel = ArtikelEdukasi::with('penulis')
            // Orang Tua hanya melihat yang sudah dipublikasikan.
            ->when(! $pengelola, fn ($query) => $query->dipublikasikan())
            ->when($kategori, fn ($query, $k) => $query->kategori($k))
            ->when($status, fn ($query, $s) => $query->where('status', $s))
            ->when($q !== '', fn ($query) => $query->cari($q))
            ->terbaru()
            ->paginate($pengelola ? 10 : 9)
            ->withQueryString();

        $ringkasan = $pengelola ? [
            'total' => ArtikelEdukasi::count(),
            'terbit' => ArtikelEdukasi::dipublikasikan()->count(),
            'draft' => ArtikelEdukasi::where('status', ArtikelEdukasi::STATUS_DRAFT)->count(),
        ] : null;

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

    public function store(Request $request)
    {
        $data = $this->siapkan($request->validate($this->rules(), $this->pesan()));
        $data['id_user'] = $request->user()->id;

        ArtikelEdukasi::create($data);

        return redirect()->route('artikel-edukasi.index')->with('success', 'Data artikel edukasi berhasil ditambahkan.');
    }

    public function edit(ArtikelEdukasi $artikel)
    {
        return view('artikel_edukasi.edit', compact('artikel'));
    }

    public function update(Request $request, ArtikelEdukasi $artikel)
    {
        $artikel->update($this->siapkan($request->validate($this->rules(), $this->pesan())));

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

    private function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:'.implode(',', array_keys(ArtikelEdukasi::KATEGORI))],
            'ringkasan' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string', 'min:20', 'max:20000'],
            'tanggal_publikasi' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', ArtikelEdukasi::STATUS)],
        ];
    }

    private function pesan(): array
    {
        return [
            'judul.required' => 'Judul artikel wajib diisi.',
            'judul.max' => 'Judul artikel maksimal 150 karakter.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori yang dipilih tidak valid.',
            'ringkasan.max' => 'Ringkasan maksimal 255 karakter.',
            'isi.required' => 'Isi artikel wajib diisi.',
            'isi.min' => 'Isi artikel minimal 20 karakter.',
            'isi.max' => 'Isi artikel maksimal 20.000 karakter.',
            'tanggal_publikasi.date' => 'Tanggal publikasi tidak valid.',
            'status.required' => 'Status artikel wajib dipilih.',
            'status.in' => 'Status artikel tidak valid.',
        ];
    }
}
