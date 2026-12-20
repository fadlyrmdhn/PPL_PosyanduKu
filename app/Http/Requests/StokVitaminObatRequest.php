<?php

namespace App\Http\Requests;

use App\Models\StokVitaminObat;

/** Validasi tambah/ubah data Stok Vitamin dan Obat (PBI-05). */
class StokVitaminObatRequest extends FormRequestBerpesan
{
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:'.implode(',', StokVitaminObat::JENIS)],
            'jumlah' => ['required', 'integer', 'min:0', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:50'],
            'tanggal_kedaluwarsa' => ['required', 'date'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    protected function labels(): array
    {
        return [
            'nama' => 'Nama vitamin/obat',
            'jenis' => 'Jenis',
            'jumlah' => 'Jumlah',
            'satuan' => 'Satuan',
            'tanggal_kedaluwarsa' => 'Tanggal kedaluwarsa',
            'stok_minimum' => 'Stok minimum',
        ];
    }
}
