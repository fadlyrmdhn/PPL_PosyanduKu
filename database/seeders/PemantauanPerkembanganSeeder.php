<?php

namespace Database\Seeders;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder contoh pemantauan perkembangan anak (PBI-14) dengan variasi interpretasi.
 */
class PemantauanPerkembanganSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('pemantauan_perkembangan') || ! Schema::hasTable('balita')) {
            return;
        }

        $kader = User::where('email', 'kader@posyanduku.test')->first()
            ?? User::where('role', 'kader')->first();

        if (! $kader) {
            return;
        }

        $skenario = [
            'Aisyah Putri' => [
                ['hari_lalu' => 35, 'motorik' => 'sesuai', 'bahasa' => 'sesuai', 'sosial' => 'sesuai', 'catatan' => 'Respons senyum dan gerak kepala baik.'],
                ['hari_lalu' => 4,  'motorik' => 'sesuai', 'bahasa' => 'sesuai', 'sosial' => 'sesuai', 'catatan' => 'Aktif mengoceh dan tengkurap mandiri.'],
            ],
            'Rafi Pratama' => [
                ['hari_lalu' => 6,  'motorik' => 'sesuai', 'bahasa' => 'meragukan', 'sosial' => 'sesuai', 'catatan' => 'Kosakata masih terbatas, disarankan stimulasi bicara harian.'],
            ],
            'Naura Salsabila' => [
                ['hari_lalu' => 8,  'motorik' => 'meragukan', 'bahasa' => 'perlu_rujukan', 'sosial' => 'sesuai', 'catatan' => 'Perlu konsultasi lanjut ke Puskesmas untuk evaluasi keterlambatan bicara.'],
            ],
            'Dimas Aditya' => [
                ['hari_lalu' => 12, 'motorik' => 'sesuai', 'bahasa' => 'sesuai', 'sosial' => 'sesuai', 'catatan' => 'Motorik kasar dan interaksi sosial sangat baik.'],
            ],
        ];

        foreach ($skenario as $namaBalita => $daftar) {
            $balita = Balita::where('nama', $namaBalita)->first();
            if (! $balita || $balita->pemantauanPerkembangan()->exists()) {
                continue;
            }

            foreach ($daftar as $item) {
                $tanggal = now()->subDays($item['hari_lalu']);
                if ($tanggal->lt($balita->tanggal_lahir)) {
                    $tanggal = $balita->tanggal_lahir->copy();
                }

                $tglStr = $tanggal->toDateString();

                PemantauanPerkembangan::firstOrCreate(
                    [
                        'id_balita' => $balita->id,
                        'tanggal_kunjungan' => $tglStr,
                    ],
                    [
                        'usia_bulan' => PemantauanPerkembangan::hitungUsiaBulan($balita, $tglStr),
                        'motorik' => $item['motorik'],
                        'bahasa' => $item['bahasa'],
                        'sosial' => $item['sosial'],
                        'interpretasi' => PemantauanPerkembangan::tentukanInterpretasi(
                            $item['motorik'],
                            $item['bahasa'],
                            $item['sosial']
                        ),
                        'catatan' => $item['catatan'],
                        'id_user' => $kader->id,
                    ]
                );
            }
        }
    }
}
