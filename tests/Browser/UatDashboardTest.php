<?php

namespace Tests\Browser;

use App\Models\ArtikelEdukasi;
use App\Models\Balita;
use App\Models\IbuHamil;
use App\Models\JadwalImunisasi;
use App\Models\JadwalKegiatan;
use App\Models\OrangTua;
use App\Models\PemeriksaanKehamilan;
use App\Models\Pengumuman;
use App\Models\StokVitaminObat;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT Dashboard Lintas Peran (POSYANDUKU-21).
 * Route beranda aktual di repository: /beranda/admin, /beranda/kader, dan /beranda/orang-tua (serta /).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-DB-xx).
 */
#[Group('uat')]
#[Group('uat-dashboard')]
class UatDashboardTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu untuk fixture dashboard. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Melati UAT',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    /** Membuat satu data balita untuk fixture KPI & anak orang tua. */
    private function balita(UnitPosyandu $unit, array $ubah = []): Balita
    {
        return Balita::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Balita Dashboard UAT',
            'nik' => '3273010101240077',
            'tanggal_lahir' => '2024-03-01',
            'jenis_kelamin' => 'L',
        ]);
    }

    /** UAT-DB-01 */
    public function test_uat_db_01_tamu_dialihkan_ke_halaman_login_saat_mengakses_beranda(): void
    {
        $this->browse(function (Browser $browser) {
            foreach (['/', '/beranda/admin', '/beranda/kader', '/beranda/orang-tua'] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-DB-02 */
    public function test_uat_db_02_dashboard_admin_menampilkan_metrik_interaksi_filter_dan_navigasi(): void
    {
        $admin = $this->akun('admin');
        $unitMelati = $this->unit(['nama_pos' => 'Posyandu Melati UAT', 'rw_dusun' => 'RW 01']);
        $unitAnggrek = $this->unit(['nama_pos' => 'Posyandu Anggrek UAT', 'rw_dusun' => 'RW 02']);
        $this->balita($unitMelati);
        StokVitaminObat::factory()->create([
            'nama' => 'Vitamin A Kritis UAT',
            'jumlah' => 2,
            'stok_minimum' => 10,
            'tanggal_kedaluwarsa' => StokVitaminObat::hariIni()->addYear()->toDateString(),
        ]);
        Pengumuman::factory()->create(['id_user' => $admin->id, 'judul' => 'Pengumuman Admin Dashboard UAT']);
        ArtikelEdukasi::factory()->create(['id_user' => $admin->id, 'judul' => 'Artikel Admin Dashboard UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->assertPathIs('/beranda/admin')
                ->assertSee('Beranda Admin')
                ->assertSee('Tren Pelayanan 6 Bulan Terakhir')
                ->assertSee('Ringkasan & Kelengkapan Data per Unit Posyandu')
                ->assertSee('Peringatan Stok')
                ->assertSee('Stok menipis')
                ->assertSee('Kelola stok')
                ->assertSee('Pengumuman Admin Dashboard UAT')
                ->assertSee('Artikel Admin Dashboard UAT')
                ->assertSeeIn('@stat-total-balita', '1')
                ->assertSeeIn('@stat-perlu-perhatian', '1')
                ->click('[data-period="3"]')
                ->assertPresent('.pk-chart-col.d-none')
                ->click('[data-period="6"]')
                ->assertMissing('.pk-chart-col.d-none')
                ->with('@table-recent-activities', function (Browser $tabel) {
                    $tabel->assertSee('Posyandu Melati UAT')->assertSee('Posyandu Anggrek UAT');
                })
                ->type('#pkUnitSearch', 'Melati')
                ->assertSeeIn('@table-recent-activities', 'Posyandu Melati UAT')
                ->assertDontSeeIn('@table-recent-activities', 'Posyandu Anggrek UAT')
                ->clickLink('Kelola Unit')
                ->waitForLocation('/unit-posyandu')
                ->assertSee('Unit Posyandu')
                ->visit('/beranda/admin')
                ->click('@stat-total-balita')
                ->waitForLocation('/balita')
                ->assertSee('Data Balita');
        });
    }

    /** UAT-DB-03 */
    public function test_uat_db_03_dashboard_kader_menampilkan_aktivitas_filter_jadwal_dan_navigasi(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit(['nama_pos' => 'Posyandu Teratai UAT']);
        $this->balita($unit);
        $ibuRisiko = IbuHamil::factory()->create(['id_unit' => $unit->id, 'nama' => 'Ibu Risiko Tinggi UAT']);
        $ibuNormal = IbuHamil::factory()->create(['id_unit' => $unit->id, 'nama' => 'Ibu Terpantau UAT']);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibuRisiko->id,
            'id_user' => $kader->id,
            'tanggal_periksa' => now()->toDateString(),
            'tekanan_darah' => '150/95',
            'berat_badan' => 60,
        ]);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibuNormal->id,
            'id_user' => $kader->id,
            'tanggal_periksa' => now()->toDateString(),
            'tekanan_darah' => '110/70',
            'berat_badan' => 56,
        ]);
        JadwalKegiatan::create([
            'id_unit' => $unit->id,
            'nama_kegiatan' => 'Penimbangan Rutin UAT',
            'jenis_kegiatan' => 'penimbangan',
            'tanggal' => now()->addDays(3)->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '11:00',
        ]);

        $this->browse(function (Browser $browser) use ($kader) {
            $this->masuk($browser, $kader)
                ->assertPathIs('/beranda/kader')
                ->assertSee('Beranda Kader')
                ->assertSeeIn('@stat-total-bumil', '2')
                ->assertSeeIn('@stat-pemeriksaan-bulan-ini', '2')
                ->assertSeeIn('@stat-perlu-perhatian', '1')
                ->assertSee('Jadwal Posyandu Terdekat')
                ->assertSee('Penimbangan Rutin UAT')
                ->with('@table-recent-activities', function (Browser $tabel) {
                    $tabel->assertSee('Ibu Risiko Tinggi UAT')
                        ->assertSee('Risiko Tinggi')
                        ->assertSee('Ibu Terpantau UAT');
                })
                ->click('label[for="pkPriorityOnly"]')
                ->assertSeeIn('@table-recent-activities', 'Ibu Risiko Tinggi UAT')
                ->assertDontSeeIn('@table-recent-activities', 'Ibu Terpantau UAT')
                ->click('label[for="pkPriorityOnly"]')
                ->type('#pkActivitySearch', 'Terpantau')
                ->assertSeeIn('@table-recent-activities', 'Ibu Terpantau UAT')
                ->assertDontSeeIn('@table-recent-activities', 'Ibu Risiko Tinggi UAT')
                ->click('@btn-tambah-bumil')
                ->waitForLocation('/ibu-hamil/create')
                ->assertSee('Tambah Ibu Hamil')
                ->visit('/beranda/kader')
                ->click('@btn-tambah-balita')
                ->waitForLocation('/balita/create')
                ->assertSee('Tambah Balita');
        });
    }

    /** UAT-DB-04 */
    public function test_uat_db_04_dashboard_orang_tua_menampilkan_anak_jadwal_imunisasi_dan_bacaan(): void
    {
        $ortuUser = $this->akun('orang_tua');
        $unit = $this->unit();
        $balita = $this->balita($unit, ['nama' => 'Adik Bima UAT']);
        $profil = OrangTua::create([
            'id_user' => $ortuUser->id,
            'nama' => $ortuUser->nama,
            'nik' => '3273014402900010',
            'hubungan' => 'ibu',
        ]);
        $profil->balita()->attach($balita->id);

        $vaksin = Vaksin::create([
            'nama_vaksin' => 'Campak MR UAT',
            'usia_pemberian_bulan' => 9,
            'dosis_ke' => 1,
        ]);
        JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_jadwal' => now()->addDays(5)->toDateString(),
            'status' => 'terjadwal',
        ]);
        Pengumuman::factory()->create(['judul' => 'Posyandu Pekan Ini UAT']);
        ArtikelEdukasi::factory()->create(['judul' => 'Nutrisi Anak UAT']);

        $this->browse(function (Browser $browser) use ($ortuUser, $balita) {
            $this->masuk($browser, $ortuUser)
                ->assertPathIs('/beranda/orang-tua')
                ->assertSee('Beranda Orang Tua')
                ->assertSee('Anak Terhubung')
                ->assertSee('Jadwal Terdekat')
                ->assertSee('Ringkasan Anak & Jadwal Imunisasi')
                ->assertSee('Adik Bima UAT')
                ->assertSee('Campak MR UAT')
                ->assertSee('Posyandu Pekan Ini UAT')
                ->assertSee('Nutrisi Anak UAT')
                ->click("a[href$=\"/anak/{$balita->id}/imunisasi\"]")
                ->waitForLocation("/anak/{$balita->id}/imunisasi")
                ->visit('/beranda/orang-tua')
                ->click('a.btn[href$="/artikel-edukasi"]')
                ->waitForLocation('/artikel-edukasi')
                ->assertSee('Nutrisi Anak UAT');
        });
    }

    /** UAT-DB-05 */
    public function test_uat_db_05_otorisasi_lintas_peran_dan_logout_berfungsi(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');

        $this->browse(function (Browser $browserAdmin, Browser $browserKader, Browser $browserOrtu) use ($admin, $kader, $ortu) {
            $this->masuk($browserAdmin, $admin);
            $this->assertDitolak($browserAdmin, '/beranda/kader');
            $this->assertDitolak($browserAdmin, '/beranda/orang-tua');
            $browserAdmin->visit('/beranda/admin');
            $this->keluar($browserAdmin)->assertSee('Selamat datang');

            $this->masuk($browserKader, $kader);
            $this->assertDitolak($browserKader, '/beranda/admin');
            $this->assertDitolak($browserKader, '/beranda/orang-tua');

            $this->masuk($browserOrtu, $ortu);
            $this->assertDitolak($browserOrtu, '/beranda/admin');
            $this->assertDitolak($browserOrtu, '/beranda/kader');
        });
    }
}
