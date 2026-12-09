<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Kipi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KipiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q', ''));

        $kipi = Kipi::with(['balita', 'imunisasi.vaksin', 'pencatat'])
            ->when($cari !== '', function ($query) use ($cari) {
                $query->whereHas('balita', fn ($q) => $q->where('nama', 'like', "%{$cari}%"));
            })
            ->orderByDesc('tanggal_kejadian')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('kipi.index', compact('kipi', 'cari'));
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

    public function store(Request $request)
    {
        $data = $this->validasiData($request);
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

    public function update(Request $request, Kipi $kipi)
    {
        $data = $this->validasiData($request, $kipi);

        $kipi->update($data);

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

    /**
     * Validasi input form KIPI untuk store dan update.
     */
    private function validasiData(Request $request, ?Kipi $kipi = null): array
    {
        $idBalita = $request->input('id_balita', $kipi?->id_balita);
        $idImunisasi = $request->input('id_imunisasi');
        $imunisasi = is_scalar($idImunisasi) && $idImunisasi !== '' ? Imunisasi::find($idImunisasi) : null;

        $tanggalRules = ['required', 'date', 'before_or_equal:today'];
        if ($imunisasi) {
            $tanggalRules[] = 'after_or_equal:' . $imunisasi->tanggal_pemberian->toDateString();
        }

        $rules = [
            'id_balita' => $kipi ? ['sometimes', 'required', 'exists:balita,id'] : ['required', 'exists:balita,id'],
            'id_imunisasi' => ['required', 'exists:imunisasi,id'],
            'jenis_reaksi' => ['required', 'string', 'max:150'],
            'tingkat_keparahan' => ['required', Rule::in(Kipi::TINGKAT_KEPARAHAN)],
            'tanggal_kejadian' => $tanggalRules,
            'tindak_lanjut' => ['required', 'string'],
        ];

        $messages = [
            'id_balita.required' => 'Balita wajib dipilih.',
            'id_balita.exists' => 'Balita tidak ditemukan.',
            'id_imunisasi.required' => 'Imunisasi wajib dipilih.',
            'id_imunisasi.exists' => 'Data imunisasi tidak ditemukan.',
            'jenis_reaksi.required' => 'Jenis reaksi wajib diisi.',
            'jenis_reaksi.max' => 'Jenis reaksi maksimal 150 karakter.',
            'tingkat_keparahan.required' => 'Tingkat keparahan wajib dipilih.',
            'tingkat_keparahan.in' => 'Tingkat keparahan harus ringan, sedang, atau berat.',
            'tanggal_kejadian.required' => 'Tanggal kejadian wajib diisi.',
            'tanggal_kejadian.date' => 'Tanggal kejadian tidak valid.',
            'tanggal_kejadian.before_or_equal' => 'Tanggal kejadian tidak boleh di masa depan.',
            'tanggal_kejadian.after_or_equal' => 'Tanggal kejadian tidak boleh sebelum tanggal pemberian imunisasi.',
            'tindak_lanjut.required' => 'Tindak lanjut wajib diisi.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($imunisasi, $idBalita) {
            if ($imunisasi && $idBalita && (int) $imunisasi->id_balita !== (int) $idBalita) {
                $validator->errors()->add('id_imunisasi', 'Imunisasi yang dipilih bukan milik balita tersebut.');
            }
        });

        $validated = $validator->validate();
        $validated['id_balita'] = (int) $idBalita;

        return $validated;
    }
}
