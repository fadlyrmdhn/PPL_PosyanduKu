<?php

namespace App\View\Components;

use App\Models\Balita;
use App\Models\JadwalImunisasi;
use App\Models\OrangTua;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;

/**
 * Widget dashboard Orang Tua: daftar anak beserta usia singkat dan jadwal imunisasi terdekat.
 */
class OrtuAnak extends Component
{
    public function render(): View
    {
        $anakList = $this->muatDataAnak();

        return view('components.ortu-anak', [
            'anakList' => $anakList,
        ]);
    }

    private function muatDataAnak(): Collection
    {
        $userId = auth()->id();
        if (! $userId || ! Schema::hasTable('orang_tua') || ! Schema::hasTable('balita')) {
            return collect();
        }

        try {
            $orangTua = OrangTua::where('id_user', $userId)
                ->with(['balita' => fn ($q) => $q->orderBy('nama')])
                ->first();

            if (! $orangTua || $orangTua->balita->isEmpty()) {
                return collect();
            }

            $adaJadwal = Schema::hasTable('jadwal_imunisasi') && Schema::hasTable('vaksin');

            return $orangTua->balita->map(function (Balita $balita) use ($adaJadwal) {
                $jadwalBerikutnya = null;

                if ($adaJadwal) {
                    JadwalImunisasi::tandaiTerlewat($balita->id);

                    $jadwalBerikutnya = $balita->jadwalImunisasi()
                        ->with('vaksin')
                        ->where('status', 'terjadwal')
                        ->orderBy('tanggal_jadwal')
                        ->first();
                }

                return [
                    'balita' => $balita,
                    'usia_singkat' => $this->usiaSingkat($balita->tanggal_lahir),
                    'jadwal_berikutnya' => $jadwalBerikutnya,
                ];
            });
        } catch (QueryException) {
            return collect();
        }
    }

    private function usiaSingkat(?Carbon $tanggalLahir): string
    {
        if (! $tanggalLahir) {
            return '-';
        }

        $sekarang = Carbon::today();
        if ($tanggalLahir->isFuture()) {
            return '0 hari';
        }

        $totalBulan = (int) $tanggalLahir->diffInMonths($sekarang);
        if ($totalBulan === 0) {
            $hari = (int) $tanggalLahir->diffInDays($sekarang);

            return $hari . ' hari';
        }

        if ($totalBulan < 12) {
            return $totalBulan . ' bulan';
        }

        $tahun = intdiv($totalBulan, 12);
        $sisaBulan = $totalBulan % 12;

        return $sisaBulan > 0
            ? "{$tahun} thn {$sisaBulan} bln"
            : "{$tahun} tahun";
    }
}
