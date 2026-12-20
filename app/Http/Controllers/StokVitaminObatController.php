<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenyesuaianStokRequest;
use App\Http\Requests\StokVitaminObatRequest;
use App\Models\StokVitaminObat;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StokVitaminObatController extends Controller
{
    public function index(Request $request)
    {
        $peringatan = StokVitaminObat::kunciPeringatan($request->peringatan);

        $daftarStok = StokVitaminObat::daftar($request->q, $request->jenis, $peringatan)->withQueryString();
        $ringkasan = StokVitaminObat::ringkasanPeringatan();

        return view('stok_vitamin_obat.index', compact('daftarStok', 'ringkasan', 'peringatan'));
    }

    public function create()
    {
        return view('stok_vitamin_obat.create', ['stok' => new StokVitaminObat(['jumlah' => 0, 'stok_minimum' => 10])]);
    }

    public function store(StokVitaminObatRequest $request)
    {
        StokVitaminObat::create($request->validated());

        return redirect()->route('stok-vitamin-obat.index')->with('success', 'Data stok berhasil ditambahkan.');
    }

    public function edit(StokVitaminObat $stok)
    {
        return view('stok_vitamin_obat.edit', compact('stok'));
    }

    public function update(StokVitaminObatRequest $request, StokVitaminObat $stok)
    {
        $stok->update($request->validated());

        return redirect()->route('stok-vitamin-obat.index')->with('success', 'Data stok berhasil diperbarui.');
    }

    public function destroy(StokVitaminObat $stok)
    {
        $stok->delete();

        return redirect()->route('stok-vitamin-obat.index')->with('success', 'Data stok berhasil dihapus.');
    }

    /** Penambahan / pengurangan stok (FR-07); logika atomiknya ada di StokVitaminObat::sesuaikan(). */
    public function penyesuaian(PenyesuaianStokRequest $request, StokVitaminObat $stok)
    {
        $tipe = $request->validated('tipe');
        $jumlah = (int) $request->validated('jumlah');

        if (! $stok->sesuaikan($tipe, $jumlah)) {
            throw ValidationException::withMessages(['jumlah' => $stok->pesanStokTidakCukup()]);
        }

        return redirect()
            ->route('stok-vitamin-obat.index', $request->only(['q', 'jenis', 'peringatan', 'page']))
            ->with('success', $stok->pesanPenyesuaian($tipe, $jumlah));
    }
}
