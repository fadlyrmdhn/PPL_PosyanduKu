<?php

namespace Database\Seeders;

use App\Models\AbsensiKader;
use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\JadwalImunisasi;
use App\Models\JadwalKegiatan;
use App\Models\Kader;
use App\Models\MenuMpasi;
use App\Models\PemberianVitamin;
use App\Models\Pengukuran;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use App\Services\StatusGiziService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Data contoh untuk demo: kader, jadwal kegiatan, absensi, pengukuran + status gizi,
 * imunisasi, vitamin, jadwal imunisasi, dan menu MPASI (idempoten).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $userKader = User::where('username', 'kader')->first();
        $melati = UnitPosyandu::where('nama_pos', 'Posyandu Melati')->first();
        $mawar = UnitPosyandu::where('nama_pos', 'Posyandu Mawar')->first();
        $anggrek = UnitPosyandu::where('nama_pos', 'Posyandu Anggrek')->first();

        if (! $userKader || ! $melati || ! $mawar) {
            $this->command?->warn('Jalankan DatabaseSeeder dulu (akun kader dan unit posyandu belum ada).');

            return;
        }

        $this->kaderDanKegiatan($userKader, $melati, $mawar, $anggrek);
        $this->pengukuran($userKader);
        $this->imunisasiDanVitamin($userKader);
        $this->menuMpasi();
    }

    private function kaderDanKegiatan(User $userKader, UnitPosyandu $melati, UnitPosyandu $mawar, ?UnitPosyandu $anggrek): void
    {
        if (! Schema::hasTable('kader')) {
            return;
        }

        $kader1 = Kader::firstOrCreate(
            ['nik' => '3273015501920001'],
            [
                'id_user' => $userKader->id, 'id_unit' => $melati->id, 'nama' => 'Kader Contoh',
                'jenis_kelamin' => 'P', 'tanggal_lahir' => '1992-01-15',
                'no_hp' => '081311110001', 'alamat' => 'Jl. Melati No. 3', 'status' => 'aktif',
                'tanggal_bergabung' => now()->subYears(2)->toDateString(),
            ]
        );
        $kader2 = Kader::firstOrCreate(
            ['nik' => '3273016204900002'],
            [
                'id_unit' => $melati->id, 'nama' => 'Dewi Lestari',
                'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-04-22',
                'no_hp' => '081311110002', 'alamat' => 'Jl. Melati No. 8', 'status' => 'aktif',
                'tanggal_bergabung' => now()->subYears(3)->toDateString(),
            ]
        );
        $kader3 = Kader::firstOrCreate(
            ['nik' => '3273014807850003'],
            [
                'id_unit' => $mawar->id, 'nama' => 'Sri Wahyuni',
                'jenis_kelamin' => 'P', 'tanggal_lahir' => '1985-07-08',
                'no_hp' => '081311110003', 'alamat' => 'Jl. Mawar No. 2', 'status' => 'aktif',
                'tanggal_bergabung' => now()->subYears(4)->toDateString(),
            ]
        );
        Kader::firstOrCreate(
            ['nik' => '3273015309880004'],
            [
                'id_unit' => $mawar->id, 'nama' => 'Rina Marlina',
                'jenis_kelamin' => 'P', 'tanggal_lahir' => '1988-09-13',
                'no_hp' => '081311110004', 'alamat' => 'Jl. Mawar No. 11', 'status' => 'nonaktif',
                'tanggal_bergabung' => now()->subYears(5)->toDateString(),
            ]
        );

        if ($anggrek) {
            Kader::firstOrCreate(
                ['nik' => '3273016403940005'],
                [
                    'id_unit' => $anggrek->id, 'nama' => 'Lestari Handayani',
                    'jenis_kelamin' => 'P', 'tanggal_lahir' => '1994-03-24',
                    'no_hp' => '081311110005', 'alamat' => 'Jl. Anggrek No. 6', 'status' => 'aktif',
                    'tanggal_bergabung' => now()->subYear()->toDateString(),
                ]
            );
        }

        if (! Schema::hasTable('jadwal_kegiatan') || JadwalKegiatan::exists()) {
            return;
        }

        $jadwal = fn ($unit, $nama, $jenis, $tgl, $mulai, $selesai, $ket = null) => JadwalKegiatan::firstOrCreate(
            [
                'id_unit' => $unit->id,
                'nama_kegiatan' => $nama,
                'tanggal' => $tgl->toDateString(),
            ],
            [
                'jenis_kegiatan' => $jenis,
                'waktu_mulai' => $mulai,
                'waktu_selesai' => $selesai,
                'keterangan' => $ket,
            ]
        );

        $m1 = $jadwal($melati, 'Penimbangan Bulanan', 'penimbangan', now()->subWeeks(4), '08:00', '11:00', 'Penimbangan dan pengukuran seluruh balita.');
        $m2 = $jadwal($melati, 'Imunisasi Campak dan Rubella', 'imunisasi', now()->subWeeks(2), '08:00', '11:00');
        $m3 = $jadwal($melati, 'Penyuluhan Gizi Seimbang', 'penyuluhan', now()->subWeek(), '09:00', '11:00', 'Materi: MPASI dan gizi seimbang untuk balita.');
        $jadwal($melati, 'Penimbangan dan Imunisasi Hari Ini', 'penimbangan', now(), '08:00', '11:00', 'Kegiatan posyandu bulan ini.');
        $jadwal($melati, 'Penimbangan Bulan Depan', 'penimbangan', now()->addWeeks(4), '08:00', '11:00');

        $w1 = $jadwal($mawar, 'Penimbangan Bulanan', 'penimbangan', now()->subWeeks(3), '08:30', '11:30');
        $w2 = $jadwal($mawar, 'Penyuluhan Kesehatan Balita', 'penyuluhan', now()->subDays(5), '09:00', '11:00');
        $jadwal($mawar, 'Imunisasi Rutin', 'imunisasi', now()->addWeeks(2), '08:30', '11:30');

        if ($anggrek) {
            $jadwal($anggrek, 'Posyandu Terpadu Anggrek', 'penimbangan', now()->addDays(6), '08:00', '11:00', 'Penimbangan dan konseling ibu hamil.');
        }

        if (! Schema::hasTable('absensi_kader')) {
            return;
        }

        $absen = fn ($j, $k, $status, $ket = null) => AbsensiKader::firstOrCreate(
            ['id_jadwal' => $j->id, 'id_kader' => $k->id],
            [
                'status' => $status,
                'keterangan' => $ket,
                'dicatat_pada' => $j->tanggal->copy()->setTime(7, 45),
            ]
        );

        $absen($m1, $kader1, 'hadir');
        $absen($m2, $kader1, 'hadir');
        $absen($m3, $kader1, 'izin', 'Ada keperluan keluarga.');
        $absen($m1, $kader2, 'hadir');
        $absen($m2, $kader2, 'sakit', 'Demam.');
        $absen($m3, $kader2, 'hadir');
        $absen($w1, $kader3, 'hadir');
        $absen($w2, $kader3, 'alpa');
    }

    /** Nilai kira-kira mengikuti kurva WHO; variasi normal dan kurang, tersebar lintas bulan untuk grafik tren. */
    private function pengukuran(User $userKader): void
    {
        if (! Schema::hasTable('pengukuran') || ! Schema::hasTable('status_gizi')) {
            return;
        }

        $service = app(StatusGiziService::class);

        $data = [
            'Aisyah Putri' => [[2, 4.9, 56.5, 38.0, 12.0], [0, 6.2, 61.5, 40.5, 13.0]],
            'Rafi Pratama' => [[4, 8.7, 72.5, 45.2, 14.2], [2, 9.3, 75.0, 46.0, 14.5], [0, 9.8, 77.5, 46.8, 15.0]],
            'Naura Salsabila' => [[5, 9.0, 80.5, 46.5, 13.2], [3, 9.4, 82.0, 47.0, 13.5], [0, 9.2, 83.5, 47.2, 13.5]],
            'Dimas Aditya' => [[1, 13.7, 95.0, 49.2, 15.3], [0, 14.0, 96.0, 49.5, 15.5]],
            'Keisha Anindya' => [[3, 15.0, 99.5, 49.8, 15.8], [0, 15.5, 101.0, 50.0, 16.0]],
            'Fajar Nugroho' => [[1, 10.6, 80.5, 47.0, 14.6], [0, 11.0, 82.0, 47.4, 14.8]],
        ];

        foreach ($data as $nama => $baris) {
            $balita = Balita::where('nama', $nama)->first();
            if (! $balita || $balita->pengukuran()->exists()) {
                continue;
            }

            foreach ($baris as [$bulanLalu, $bb, $tb, $lk, $lila]) {
                $tanggal = now()->subMonths($bulanLalu)->subDays($bulanLalu === 0 ? 2 : 0);
                if ($tanggal->lt($balita->tanggal_lahir)) {
                    $tanggal = $balita->tanggal_lahir->copy();
                }

                $tglStr = $tanggal->toDateString();
                $usia = (int) $balita->tanggal_lahir->diffInMonths($tanggal);

                $pengukuran = Pengukuran::firstOrCreate(
                    [
                        'id_balita' => $balita->id,
                        'tanggal_ukur' => $tglStr,
                    ],
                    [
                        'usia_bulan' => $usia,
                        'berat_badan' => $bb,
                        'tinggi_badan' => $tb,
                        'cara_ukur' => $usia < 24 ? 'terlentang' : 'berdiri',
                        'lingkar_kepala' => $lk,
                        'lila' => $lila,
                        'id_user' => $userKader->id,
                    ]
                );

                if ($pengukuran->wasRecentlyCreated || ! $pengukuran->statusGizi) {
                    $service->hitungDanSimpan($pengukuran);
                }
            }
        }
    }

    private function imunisasiDanVitamin(User $userKader): void
    {
        if (! Schema::hasTable('vaksin') || ! Schema::hasTable('imunisasi') || ! Schema::hasTable('jadwal_imunisasi')) {
            return;
        }

        $vaksinList = Vaksin::orderBy('usia_pemberian_bulan')->orderBy('id')->get();
        $hariIni = now()->startOfDay();

        foreach (Balita::all() as $balita) {
            if ($balita->jadwalImunisasi()->exists()) {
                continue;
            }
            $usia = (int) $balita->tanggal_lahir->diffInMonths(now());

            $jatuhTempo = $vaksinList->filter(fn ($v) => $v->usia_pemberian_bulan < $usia)->values();
            $terlewat = $jatuhTempo->count() >= 2 ? $jatuhTempo->last() : null;

            foreach ($vaksinList as $vaksin) {
                $tanggal = $balita->tanggal_lahir->copy()->addMonths($vaksin->usia_pemberian_bulan);
                $diberikan = $vaksin->usia_pemberian_bulan < $usia && (! $terlewat || $vaksin->id !== $terlewat->id);

                if ($diberikan) {
                    Imunisasi::firstOrCreate(
                        [
                            'id_balita' => $balita->id,
                            'id_vaksin' => $vaksin->id,
                        ],
                        [
                            'tanggal_pemberian' => $tanggal->toDateString(),
                            'dosis_ke' => $vaksin->dosis_ke,
                            'keterangan' => null,
                            'id_user' => $userKader->id,
                        ]
                    );
                    $status = 'selesai';
                } else {
                    $status = $tanggal->lt($hariIni) ? 'terlewat' : 'terjadwal';
                }

                JadwalImunisasi::firstOrCreate(
                    [
                        'id_balita' => $balita->id,
                        'id_vaksin' => $vaksin->id,
                    ],
                    [
                        'tanggal_jadwal' => $tanggal->toDateString(),
                        'status' => $status,
                    ]
                );
            }

            if ($usia >= 6 && Schema::hasTable('pemberian_vitamin')) {
                $namaVit = $usia >= 12 ? 'Vitamin A Kapsul Merah' : 'Vitamin A Kapsul Biru';
                PemberianVitamin::firstOrCreate(
                    [
                        'id_balita' => $balita->id,
                        'nama_vitamin' => $namaVit,
                    ],
                    [
                        'tanggal_pemberian' => now()->subWeeks(4)->toDateString(),
                        'dosis' => $usia >= 12 ? '200.000 IU' : '100.000 IU',
                        'keterangan' => 'Diberikan saat penimbangan bulanan.',
                        'id_user' => $userKader->id,
                    ]
                );
            }
        }
    }

    private function menuMpasi(): void
    {
        if (! Schema::hasTable('menu_mpasi')) {
            return;
        }

        $menu = [
            ['Bubur Beras Pisang', 6, 8, "Beras putih 2 sdm\nPisang ambon 1/2 buah\nAir matang secukupnya",
                "1. Masak beras dengan air hingga menjadi bubur halus.\n2. Haluskan pisang dengan garpu.\n3. Campur pisang ke bubur dan aduk rata.",
                'Energi ±90 kkal, karbohidrat 20 g, protein 1 g'],
            ['Puree Wortel dan Kentang', 6, 8, "Wortel 1 buah kecil\nKentang 1/2 buah\nSedikit minyak zaitun",
                "1. Kukus wortel dan kentang sampai empuk.\n2. Blender dengan sedikit air rebusan hingga halus.\n3. Tambahkan minyak zaitun, aduk.",
                'Energi ±70 kkal, serat 2 g, vitamin A tinggi'],
            ['Bubur Saring Ayam Brokoli', 9, 11, "Beras 3 sdm\nDada ayam 30 g\nBrokoli 2 kuntum\nBawang putih 1 siung",
                "1. Rebus beras dengan air hingga lunak.\n2. Masukkan ayam, brokoli, dan bawang putih, masak sampai matang.\n3. Saring kasar atau cincang halus.",
                'Energi ±120 kkal, protein 7 g, zat besi 1,2 mg'],
            ['Nasi Tim Hati Ayam Tahu', 9, 11, "Beras 3 sdm\nHati ayam 20 g\nTahu 1 potong kecil\nWortel parut 1 sdm",
                "1. Cuci beras, campur dengan air dan semua bahan.\n2. Kukus atau tim hingga empuk.\n3. Cincang halus sebelum disajikan.",
                'Energi ±130 kkal, protein 8 g, zat besi 2 mg'],
            ['Sup Ikan Tomat Nasi Lembut', 12, 23, "Ikan kembung fillet 40 g\nTomat 1/2 buah\nNasi lembut 4 sdm\nSeledri secukupnya",
                "1. Rebus ikan hingga matang, suwir.\n2. Masak tomat dengan air kaldu, masukkan nasi dan ikan.\n3. Beri seledri, masak 5 menit.",
                'Energi ±180 kkal, protein 12 g, omega-3 tinggi'],
            ['Telur Dadar Sayur', 12, 23, "Telur ayam 1 butir\nBayam cincang 1 sdm\nWortel parut 1 sdm\nMinyak 1 sdt",
                "1. Kocok telur, campur dengan sayuran.\n2. Dadar dengan api kecil hingga matang.\n3. Potong kecil-kecil.",
                'Energi ±110 kkal, protein 7 g, lemak 8 g'],
        ];

        foreach ($menu as [$nama, $min, $max, $bahan, $cara, $gizi]) {
            MenuMpasi::firstOrCreate(
                ['nama_menu' => $nama],
                [
                    'usia_min_bulan' => $min,
                    'usia_max_bulan' => $max,
                    'bahan' => $bahan,
                    'cara_pembuatan' => $cara,
                    'kandungan_gizi' => $gizi,
                ]
            );
        }
    }
}
