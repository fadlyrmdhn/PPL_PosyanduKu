<?php

namespace App\Http\Controllers;

use App\Models\IbuHamil;
use App\Models\UnitPosyandu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IbuHamilController extends Controller
{
    public function index(Request $request)
    {
        $ibuHamil = IbuHamil::with('unit')
            ->withMax('pemeriksaan', 'tanggal_periksa')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%"));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('ibu_hamil.index', compact('ibuHamil'));
    }

    public function create()
    {
        $unit = UnitPosyandu::orderBy('nama_pos')->get();

        return view('ibu_hamil.create', compact('unit'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->pesan());

        $ibuHamil = IbuHamil::create($data);

        return redirect()->route('ibu-hamil.show', $ibuHamil)->with('success', 'Data ibu hamil berhasil ditambahkan.');
    }

    public function show(IbuHamil $ibuHamil)
    {
        $ibuHamil->load([
            'unit',
            'pemeriksaan' => fn ($query) => $query
                ->with('pencatat')
                ->orderByDesc('tanggal_periksa')
                ->orderByDesc('id'),
        ]);

        return view('ibu_hamil.show', compact('ibuHamil'));
    }

    public function edit(IbuHamil $ibuHamil)
    {
        $unit = UnitPosyandu::orderBy('nama_pos')->get();

        return view('ibu_hamil.edit', compact('ibuHamil', 'unit'));
    }

    public function update(Request $request, IbuHamil $ibuHamil)
    {
        $data = $request->validate($this->rules($ibuHamil), $this->pesan());

        $ibuHamil->update($data);

        return redirect()->route('ibu-hamil.show', $ibuHamil)->with('success', 'Data ibu hamil berhasil diperbarui.');
    }

    public function destroy(IbuHamil $ibuHamil)
    {
        $ibuHamil->delete();

        return redirect()->route('ibu-hamil.index')->with('success', 'Data ibu hamil berhasil dihapus.');
    }

    private function rules(?IbuHamil $ibuHamil = null): array
    {
        return [
            'id_unit'       => ['required', 'exists:unit_posyandu,id'],
            'nama'          => ['required', 'string', 'max:100'],
            'nik'           => ['required', 'digits:16', Rule::unique('ibu_hamil', 'nik')->ignore($ibuHamil?->id)],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'no_hp'         => ['nullable', 'regex:/^[0-9]+$/', 'min:8', 'max:12'],
            'alamat'        => ['nullable', 'string'],
        ];
    }

    private function pesan(): array
    {
        return [
            'id_unit.required'       => 'Unit posyandu wajib dipilih.',
            'id_unit.exists'         => 'Unit posyandu tidak ditemukan.',
            'nama.required'          => 'Nama ibu hamil wajib diisi.',
            'nama.max'               => 'Nama ibu hamil maksimal 100 karakter.',
            'nik.required'           => 'NIK wajib diisi.',
            'nik.digits'             => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique'             => 'NIK sudah terdaftar pada ibu hamil lain.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date'     => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'no_hp.regex'            => 'Nomor HP harus diisi angka.',
            'no_hp.min'              => 'Nomor HP minimal :min digit angka.',
            'no_hp.max'              => 'Nomor HP maksimal :max digit angka.',
        ];
    }
}
