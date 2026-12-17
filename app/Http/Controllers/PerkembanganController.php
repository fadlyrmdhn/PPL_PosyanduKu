<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerkembanganController extends Controller
{
    public function index(Request $request): View
    {
        $balitaId = $request->integer('balita_id') ?: $request->integer('balita');
        $balitaTerpilih = $balitaId ? Balita::with('unitPosyandu')->findOrFail($balitaId) : null;

        $daftarBalita = Balita::with('unitPosyandu')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%"));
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

    public function create(Request $request): View
    {
        $balitaList = Balita::orderBy('nama')->get();
        $balitaTerpilih = $this->ambilBalitaTerpilih($request);

        return view('perkembangan.create', compact('balitaList', 'balitaTerpilih'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $balita = Balita::findOrFail($data['id_balita']);

        $data = $this->siapkanDataPemantauan($data, $balita);
        $data['id_user'] = auth()->id();

        $perkembangan = PemantauanPerkembangan::create($data);

        return $this->redirectKeRiwayat(
            $perkembangan,
            'ditambahkan'
        );
    }

    public function edit(PemantauanPerkembangan $perkembangan): View
    {
        $perkembangan->load('balita');
        $balitaList = collect([$perkembangan->balita]);

        return view('perkembangan.edit', compact('perkembangan', 'balitaList'));
    }

    public function update(Request $request, PemantauanPerkembangan $perkembangan): RedirectResponse
    {
        $balita = $perkembangan->balita;
        $data = $this->validasi($request, $balita);

        $perkembangan->update($this->siapkanDataPemantauan($data, $balita));

        return $this->redirectKeRiwayat(
            $perkembangan,
            'diperbarui'
        );
    }

    public function destroy(PemantauanPerkembangan $perkembangan): RedirectResponse
    {
        $balitaId = $perkembangan->id_balita;
        $perkembangan->delete();

        return redirect()
            ->route('perkembangan.index', ['balita_id' => $balitaId])
            ->with('success', 'Data pemantauan perkembangan berhasil dihapus.');
    }

    private function ambilBalitaTerpilih(Request $request): ?Balita
    {
        $balitaId = $request->integer('balita_id') ?: $request->integer('balita');

        return $balitaId ? Balita::findOrFail($balitaId) : null;
    }

    private function siapkanDataPemantauan(array $data, Balita $balita): array
    {
        $data['usia_bulan'] = PemantauanPerkembangan::hitungUsiaBulan(
            $balita,
            $data['tanggal_kunjungan']
        );

        $data['interpretasi'] = PemantauanPerkembangan::tentukanInterpretasi(
            $data['motorik'],
            $data['bahasa'],
            $data['sosial']
        );

        return $data;
    }

    private function redirectKeRiwayat(
        PemantauanPerkembangan $perkembangan,
        string $aksi
    ): RedirectResponse {
        return redirect()
            ->route('perkembangan.index', ['balita_id' => $perkembangan->id_balita])
            ->with(
                'success',
                "Data pemantauan perkembangan berhasil {$aksi} ({$perkembangan->interpretasi})."
            );
    }

    private function validasi(Request $request, ?Balita $balitaTetap = null): array
    {
        $balita = $balitaTetap ?? (
            $request->filled('id_balita')
                ? Balita::find($request->input('id_balita'))
                : null
        );

        $rules = [
            'tanggal_kunjungan' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'motorik' => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'bahasa' => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'sosial' => ['required', Rule::in(PemantauanPerkembangan::STATUS_ASPEK)],
            'catatan' => ['nullable', 'string'],
        ];

        if ($balita) {
            $rules['tanggal_kunjungan'][] = 'after_or_equal:'.$balita->tanggal_lahir->toDateString();
        }

        if (! $balitaTetap) {
            $rules['id_balita'] = ['required', 'integer', 'exists:balita,id'];
        }

        return $request->validate($rules, [
            'id_balita.required' => 'Balita wajib dipilih.',
            'id_balita.exists' => 'Balita tidak ditemukan.',
            'tanggal_kunjungan.required' => 'Tanggal kunjungan wajib diisi.',
            'tanggal_kunjungan.date' => 'Format tanggal kunjungan tidak valid.',
            'tanggal_kunjungan.before_or_equal' => 'Tanggal kunjungan tidak boleh di masa depan.',
            'tanggal_kunjungan.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum tanggal lahir balita.',
            'motorik.required' => 'Penilaian aspek motorik wajib dipilih.',
            'motorik.in' => 'Pilihan aspek motorik tidak valid.',
            'bahasa.required' => 'Penilaian aspek bahasa wajib dipilih.',
            'bahasa.in' => 'Pilihan aspek bahasa tidak valid.',
            'sosial.required' => 'Penilaian aspek sosial wajib dipilih.',
            'sosial.in' => 'Pilihan aspek sosial tidak valid.',
        ]);
    }
}
