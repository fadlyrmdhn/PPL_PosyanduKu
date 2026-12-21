<?php

namespace App\Services;

use App\Models\ArtikelEdukasi;
use App\Models\Balita;
use App\Models\IbuHamil;
use App\Models\Imunisasi;
use App\Models\JadwalImunisasi;
use App\Models\JadwalKegiatan;
use App\Models\Kader;
use App\Models\Kipi;
use App\Models\LaporanBulanan;
use App\Models\OrangTua;
use App\Models\PemantauanPerkembangan;
use App\Models\PemeriksaanKehamilan;
use App\Models\Pengukuran;
use App\Models\Pengumuman;
use App\Models\StokVitaminObat;
use App\Models\UnitPosyandu;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Agregasi data dashboard lintas-PBI secara aman (tahan terhadap tabel opsional yang belum termigrasi).
 */
class DashboardDataService
{
    public function forAdmin(): array
    {
        $awalBulan = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
        $bulanIni = Carbon::now('Asia/Jakarta')->month;
        $tahunIni = Carbon::now('Asia/Jakarta')->year;

        $totalUnit = $this->safeCount('unit_posyandu', fn () => UnitPosyandu::count());
        $totalBalita = $this->safeCount('balita', fn () => Balita::count());
        $totalBumil = $this->safeCount('ibu_hamil', fn () => IbuHamil::count());
        $totalOrangTua = $this->safeCount('orang_tua', fn () => OrangTua::count());
        $totalKaderAktif = $this->safeCount('kader', fn () => Kader::where('status', 'aktif')->count());

        $pemeriksaanBulanIni = $this->hitungPemeriksaanBulanIni($awalBulan);
        $stokPeringatan = $this->hitungStokPeringatan();
        $kasusRisiko = $this->hitungKasusPerluPerhatian();
        $laporanBulanIni = $this->safeCount(
            'laporan_bulanan',
            fn () => LaporanBulanan::where('bulan', $bulanIni)->where('tahun', $tahunIni)->count()
        );

        return [
            'kpi' => [
                'total_unit' => $totalUnit,
                'total_balita' => $totalBalita,
                'total_bumil' => $totalBumil,
                'total_orang_tua' => $totalOrangTua,
                'total_kader_aktif' => $totalKaderAktif,
                'pemeriksaan_bulan_ini' => $pemeriksaanBulanIni,
                'perlu_perhatian' => $stokPeringatan + $kasusRisiko,
                'laporan_bulan_ini' => $laporanBulanIni,
            ],
            'trenBulanan' => $this->bangunTrenEnamBulan(),
            'unitPerforma' => $this->bangunPerformaUnit($bulanIni, $tahunIni),
        ];
    }

    public function forKader(): array
    {
        $awalBulan = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();

        $totalBalita = $this->safeCount('balita', fn () => Balita::count());
        $totalBumil = $this->safeCount('ibu_hamil', fn () => IbuHamil::count());
        $totalOrangTua = $this->safeCount('orang_tua', fn () => OrangTua::count());
        $pemeriksaanBulanIni = $this->hitungPemeriksaanBulanIni($awalBulan);
        $perluPerhatian = $this->hitungKasusPerluPerhatian();

        return [
            'kpi' => [
                'total_balita' => $totalBalita,
                'total_bumil' => $totalBumil,
                'total_orang_tua' => $totalOrangTua,
                'pemeriksaan_bulan_ini' => $pemeriksaanBulanIni,
                'perlu_perhatian' => $perluPerhatian,
            ],
            'aktivitas' => $this->muatAktivitasTerbaru(),
            'jadwalTerdekat' => $this->muatJadwalTerdekat(),
        ];
    }

    public function forOrangTua(?int $userId): array
    {
        $totalAnak = 0;
        $jadwalTerdekatCount = 0;

        if ($userId && Schema::hasTable('orang_tua') && Schema::hasTable('balita')) {
            try {
                $ortu = OrangTua::where('id_user', $userId)->with('balita')->first();
                if ($ortu) {
                    $totalAnak = $ortu->balita->count();
                    if ($totalAnak > 0 && Schema::hasTable('jadwal_imunisasi')) {
                        $balitaIds = $ortu->balita->pluck('id');
                        $jadwalTerdekatCount = JadwalImunisasi::whereIn('id_balita', $balitaIds)
                            ->where('status', 'terjadwal')
                            ->count();
                    }
                }
            } catch (QueryException) {
                $totalAnak = 0;
                $jadwalTerdekatCount = 0;
            }
        }

        $artikelTersedia = $this->safeCount(
            'artikel_edukasi',
            fn () => ArtikelEdukasi::dipublikasikan()->count()
        );
        $pengumumanTersedia = $this->safeCount(
            'pengumuman',
            fn () => Pengumuman::dipublikasikan()->count()
        );

        return [
            'kpi' => [
                'total_anak' => $totalAnak,
                'jadwal_terdekat' => $jadwalTerdekatCount,
                'artikel_tersedia' => $artikelTersedia,
                'pengumuman_tersedia' => $pengumumanTersedia,
            ],
        ];
    }

    private function hitungPemeriksaanBulanIni(string $awalBulan): int
    {
        $periksaBumil = $this->safeCount(
            'pemeriksaan_kehamilan',
            fn () => PemeriksaanKehamilan::whereDate('tanggal_periksa', '>=', $awalBulan)->count()
        );
        $ukurBalita = $this->safeCount(
            'pengukuran',
            fn () => Pengukuran::whereDate('tanggal_ukur', '>=', $awalBulan)->count()
        );
        $imunisasi = $this->safeCount(
            'imunisasi',
            fn () => Imunisasi::whereDate('tanggal_pemberian', '>=', $awalBulan)->count()
        );

        return $periksaBumil + $ukurBalita + $imunisasi;
    }

    private function hitungStokPeringatan(): int
    {
        if (! class_exists(StokVitaminObat::class) || ! Schema::hasTable('stok_vitamin_obat')) {
            return 0;
        }

        try {
            $ringkasan = StokVitaminObat::ringkasanPeringatan();

            return (int) (($ringkasan['menipis'] ?? 0) + ($ringkasan['kedaluwarsa'] ?? 0));
        } catch (QueryException) {
            return 0;
        }
    }

    private function hitungKasusPerluPerhatian(): int
    {
        $total = 0;

        if (Schema::hasTable('kipi')) {
            try {
                $total += Kipi::whereIn('tingkat_keparahan', ['sedang', 'berat'])->count();
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('pemantauan_perkembangan')) {
            try {
                $total += PemantauanPerkembangan::whereIn('interpretasi', [
                    PemantauanPerkembangan::INTERPRETASI_DIPANTAU,
                    PemantauanPerkembangan::INTERPRETASI_RUJUKAN,
                ])->count();
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('status_gizi')) {
            try {
                $total += \App\Models\StatusGizi::where(function ($q) {
                    $q->where('kategori_bb_u', 'like', '%Buruk%')
                        ->orWhere('kategori_bb_u', 'like', '%Kurang%')
                        ->orWhere('kategori_tb_u', 'like', '%Pendek%')
                        ->orWhere('kategori_bb_tb', 'like', '%Kurus%');
                })->count();
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('pemeriksaan_kehamilan')) {
            try {
                $bumilTerakhir = PemeriksaanKehamilan::query()
                    ->orderByDesc('tanggal_periksa')
                    ->orderByDesc('id')
                    ->limit(30)
                    ->get();

                $total += $bumilTerakhir->filter(fn ($p) => $this->isRisikoTinggiBumil($p->tekanan_darah, (float) $p->berat_badan))
                    ->unique('id_ibu_hamil')
                    ->count();
            } catch (QueryException) {
            }
        }

        return $total;
    }

    private function isRisikoTinggiBumil(?string $tekananDarah, float $beratBadan): bool
    {
        if ($beratBadan > 0 && $beratBadan < 45) {
            return true;
        }

        if (is_string($tekananDarah) && preg_match('/^(\d{2,3})\/(\d{2,3})$/', $tekananDarah, $m)) {
            $sis = (int) $m[1];
            $dia = (int) $m[2];

            return $sis >= 140 || $dia >= 90 || $sis < 90;
        }

        return false;
    }

    private function bangunTrenEnamBulan(): array
    {
        $hasil = [];
        $now = Carbon::now('Asia/Jakarta')->startOfMonth();

        for ($i = 5; $i >= 0; $i--) {
            $bulan = $now->copy()->subMonths($i);
            $awal = $bulan->copy()->startOfMonth()->toDateString();
            $akhir = $bulan->copy()->endOfMonth()->toDateString();

            $pemeriksaan = $this->safeCount(
                'pemeriksaan_kehamilan',
                fn () => PemeriksaanKehamilan::whereBetween('tanggal_periksa', [$awal, $akhir])->count()
            ) + $this->safeCount(
                'pengukuran',
                fn () => Pengukuran::whereBetween('tanggal_ukur', [$awal, $akhir])->count()
            );

            $imunisasi = $this->safeCount(
                'imunisasi',
                fn () => Imunisasi::whereBetween('tanggal_pemberian', [$awal, $akhir])->count()
            );

            $hasil[] = [
                'label' => $bulan->translatedFormat('M Y'),
                'short' => $bulan->translatedFormat('M'),
                'pemeriksaan' => $pemeriksaan,
                'imunisasi' => $imunisasi,
            ];
        }

        $max = max(1, collect($hasil)->flatMap(fn ($row) => [$row['pemeriksaan'], $row['imunisasi']])->max() ?? 1);

        return [
            'items' => $hasil,
            'max' => $max,
        ];
    }

    private function bangunPerformaUnit(int $bulan, int $tahun): Collection
    {
        if (! Schema::hasTable('unit_posyandu')) {
            return collect();
        }

        try {
            $query = UnitPosyandu::query()->orderBy('nama_pos');

            if (Schema::hasTable('balita')) {
                $query->withCount('balita');
            }
            if (Schema::hasTable('kader')) {
                $query->withCount('kader');
            }

            $units = $query->get();

            $bumilPerUnit = collect();
            if (Schema::hasTable('ibu_hamil')) {
                $bumilPerUnit = IbuHamil::selectRaw('id_unit, COUNT(*) as total')
                    ->groupBy('id_unit')
                    ->pluck('total', 'id_unit');
            }

            $laporanUnitIds = collect();
            if (Schema::hasTable('laporan_bulanan')) {
                $laporanUnitIds = LaporanBulanan::where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->pluck('id_unit');
            }

            return $units->map(function (UnitPosyandu $u) use ($bumilPerUnit, $laporanUnitIds) {
                $balitaCount = (int) ($u->balita_count ?? 0);
                $kaderCount = (int) ($u->kader_count ?? 0);
                $bumilCount = (int) ($bumilPerUnit->get($u->id) ?? 0);
                $sudahLapor = $laporanUnitIds->contains($u->id);

                $skor = 0;
                if ($balitaCount > 0) {
                    $skor += 35;
                }
                if ($kaderCount > 0) {
                    $skor += 30;
                }
                if ($bumilCount > 0) {
                    $skor += 15;
                }
                if ($sudahLapor) {
                    $skor += 20;
                }

                return [
                    'unit' => $u,
                    'balita_count' => $balitaCount,
                    'bumil_count' => $bumilCount,
                    'kader_count' => $kaderCount,
                    'sudah_lapor' => $sudahLapor,
                    'skor' => min(100, $skor),
                ];
            });
        } catch (QueryException) {
            return collect();
        }
    }

    private function muatAktivitasTerbaru(): Collection
    {
        $items = collect();

        if (Schema::hasTable('pemeriksaan_kehamilan') && Schema::hasTable('ibu_hamil')) {
            try {
                PemeriksaanKehamilan::with('ibuHamil.unit')
                    ->orderByDesc('tanggal_periksa')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                    ->each(function (PemeriksaanKehamilan $p) use ($items) {
                        $risiko = $this->isRisikoTinggiBumil($p->tekanan_darah, (float) $p->berat_badan);
                        $items->push([
                            'kategori' => 'ibu_hamil',
                            'label_kategori' => 'Ibu Hamil',
                            'judul' => $p->ibuHamil?->nama ?? 'Ibu Hamil',
                            'detail' => "UK {$p->usia_kandungan} mgg · TD {$p->tekanan_darah} mmHg · BB ".number_format((float) $p->berat_badan, 1).' kg',
                            'unit' => $p->ibuHamil?->unit?->nama_pos ?? '-',
                            'tanggal' => $p->tanggal_periksa,
                            'status' => $risiko ? 'Risiko Tinggi' : 'Terpantau',
                            'status_variant' => $risiko ? 'danger' : 'success',
                            'prioritas' => $risiko,
                            'url' => $p->ibuHamil ? route('ibu-hamil.show', $p->ibuHamil) : null,
                        ]);
                    });
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('pengukuran') && Schema::hasTable('balita')) {
            try {
                Pengukuran::with(['balita.unitPosyandu', 'statusGizi'])
                    ->orderByDesc('tanggal_ukur')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                    ->each(function (Pengukuran $pg) use ($items) {
                        $sg = $pg->statusGizi;
                        $kat = $sg?->kategori_bb_u ?? 'Tercatat';
                        $perluPantau = str_contains($kat, 'Kurang') || str_contains($kat, 'Buruk');
                        $items->push([
                            'kategori' => 'balita',
                            'label_kategori' => 'Balita & Anak',
                            'judul' => $pg->balita?->nama ?? 'Balita',
                            'detail' => 'BB '.number_format((float) $pg->berat_badan, 1).' kg · TB '.number_format((float) $pg->tinggi_badan, 1)." cm ({$pg->usia_bulan} bln)",
                            'unit' => $pg->balita?->unitPosyandu?->nama_pos ?? '-',
                            'tanggal' => $pg->tanggal_ukur,
                            'status' => $kat,
                            'status_variant' => $perluPantau ? 'warning' : 'success',
                            'prioritas' => $perluPantau,
                            'url' => route('pengukuran.show', $pg),
                        ]);
                    });
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('kipi') && Schema::hasTable('balita')) {
            try {
                Kipi::with(['balita.unitPosyandu', 'imunisasi.vaksin'])
                    ->orderByDesc('tanggal_kejadian')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get()
                    ->each(function (Kipi $k) use ($items) {
                        $perluPantau = in_array($k->tingkat_keparahan, ['sedang', 'berat'], true);
                        $items->push([
                            'kategori' => 'kipi',
                            'label_kategori' => 'KIPI',
                            'judul' => $k->balita?->nama ?? 'Balita',
                            'detail' => ($k->imunisasi?->vaksin?->nama_vaksin ?? 'Imunisasi')." · {$k->jenis_reaksi}",
                            'unit' => $k->balita?->unitPosyandu?->nama_pos ?? '-',
                            'tanggal' => $k->tanggal_kejadian,
                            'status' => $k->labelKeparahan(),
                            'status_variant' => $k->tingkat_keparahan === 'berat' ? 'danger' : ($k->tingkat_keparahan === 'sedang' ? 'warning' : 'violet'),
                            'prioritas' => $perluPantau,
                            'url' => route('kipi.show', $k),
                        ]);
                    });
            } catch (QueryException) {
            }
        }

        if (Schema::hasTable('pemantauan_perkembangan') && Schema::hasTable('balita')) {
            try {
                PemantauanPerkembangan::with('balita.unitPosyandu')
                    ->orderByDesc('tanggal_kunjungan')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get()
                    ->each(function (PemantauanPerkembangan $pk) use ($items) {
                        $perluPantau = $pk->interpretasi !== PemantauanPerkembangan::INTERPRETASI_SESUAI;
                        $items->push([
                            'kategori' => 'balita',
                            'label_kategori' => 'Balita & Anak',
                            'judul' => $pk->balita?->nama ?? 'Balita',
                            'detail' => "Perkembangan ({$pk->usia_bulan} bln) · {$pk->interpretasi}",
                            'unit' => $pk->balita?->unitPosyandu?->nama_pos ?? '-',
                            'tanggal' => $pk->tanggal_kunjungan,
                            'status' => $pk->interpretasi,
                            'status_variant' => $pk->interpretasi === PemantauanPerkembangan::INTERPRETASI_RUJUKAN ? 'danger' : ($perluPantau ? 'warning' : 'success'),
                            'prioritas' => $perluPantau,
                            'url' => $pk->id_balita ? route('perkembangan.index', ['balita_id' => $pk->id_balita]) : null,
                        ]);
                    });
            } catch (QueryException) {
            }
        }

        return $items
            ->sortByDesc(fn ($row) => $row['tanggal']?->timestamp ?? 0)
            ->values()
            ->take(12);
    }

    private function muatJadwalTerdekat(): Collection
    {
        if (! Schema::hasTable('jadwal_kegiatan')) {
            return collect();
        }

        try {
            return JadwalKegiatan::with('unit')
                ->whereDate('tanggal', '>=', Carbon::now('Asia/Jakarta')->toDateString())
                ->orderBy('tanggal')
                ->limit(4)
                ->get();
        } catch (QueryException) {
            return collect();
        }
    }

    private function safeCount(string $table, callable $callback): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        try {
            return (int) $callback();
        } catch (QueryException) {
            return 0;
        }
    }
}
