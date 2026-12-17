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

        $kipi = Kipi::with(['balita', 'imunisasi.vaksin', 'pencatat'])
            ->cariBalita($cari)
            ->keparahan($keparahan)
            ->vaksin($idVaksin)
            ->periode($dari, $sampai)
            ->terbaru()
            ->paginate(10)
            ->withQueryString();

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

        $daftarKipi = Kipi::with(['balita', 'imunisasi.vaksin', 'pencatat'])
            ->periode($dari, $sampai)
            ->terbaru()
            ->get();

        $rekapPerVaksin = $daftarKipi
            ->groupBy(fn (Kipi $item) => $item->imunisasi?->vaksin?->nama_vaksin ?? 'Tidak Diketahui')
            ->map(function ($grup, string $namaVaksin) {
                return [
                    'nama_vaksin' => $namaVaksin,
                    'ringan' => $grup->where('tingkat_keparahan', 'ringan')->count(),
                    'sedang' => $grup->where('tingkat_keparahan', 'sedang')->count(),
                    'berat' => $grup->where('tingkat_keparahan', 'berat')->count(),
                    'total' => $grup->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $kasusBerat = $daftarKipi->where('tingkat_keparahan', 'berat')->values();

        $ringkasan = [
            'total' => $daftarKipi->count(),
            'ringan' => $daftarKipi->where('tingkat_keparahan', 'ringan')->count(),
            'sedang' => $daftarKipi->where('tingkat_keparahan', 'sedang')->count(),
            'berat' => $kasusBerat->count(),
        ];

        return view('kipi.rekap', compact(
            'rekapPerVaksin',
            'kasusBerat',
            'ringkasan',
            'dari',
            'sampai'
        ));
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
