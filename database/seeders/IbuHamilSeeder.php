<?php

namespace Database\Seeders;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\Seeder;

class IbuHamilSeeder extends Seeder
{
    public function run(): void
    {
        $kader = User::where('email', 'kader@posyanduku.test')->first()
            ?? User::where('role', 'kader')->first();

        if (! $kader) {
            return;
        }

        $melati = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $mawar = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Mawar'],
            ['rw_dusun' => 'RW 02', 'alamat' => 'Jl. Mawar No. 5']
        );
        $anggrek = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Anggrek'],
            ['rw_dusun' => 'RW 03', 'alamat' => 'Jl. Anggrek No. 3']
        );

        $daftarIbu = [
            [
                'ibu' => [
                    'id_unit' => $melati->id,
                    'nama' => 'Rina Marlina',
                    'nik' => '3273015204950001',
                    'tanggal_lahir' => '1995-04-12',
                    'no_hp' => '081211112222',
                    'alamat' => 'Jl. Melati No. 14, RW 01',
                ],
                'pemeriksaan' => [
                    [
                        'tanggal_periksa' => now()->subMonths(2)->toDateString(),
                        'usia_kandungan' => 16,
                        'berat_badan' => 54.50,
                        'tekanan_darah' => '110/70',
                        'keluhan' => 'Mual ringan di pagi hari',
                    ],
                    [
                        'tanggal_periksa' => now()->subMonth()->toDateString(),
                        'usia_kandungan' => 20,
                        'berat_badan' => 56.00,
                        'tekanan_darah' => '115/75',
                        'keluhan' => null,
                    ],
                    [
                        'tanggal_periksa' => now()->subDays(5)->toDateString(),
                        'usia_kandungan' => 24,
                        'berat_badan' => 58.20,
                        'tekanan_darah' => '120/80',
                        'keluhan' => 'Pegal di punggung bawah',
                    ],
                ],
            ],
            [
                'ibu' => [
                    'id_unit' => $mawar->id,
                    'nama' => 'Dewi Kartika',
                    'nik' => '3273016508930002',
                    'tanggal_lahir' => '1993-08-25',
                    'no_hp' => '081333334444',
                    'alamat' => 'Jl. Mawar No. 9, RW 02',
                ],
                'pemeriksaan' => [
                    [
                        'tanggal_periksa' => now()->subWeeks(3)->toDateString(),
                        'usia_kandungan' => 28,
                        'berat_badan' => 61.00,
                        'tekanan_darah' => '118/76',
                        'keluhan' => 'Cepat lelah',
                    ],
                    [
                        'tanggal_periksa' => now()->subDays(3)->toDateString(),
                        'usia_kandungan' => 31,
                        'berat_badan' => 62.40,
                        'tekanan_darah' => '120/78',
                        'keluhan' => null,
                    ],
                ],
            ],
            [
                'ibu' => [
                    'id_unit' => $anggrek->id,
                    'nama' => 'Nadia Permatasari',
                    'nik' => '3273014811970003',
                    'tanggal_lahir' => '1997-11-08',
                    'no_hp' => '081555556666',
                    'alamat' => 'Jl. Anggrek No. 21, RW 03',
                ],
                'pemeriksaan' => [
                    [
                        'tanggal_periksa' => now()->subDays(10)->toDateString(),
                        'usia_kandungan' => 12,
                        'berat_badan' => 50.80,
                        'tekanan_darah' => '110/70',
                        'keluhan' => 'Pusing sesekali',
                    ],
                ],
            ],
        ];

        foreach ($daftarIbu as $item) {
            $ibu = IbuHamil::firstOrCreate(
                ['nik' => $item['ibu']['nik']],
                $item['ibu']
            );

            if ($ibu->wasRecentlyCreated) {
                foreach ($item['pemeriksaan'] as $periksa) {
                    PemeriksaanKehamilan::create($periksa + [
                        'id_ibu_hamil' => $ibu->id,
                        'id_user' => $kader->id,
                    ]);
                }
            }
        }
    }
}
