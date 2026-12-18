<?php

namespace App\Http\Requests;

use App\Models\Pengumuman;

/** Validasi tambah/ubah Pengumuman (PBI-04). */
class PengumumanRequest extends FormRequestBerpesan
{
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:10000'],
            'tanggal_terbit' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', Pengumuman::STATUS)],
        ];
    }

    protected function labels(): array
    {
        return [
            'judul' => 'Judul pengumuman',
            'isi' => 'Isi pengumuman',
            'tanggal_terbit' => 'Tanggal terbit',
            'status' => 'Status pengumuman',
        ];
    }
}
