<?php

namespace Database\Seeders;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        // Kata sandi di-hash otomatis oleh cast pada model User.
        User::firstOrCreate(
            ['email' => 'admin@posyanduku.test'],
            ['nama' => 'Admin Posyandu', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']
        );
        User::firstOrCreate(
            ['email' => 'kader@posyanduku.test'],
            ['nama' => 'Kader Contoh', 'username' => 'kader', 'password' => 'password', 'role' => 'kader']
        );
        $akunOrtu = User::firstOrCreate(
            ['email' => 'ortu@posyanduku.test'],
            ['nama' => 'Orang Tua Contoh', 'username' => 'ortu', 'password' => 'password', 'role' => 'orang_tua']
        );

        if (Schema::hasTable('unit_posyandu') && Schema::hasTable('orang_tua') && Schema::hasTable('balita')) {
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

            $ibu = OrangTua::firstOrCreate(
                ['nik' => '3273014501900001'],
                [
                    'id_user' => $akunOrtu->id, 'nama' => 'Siti Aminah',
                    'hubungan' => 'ibu', 'no_hp' => '081234567890', 'alamat' => 'Jl. Melati No. 10',
                ]
            );
            $ayah = OrangTua::firstOrCreate(
                ['nik' => '3273011203880002'],
                [
                    'nama' => 'Budi Santoso', 'hubungan' => 'ayah',
                    'no_hp' => '081298765432', 'alamat' => 'Jl. Mawar No. 7',
                ]
            );
            $wali = OrangTua::firstOrCreate(
                ['nik' => '3273015806890003'],
                [
                    'nama' => 'Wati Suryani', 'hubungan' => 'ibu',
                    'no_hp' => '081345678901', 'alamat' => 'Jl. Anggrek No. 12',
                ]
            );

            $balita = [
                [$melati, 'Aisyah Putri', '3273016001260001', 4, 'P', 3.20, 49.0, 39, 'Bidan', [$ibu]],
                [$melati, 'Rafi Pratama', '3273011507250002', 14, 'L', 3.50, 50.0, 40, 'Dokter', [$ibu, $ayah]],
                [$melati, 'Naura Salsabila', '3273012002240003', 33, 'P', 2.80, 47.0, 37, 'Bidan', [$ibu]],
                [$mawar, 'Dimas Aditya', '3273010809230004', 38, 'L', 3.10, 48.5, 38, 'Bidan', [$ayah]],
                [$mawar, 'Keisha Anindya', '3273012511210005', 52, 'P', 3.40, 49.5, 40, 'Dokter', [$ayah]],
                [$anggrek, 'Fajar Nugroho', '3273011103250006', 20, 'L', 3.30, 49.2, 39, 'Bidan', [$wali]],
            ];

            foreach ($balita as [$unit, $nama, $nik, $usiaBulan, $jk, $berat, $panjang, $minggu, $penolong, $ortu]) {
                $anak = Balita::firstOrCreate(
                    ['nik' => $nik],
                    [
                        'id_unit' => $unit->id,
                        'nama' => $nama,
                        'tanggal_lahir' => now()->subMonths($usiaBulan)->toDateString(),
                        'jenis_kelamin' => $jk,
                        'berat_lahir' => $berat,
                        'panjang_lahir' => $panjang,
                        'usia_kehamilan' => $minggu,
                        'penolong_persalinan' => $penolong,
                    ]
                );
                $anak->orangTua()->syncWithoutDetaching(collect($ortu)->pluck('id'));
            }
        }

        $this->call(PengumumanSeeder::class);
        $this->call(StokVitaminObatSeeder::class);
        $this->call(VaksinSeeder::class);
        $this->call(StandarAntropometriSeeder::class);
        $this->call(IbuHamilSeeder::class);
        $this->call(ArtikelEdukasiSeeder::class);

        // Data demo lanjutan (kader, jadwal, pengukuran, imunisasi, MPASI) + modul Sprint 2.
        $this->call(DemoSeeder::class);
        $this->call(KipiSeeder::class);
        $this->call(PemantauanPerkembanganSeeder::class);
        $this->call(LaporanBulananSeeder::class);
    }
}
