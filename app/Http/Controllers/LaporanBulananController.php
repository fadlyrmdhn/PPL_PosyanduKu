<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\UnitPosyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LaporanBulananController extends Controller
{
    // Daftar laporan
    public function index(Request $request)
    {
        $laporan = LaporanBulanan::with([
            'unitPosyandu',
            'user'
        ])
        ->when($request->bulan, fn ($query, $value) =>
            $query->where('bulan', $value)
        )
        ->when($request->tahun, fn ($query, $value) =>
            $query->where('tahun', $value)
        )
        ->when($request->id_unit, fn ($query, $value) =>
            $query->where('id_unit', $value)
        )
        ->orderByDesc('tahun')
        ->orderByDesc('bulan')
        ->paginate(10)
        ->withQueryString();

        $units = UnitPosyandu::orderBy('nama_pos')->get();
        return view('laporan_bulanan.index', compact('laporan', 'units'));
    }

    // Form tambah
    public function create()
    {
        $units = UnitPosyandu::all();

        return view('laporan_bulanan.create', compact('units'));
    }

    // Simpan laporan
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required','exists:unit_posyandu,id_unit'],

            'bulan' => ['required','integer','between:1,12'],

            'tahun' => ['required','integer'],

            'jumlah_balita_hadir' => ['required','integer','min:0'],

            'jumlah_balita_ditimbang' => ['required','integer','min:0','lte:jumlah_balita_hadir'],

            'catatan' => ['nullable','string'],
        ],
        [
            'jumlah_balita_ditimbang.lte' =>'Jumlah balita ditimbang tidak boleh lebih besar dari jumlah hadir.',
        ]);

        // Periode tidak boleh di masa depan
        if (
            $validated['tahun'] > now()->year ||
            (
                $validated['tahun'] == now()->year &&
                $validated['bulan'] > now()->month
            )
        ) {
            return back()
                ->withErrors([
                    'bulan' => 'Periode laporan tidak boleh di masa depan.'
                ])
                ->withInput();
        }

        // Cek laporan periode yang sama
        $exists = LaporanBulanan::where('id_unit', $validated['id_unit'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors([
                    'bulan' => 'Laporan periode ini sudah ada'
                ])
                ->withInput();
        }

        $validated['id_user'] = Auth::id();

        LaporanBulanan::create($validated);

        return redirect()
            ->route('laporan-bulanan.index')
            ->with('success', 'Laporan berhasil ditambahkan.');
    }

    // Detail laporan
    public function show(LaporanBulanan $laporanBulanan)
    {
        $laporanBulanan->load(['unitPosyandu', 'user']);

        return view(
            'laporan_bulanan.show',
            compact('laporanBulanan')
        );
    }

    // Form edit
    public function edit(LaporanBulanan $laporanBulanan)
    {
        $units = UnitPosyandu::all();

        return view(
            'laporan_bulanan.edit',
            compact('laporanBulanan', 'units')
        );
    }

    // Update laporan
    public function update(
        Request $request,
        LaporanBulanan $laporanBulanan
    ) {
        $validated = $request->validate([
            'id_unit' => [
                'required',
                'exists:unit_posyandu,id_unit'
            ],
            'bulan' => [
                'required',
                'integer',
                'between:1,12'
            ],
            'tahun' => [
                'required',
                'integer'
            ],
            'jumlah_balita_hadir' => [
                'required',
                'integer',
                'min:0'
            ],
            'jumlah_balita_ditimbang' => [
                'required',
                'integer',
                'min:0',
                'lte:jumlah_balita_hadir'
            ],
            'catatan' => [
                'nullable',
                'string'
            ],
        ], [
            'jumlah_balita_ditimbang.lte' =>
                'Jumlah balita ditimbang tidak boleh lebih besar dari jumlah hadir.',
        ]);

        if (
            $validated['tahun'] > now()->year ||
            (
                $validated['tahun'] == now()->year &&
                $validated['bulan'] > now()->month
            )
        ) {
            return back()
                ->withErrors([
                    'bulan' => 'Periode laporan tidak boleh di masa depan.'
                ])
                ->withInput();
        }

        $exists = LaporanBulanan::where('id_unit', $validated['id_unit'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->where('id', '!=', $laporanBulanan->id)
            ->exists();

        if ($exists) {
            return back()
                ->withErrors([
                    'bulan' => 'Laporan periode ini sudah ada'
                ])
                ->withInput();
        }

        $laporanBulanan->update($validated);

        return redirect()
            ->route('laporan-bulanan.index')
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    // Hapus laporan
    public function destroy(LaporanBulanan $laporanBulanan)
    {
        $laporanBulanan->delete();

        return redirect()
            ->route('laporan-bulanan.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }
}
