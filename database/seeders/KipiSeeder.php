<?php

namespace Database\Seeders;

use App\Models\Imunisasi;
use App\Models\Kipi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder contoh catatan KIPI untuk demo PBI-12.
 * Aman dijalankan berulang kali: dilewati jika data KIPI sudah ada.
 */
class KipiSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('kipi') || ! Schema::hasTable('imunisasi')) {
            return;
        }

        if (Kipi::exists()) {
            $this->command?->info('Data KIPI sudah ada, dilewati.');

            return;
        }

        $kader = User::where('role', 'kader')->first();
        $imunisasiList = Imunisasi::with('vaksin')->orderBy('tanggal_pemberian')->take(4)->get();

        if (! $kader || $imunisasiList->isEmpty()) {
            $this->command?->warn('Jalankan DatabaseSeeder dan DemoSeeder dulu (kader/imunisasi belum tersedia).');

            return;
        }

        $contoh = [
            [
                'jenis_reaksi' => 'Demam ringan pasca imunisasi',
                'tingkat_keparahan' => 'ringan',
                'selisih_hari' => 1,
                'tindak_lanjut' => 'Kompres air hangat, beri ASI/cairan cukup, dan pantau suhu tubuh selama 24 jam.',
            ],
            [
                'jenis_reaksi' => 'Bengkak dan kemerahan di area suntikan',
                'tingkat_keparahan' => 'ringan',
                'selisih_hari' => 1,
                'tindak_lanjut' => 'Kompres dingin pada bekas suntikan dan hindari menggosok area tersebut.',
            ],
            [
                'jenis_reaksi' => 'Rewel berkepanjangan disertai demam sedang',
                'tingkat_keparahan' => 'sedang',
                'selisih_hari' => 2,
                'tindak_lanjut' => 'Pemberian penurun panas sesuai anjuran petugas kesehatan dan kontrol ulang ke posyandu.',
            ],
            [
                'jenis_reaksi' => 'Ruam kulit menyebar dan demam tinggi',
                'tingkat_keparahan' => 'berat',
                'selisih_hari' => 2,
                'tindak_lanjut' => 'Dirujuk segera ke Puskesmas untuk pemeriksaan dan penanganan medis lanjutan.',
            ],
        ];

        foreach ($imunisasiList as $index => $imunisasi) {
            $pola = $contoh[$index % count($contoh)];
            $tanggalKejadian = $imunisasi->tanggal_pemberian->copy()->addDays($pola['selisih_hari']);

            if ($tanggalKejadian->isFuture()) {
                $tanggalKejadian = now();
            }

            Kipi::create([
                'id_balita' => $imunisasi->id_balita,
                'id_imunisasi' => $imunisasi->id,
                'jenis_reaksi' => $pola['jenis_reaksi'],
                'tingkat_keparahan' => $pola['tingkat_keparahan'],
                'tanggal_kejadian' => $tanggalKejadian->toDateString(),
                'tindak_lanjut' => $pola['tindak_lanjut'],
                'id_user' => $kader->id,
            ]);
        }
    }
}
