<?php

namespace App\Http\Requests;

use App\Models\ArtikelEdukasi;

/** Validasi tambah/ubah Artikel Edukasi (PBI-06). */
class ArtikelEdukasiRequest extends FormRequestBerpesan
{
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:'.implode(',', array_keys(ArtikelEdukasi::KATEGORI))],
            'ringkasan' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string', 'min:20', 'max:20000'],
            'tanggal_publikasi' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', ArtikelEdukasi::STATUS)],
        ];
    }

    protected function labels(): array
    {
        return [
            'judul' => 'Judul artikel',
            'kategori' => 'Kategori',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi artikel',
            'tanggal_publikasi' => 'Tanggal publikasi',
            'status' => 'Status artikel',
        ];
    }
}
