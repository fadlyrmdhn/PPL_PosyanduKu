<?php

namespace App\Http\Controllers;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use Illuminate\Http\Request;

class PemeriksaanKehamilanController extends Controller
{
    public function create(IbuHamil $ibuHamil)
    {
        return view('pemeriksaan_kehamilan.create', compact('ibuHamil'));
    }

    public function store(Request $request, IbuHamil $ibuHamil)
    {
        $data = $this->validasi($request);
        $data['id_user'] = auth()->id();

        $ibuHamil->pemeriksaan()->create($data);

        return redirect()->route('ibu-hamil.show', $ibuHamil)->with('success', 'Data pemeriksaan kehamilan berhasil ditambahkan.');
    }

    public function edit(IbuHamil $ibuHamil, PemeriksaanKehamilan $pemeriksaan)
    {
        abort_if($pemeriksaan->id_ibu_hamil !== $ibuHamil->id, 404);

        return view('pemeriksaan_kehamilan.edit', compact('ibuHamil', 'pemeriksaan'));
    }

    public function update(Request $request, IbuHamil $ibuHamil, PemeriksaanKehamilan $pemeriksaan)
    {
        abort_if($pemeriksaan->id_ibu_hamil !== $ibuHamil->id, 404);

        $data = $this->validasi($request);
        $pemeriksaan->update($data);

        return redirect()->route('ibu-hamil.show', $ibuHamil)->with('success', 'Data pemeriksaan kehamilan berhasil diperbarui.');
    }

    public function destroy(IbuHamil $ibuHamil, PemeriksaanKehamilan $pemeriksaan)
    {
        abort_if($pemeriksaan->id_ibu_hamil !== $ibuHamil->id, 404);

        $pemeriksaan->delete();

        return redirect()->route('ibu-hamil.show', $ibuHamil)->with('success', 'Data pemeriksaan kehamilan berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal_periksa' => ['required', 'date', 'before_or_equal:today'],
            'usia_kandungan'  => ['required', 'integer', 'between:1,42'],
            'berat_badan'     => ['required', 'numeric', 'gt:0', 'max:300'],
            'tekanan_darah'   => [
                'required',
                'regex:/^\d{2,3}\/\d{2,3}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && preg_match('/^(\d{2,3})\/(\d{2,3})$/', $value, $matches)) {
                        if ((int) $matches[1] <= (int) $matches[2]) {
                            $fail('Tekanan darah sistolik harus lebih besar dari diastolik.');
                        }
                    }
                },
            ],
            'keluhan'         => ['nullable', 'string'],
        ], [
            'tanggal_periksa.required'        => 'Tanggal periksa wajib diisi.',
            'tanggal_periksa.date'            => 'Tanggal periksa tidak valid.',
            'tanggal_periksa.before_or_equal' => 'Tanggal periksa tidak boleh di masa depan.',
            'usia_kandungan.required'         => 'Usia kandungan wajib diisi.',
            'usia_kandungan.integer'          => 'Usia kandungan harus berupa angka bulat.',
            'usia_kandungan.between'          => 'Usia kandungan harus antara 1 sampai 42 minggu.',
            'berat_badan.required'            => 'Berat badan wajib diisi.',
            'berat_badan.numeric'             => 'Berat badan harus berupa angka.',
            'berat_badan.gt'                  => 'Berat badan harus lebih dari 0 kg.',
            'berat_badan.max'                 => 'Berat badan maksimal 300 kg.',
            'tekanan_darah.required'          => 'Tekanan darah wajib diisi.',
            'tekanan_darah.regex'             => 'Format tekanan darah harus seperti 120/80.',
        ]);
    }
}
