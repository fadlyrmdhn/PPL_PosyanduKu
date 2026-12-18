<?php

namespace App\Http\Requests;

use App\Models\StokVitaminObat;

/** Validasi penambahan/pengurangan stok (PBI-05, FR-07). */
class PenyesuaianStokRequest extends FormRequestBerpesan
{
    public function rules(): array
    {
        return [
            'tipe' => ['required', 'in:'.implode(',', StokVitaminObat::TIPE_PENYESUAIAN)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    protected function labels(): array
    {
        return [
            'tipe' => 'Jenis penyesuaian stok',
            'jumlah' => 'Jumlah penyesuaian',
        ];
    }
}
