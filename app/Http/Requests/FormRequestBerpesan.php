<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request untuk PBI-04/05/06. Pesan validasi berbahasa Indonesia disusun otomatis
 * dari aturan (rules) dan nama tampilan field (labels), sehingga tiap Request tidak perlu
 * menyalin daftar pesan yang bentuknya sama.
 */
abstract class FormRequestBerpesan extends FormRequest
{
    /**
     * Nama tampilan tiap field: field => label.
     *
     * @return array<string, string>
     */
    abstract protected function labels(): array;

    /** Akses dibatasi oleh middleware peran pada route, bukan di sini. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pesan = [];

        foreach ($this->rules() as $field => $aturan) {
            $label = $this->labels()[$field] ?? $field;

            foreach ($aturan as $satuAturan) {
                [$nama, $param] = array_pad(explode(':', $satuAturan, 2), 2, null);
                $teks = $this->teksAturan($nama, $param, $aturan);

                if ($teks !== null) {
                    $pesan["{$field}.{$nama}"] = "{$label} {$teks}.";
                }
            }
        }

        return $pesan;
    }

    /**
     * Kelanjutan kalimat pesan untuk satu aturan, atau null bila memakai pesan bawaan Laravel.
     *
     * @param  array<int, string>  $aturan  seluruh aturan field tersebut (untuk membedakan angka/teks/pilihan)
     */
    private function teksAturan(string $nama, ?string $param, array $aturan): ?string
    {
        $angka = in_array('integer', $aturan, true);
        $pilihan = count(preg_grep('/^in:/', $aturan)) > 0;

        return match ($nama) {
            'required' => $pilihan ? 'wajib dipilih' : 'wajib diisi',
            'integer' => 'harus berupa bilangan bulat',
            'date' => 'tidak valid',
            'in' => 'yang dipilih tidak valid',
            'max' => $angka
                ? 'terlalu besar (maksimal '.$this->ribuan($param).')'
                : 'maksimal '.$this->ribuan($param).' karakter',
            'min' => $angka
                ? "tidak boleh kurang dari {$param}"
                : "minimal {$param} karakter",
            default => null,
        };
    }

    private function ribuan(?string $angka): string
    {
        return number_format((int) $angka, 0, ',', '.');
    }
}
