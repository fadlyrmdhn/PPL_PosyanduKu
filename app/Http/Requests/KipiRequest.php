<?php

namespace App\Http\Requests;

use App\Models\Imunisasi;
use App\Models\Kipi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KipiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'kader';
    }

    public function rules(): array
    {
        $kipi = $this->route('kipi');
        $imunisasi = $this->imunisasiTerpilih();

        $tanggalRules = ['required', 'date', 'before_or_equal:today'];
        if ($imunisasi) {
            $tanggalRules[] = 'after_or_equal:' . $imunisasi->tanggal_pemberian->toDateString();
        }

        return [
            'id_balita' => $kipi
                ? ['sometimes', 'required', 'exists:balita,id']
                : ['required', 'exists:balita,id'],
            'id_imunisasi' => ['required', 'exists:imunisasi,id'],
            'jenis_reaksi' => ['required', 'string', 'max:150'],
            'tingkat_keparahan' => ['required', Rule::in(Kipi::TINGKAT_KEPARAHAN)],
            'tanggal_kejadian' => $tanggalRules,
            'tindak_lanjut' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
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
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $kipi = $this->route('kipi');
            $idBalita = $this->input('id_balita', $kipi?->id_balita);
            $imunisasi = $this->imunisasiTerpilih();
            $tanggal = is_scalar($this->input('tanggal_kejadian')) ? (string) $this->input('tanggal_kejadian') : null;

            foreach (Kipi::cekKesesuaianImunisasi($imunisasi, $idBalita, $tanggal) as $field => $pesan) {
                if (! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, $pesan);
                }
            }
        });
    }

    public function validatedData(): array
    {
        $kipi = $this->route('kipi');
        $validated = $this->validated();
        $validated['id_balita'] = (int) ($validated['id_balita'] ?? $kipi?->id_balita);

        return $validated;
    }

    private function imunisasiTerpilih(): ?Imunisasi
    {
        $idImunisasi = $this->input('id_imunisasi');

        if (! is_scalar($idImunisasi) || $idImunisasi === '') {
            return null;
        }

        return Imunisasi::find($idImunisasi);
    }
}
