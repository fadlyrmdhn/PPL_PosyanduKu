<?php

namespace App\View\Components;

use App\Models\StokVitaminObat;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;

/** Widget "Peringatan Stok" di dashboard. Hanya tampil untuk Admin (pengelola stok). */
class StokPeringatan extends Component
{
    public function shouldRender(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function render(): View
    {
        $ringkasan = ['menipis' => 0, 'mendekati' => 0, 'kedaluwarsa' => 0];

        if (class_exists(StokVitaminObat::class) && Schema::hasTable('stok_vitamin_obat')) {
            try {
                $ringkasan = StokVitaminObat::ringkasanPeringatan();
            } catch (QueryException) {
                $ringkasan = ['menipis' => 0, 'mendekati' => 0, 'kedaluwarsa' => 0];
            }
        }

        return view('components.stok-peringatan', $ringkasan);
    }
}
