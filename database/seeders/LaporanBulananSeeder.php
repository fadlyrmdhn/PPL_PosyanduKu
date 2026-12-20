<?php

namespace Database\Seeders;

use App\Models\LaporanBulanan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder contoh laporan bulanan kegiatan posyandu (PBI-9).
 */
class LaporanBulananSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('laporan_bulanan') || ! Schema::hasTable('unit_posyandu')) {
            return;
        }

        $kader = User::where('email', 'kader@posyanduku.test')->first()
            ?? User::where('role', 'kader')->first();

        if (! $kader) {
            return;
        }

        $melati = UnitPosyandu::where('nama_pos', 'Posyandu Melati')->first();
        $mawar = UnitPosyandu::where('nama_pos', 'Posyandu Mawar')->first();
        $anggrek = UnitPosyandu::where('nama_pos', 'Posyandu Anggrek')->first();

        $sekarang = Carbon::now('Asia/Jakarta')->startOfMonth();
        $bulanLalu = $sekarang->copy()->subMonth();
        $duaBulanLalu = $sekarang->copy()->subMonths(2);

        $daftar = array_filter([
            $melati ? [$melati, $duaBulanLalu, 24, 22, 'Pelaksanaan penimbangan rutin berjalan tertib.'] : null,
            $melati ? [$melati, $bulanLalu, 27, 25, 'Cakupan penimbangan meningkat dan distribusi vitamin A selesai.'] : null,
            $melati ? [$melati, $sekarang, 28, 26, 'Kegiatan penimbangan & imunisasi bulan berjalan lancar.'] : null,
            $mawar ? [$mawar, $bulanLalu, 19, 17, 'Dua balita berhalangan hadir karena sakit ringan.'] : null,
            $mawar ? [$mawar, $sekarang, 21, 20, 'Hampir seluruh balita terdaftar telah ditimbang.'] : null,
            $anggrek ? [$anggrek, $bulanLalu, 16, 15, 'Pos pelayanan baru dengan partisipasi aktif warga RW 03.'] : null,
        ]);

        foreach ($daftar as [$unit, $periode, $hadir, $ditimbang, $catatan]) {
            LaporanBulanan::firstOrCreate(
                [
                    'id_unit' => $unit->id,
                    'bulan' => $periode->month,
                    'tahun' => $periode->year,
                ],
                [
                    'jumlah_balita_hadir' => $hadir,
                    'jumlah_balita_ditimbang' => $ditimbang,
                    'catatan' => $catatan,
                    'id_user' => $kader->id,
                ]
            );
        }
    }
}
