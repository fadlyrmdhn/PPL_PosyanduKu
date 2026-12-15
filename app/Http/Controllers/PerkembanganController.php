<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller untuk Pemantauan Perkembangan Anak (PBI-14 / FR-16).
 * Akses: Kader saja (role:kader).
 */
class PerkembanganController extends Controller
{
    /**
     * Halaman pilih/cari balita dan riwayat perkembangan per balita.
     */
    public function index(Request $request): View
    {
        $balitaId = $request->integer('balita_id') ?: $request->integer('balita');
        $balitaTerpilih = $balitaId ? Balita::with('unitPosyandu')->findOrFail($balitaId) : null;

        $daftarBalita = Balita::with('unitPosyandu')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%"));
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $riwayat = $balitaTerpilih
            ? $balitaTerpilih->pemantauanPerkembangan()
                ->with('pencatat')
                ->orderByDesc('tanggal_kunjungan')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('perkembangan.index', compact('daftarBalita', 'balitaTerpilih', 'riwayat'));
    }

    /**
     * Form tambah pemantauan perkembangan.
     */
    public function create(Request $request): View
    {
        $balitaList = Balita::orderBy('nama')->get();
        $balitaId = $request->integer('balita_id') ?: $request->integer('balita');
        $balitaTerpilih = $balitaId ? Balita::findOrFail($balitaId) : null;

        return view('perkembangan.create', compact('balitaList', 'balitaTerpilih'));
    }

    /**
     * Simpan pemantauan perkembangan baru (usia_bulan dan interpretasi otomatis).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $balita = Balita::findOrFail($data['id_balita']);

        $data['usia_bulan'] = PemantauanPerkembangan::hitungUsiaBulan($balita, $data['tanggal_kunjungan']);
        $data['interpretasi'] = PemantauanPerkembangan::tentukanInterpretasi(
            $data['motorik'],
            $data['bahasa'],
            $data['sosial'],
        );
        $data['id_user'] = auth()->id();

        $perkembangan = PemantauanPerkembangan::create($data);

        return redirect()
            ->route('perkembangan.index', ['balita_id' => $perkembangan->id_balita])
            ->with('success', "Data pemantauan perkembangan berhasil ditambahkan ({$perkembangan->interpretasi}).");
    }

    /**
     * Form ubah pemantauan perkembangan.
     */
    public function edit(PemantauanPerkembangan $perkembangan): View
    {
        $perkembangan->load('balita');
        $balitaList = collect([$perkembangan->balita]);

        return view('perkembangan.edit', compact('perkembangan', 'balitaList'));
    }

    /**
     * Simpan perubahan pemantauan perkembangan (hitung ulang usia_bulan dan interpretasi).
     */
    public function update(Request $request, PemantauanPerkembangan $perkembangan): RedirectResponse
    {
        $balita = $perkembangan->balita;
        $data = $this->validasi($request, $balita);

        $data['usia_bulan'] = PemantauanPerkembangan::hitungUsiaBulan($balita, $data['tanggal_kunjungan']);
        $data['interpretasi'] = PemantauanPerkembangan::tentukanInterpretasi(
            $data['motorik'],
            $data['bahasa'],
            $data['sosial'],
        );

        $perkembangan->update($data);

        return redirect()
            ->route('perkembangan.index', ['balita_id' => $perkembangan->id_balita])
            ->with('success', "Data pemantauan perkembangan berhasil diperbarui ({$perkembangan->interpretasi}).");
    }

    /**
     * Hapus data pemantauan perkembangan.
     */
    public function destroy(PemantauanPerkembangan $perkembangan): RedirectResponse
    {
        $balitaId = $perkembangan->id_balita;
        $perkembangan->delete();

        return redirect()
            ->route('perkembangan.index', ['balita_id' => $balitaId])
            ->with('success', 'Data pemantauan perkembangan berhasil dihapus.');
    }

    private function validasi(Request $request, ?Balita $balitaTetap = null): array
    {
        $balita = $balitaTetap ?? ($request->filled('id_balita') ? Balita::find($request->input('id_balita')) : null);

        $rules = [
            'tanggal_kunjungan' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'motorik' => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'bahasa'  => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'sosial'  => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'catatan' => ['nullable', 'string'],
        ];

        if ($balita) {
            $rules['tanggal_kunjungan'][] = 'after_or_equal:'.$balita->tanggal_lahir->toDateString();
        }

        if (! $balitaTetap) {
            $rules['id_balita'] = ['required', 'integer', 'exists:balita,id'];
        }

        return $request->validate($rules, [
            'id_balita.required'                => 'Balita wajib dipilih.',
            'id_balita.exists'                  => 'Balita tidak ditemukan.',
            'tanggal_kunjungan.required'        => 'Tanggal kunjungan wajib diisi.',
            'tanggal_kunjungan.date'            => 'Format tanggal kunjungan tidak valid.',
            'tanggal_kunjungan.before_or_equal' => 'Tanggal kunjungan tidak boleh di masa depan.',
            'tanggal_kunjungan.after_or_equal'  => 'Tanggal kunjungan tidak boleh sebelum tanggal lahir balita.',
            'motorik.required'                  => 'Penilaian aspek motorik wajib dipilih.',
            'motorik.in'                        => 'Pilihan aspek motorik tidak valid.',
            'bahasa.required'                   => 'Penilaian aspek bahasa wajib dipilih.',
            'bahasa.in'                         => 'Pilihan aspek bahasa tidak valid.',
            'sosial.required'                   => 'Penilaian aspek sosial wajib dipilih.',
            'sosial.in'                         => 'Pilihan aspek sosial tidak valid.',
        ]);
    }
}

