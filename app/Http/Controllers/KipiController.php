<?php

namespace App\Http\Controllers;

use App\Http\Requests\KipiRequest;
use App\Models\Balita;
use App\Models\Kipi;
use App\Models\Vaksin;
use Illuminate\Http\Request;

class KipiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q', ''));
        $keparahan = $request->query('keparahan');
        $idVaksin = $request->filled('vaksin') ? (int) $request->query('vaksin') : null;
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $kipi = Kipi::filterDaftar([
            'q' => $cari,
            'keparahan' => $keparahan,
            'vaksin' => $idVaksin,
            'dari' => $dari,
            'sampai' => $sampai,
        ])->paginate(10)->withQueryString();

        $ringkasan = Kipi::ringkasan();
        $vaksinList = Vaksin::orderBy('nama_vaksin')->get();

        return view('kipi.index', compact(
            'kipi',
            'cari',
            'keparahan',
            'idVaksin',
            'dari',
            'sampai',
            'ringkasan',
            'vaksinList'
        ));
    }

    public function rekap(Request $request)
    {
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $hasilRekap = Kipi::susunRekap($dari, $sampai);

        return view('kipi.rekap', [
            'rekapPerVaksin' => $hasilRekap['rekapPerVaksin'],
            'kasusBerat' => $hasilRekap['kasusBerat'],
            'ringkasan' => $hasilRekap['ringkasan'],
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    public function create(Request $request)
    {
        $balita = Balita::orderBy('nama')->get();
        $balitaTerpilih = null;

        if ($request->filled('balita')) {
            $balitaTerpilih = Balita::findOrFail($request->query('balita'));
        } elseif (old('id_balita')) {
            $balitaTerpilih = Balita::find(old('id_balita'));
        }

        $imunisasi = $balitaTerpilih
            ? $balitaTerpilih->imunisasi()->with('vaksin')->orderByDesc('tanggal_pemberian')->get()
            : collect();

        return view('kipi.create', compact('balita', 'balitaTerpilih', 'imunisasi'));
    }

    public function store(KipiRequest $request)
    {
        $data = $request->validatedData();
        $data['id_user'] = auth()->id();

        Kipi::create($data);

        return redirect()
            ->route('kipi.index')
            ->with('success', 'Catatan KIPI berhasil disimpan.');
    }

    public function show(Kipi $kipi)
    {
        $kipi->load(['balita.unitPosyandu', 'imunisasi.vaksin', 'imunisasi.pencatat', 'pencatat']);

        return view('kipi.show', compact('kipi'));
    }

    public function edit(Kipi $kipi)
    {
        $kipi->load(['balita', 'imunisasi.vaksin']);
        $imunisasi = $kipi->balita->imunisasi()->with('vaksin')->orderByDesc('tanggal_pemberian')->get();

        return view('kipi.edit', compact('kipi', 'imunisasi'));
    }

    public function update(KipiRequest $request, Kipi $kipi)
    {
        $kipi->update($request->validatedData());

        return redirect()
            ->route('kipi.index')
            ->with('success', 'Catatan KIPI berhasil diperbarui.');
    }

    public function destroy(Kipi $kipi)
    {
        $kipi->delete();

        return redirect()
            ->route('kipi.index')
            ->with('success', 'Catatan KIPI berhasil dihapus.');
    }
}
