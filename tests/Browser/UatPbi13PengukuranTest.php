<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Pengukuran;
use App\Models\StandarAntropometri;
use App\Models\UnitPosyandu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-13 Pengukuran Pertumbuhan & Status Gizi (FR-15).
 * Kader dan Admin dapat mengakses pengukuran dan perhitungan status gizi WHO 2006; Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P13-xx).
 */
#[Group('uat')]
#[Group('uat-pbi13')]
class UatPbi13PengukuranTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu dasar. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Melati UAT',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    /** Membuat satu balita dasar (usia 12 bulan). */
    private function balita(UnitPosyandu $unit, array $ubah = []): Balita
    {
        return Balita::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Balita Ukur UAT',
            'nik' => '3273010101240013',
            'tanggal_lahir' => now()->subMonths(12)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
    }

    /** Menyiapkan data referensi WHO 2006 minimal untuk BB/U, TB/U, dan BB/TB. */
    private function standarWho(string $jk = 'L'): void
    {
        StandarAntropometri::create([
            'indikator' => 'bb_u',
            'jenis_kelamin' => $jk,
            'acuan' => 12.0,
            'median' => 9.600,
            'min_1sd' => 8.600,
            'min_2sd' => 7.700,
            'min_3sd' => 6.900,
            'plus_1sd' => 10.800,
            'plus_2sd' => 12.000,
            'plus_3sd' => 13.300,
        ]);

        StandarAntropometri::create([
            'indikator' => 'tb_u',
            'jenis_kelamin' => $jk,
            'acuan' => 12.0,
            'median' => 75.700,
            'min_1sd' => 73.400,
            'min_2sd' => 71.000,
            'min_3sd' => 68.600,
            'plus_1sd' => 78.100,
            'plus_2sd' => 80.500,
            'plus_3sd' => 82.900,
        ]);

        StandarAntropometri::create([
            'indikator' => 'bb_tb',
            'jenis_kelamin' => $jk,
            'acuan' => 75.0,
            'median' => 9.500,
            'min_1sd' => 8.700,
            'min_2sd' => 8.000,
            'min_3sd' => 7.400,
            'plus_1sd' => 10.300,
            'plus_2sd' => 11.300,
            'plus_3sd' => 12.300,
        ]);
    }

    /** UAT-P13-01 */
    public function test_uat_p13_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $pengukuran = Pengukuran::create([
            'id_balita' => $balita->id,
            'tanggal_ukur' => now()->toDateString(),
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.0,
            'cara_ukur' => 'terlentang',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($pengukuran) {
            foreach ([
                '/pengukuran',
                '/pengukuran/create',
                "/pengukuran/{$pengukuran->id}",
                "/pengukuran/{$pengukuran->id}/edit",
            ] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P13-02 */
    public function test_uat_p13_02_orang_tua_ditolak_mengakses_pengukuran(): void
    {
        $ortu = $this->akun('orang_tua');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $pengukuran = Pengukuran::create([
            'id_balita' => $balita->id,
            'tanggal_ukur' => now()->toDateString(),
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.0,
            'cara_ukur' => 'terlentang',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($ortu, $pengukuran) {
            $this->masuk($browser, $ortu)
                ->assertMissing('.sidebar a[href$="/pengukuran"]');

            $this->assertDitolak($browser, '/pengukuran');
            $this->assertDitolak($browser, '/pengukuran/create');
            $this->assertDitolak($browser, "/pengukuran/{$pengukuran->id}");
            $this->assertDitolak($browser, "/pengukuran/{$pengukuran->id}/edit");
        });
    }

    /** UAT-P13-03 */
    public function test_uat_p13_03_kader_dan_admin_memilih_balita_dan_melihat_riwayat(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader) use ($admin, $kader, $balita) {
            foreach ([[$browserAdmin, $admin], [$browserKader, $kader]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertSeeIn('.sidebar', 'PERTUMBUHAN BALITA')
                    ->click('.sidebar a[href$="/pengukuran"]')
                    ->waitForLocation('/pengukuran')
                    ->assertSee('Pilih balita terlebih dahulu')
                    ->select('#balitaSelect', (string) $balita->id);
                $this->tungguQuery($browser, "balita_id={$balita->id}")
                    ->assertSee($balita->nama)
                    ->assertSee('Belum ada riwayat pengukuran untuk balita ini.');
            }
        });
    }

    /** UAT-P13-04 */
    public function test_uat_p13_04_kader_mencatat_pengukuran_dan_menghitung_status_gizi_otomatis(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $this->standarWho('L');
        $tglUkur = now()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $tglUkur) {
            $this->masuk($browser, $kader)
                ->visit("/pengukuran?balita_id={$balita->id}")
                ->clickLink('Catat Pengukuran Baru')
                ->waitForLocation('/pengukuran/create')
                ->assertQueryStringHas('balita_id', (string) $balita->id)
                ->waitFor('input[name="berat_badan"]');
            $this->isiTanggal($browser, 'tanggal_ukur', $tglUkur);
            $browser->type('berat_badan', '9.6')
                ->type('tinggi_badan', '75.7')
                ->select('cara_ukur', 'terlentang')
                ->type('lingkar_kepala', '46.0')
                ->type('lila', '14.5')
                ->press('Simpan & Hitung Status Gizi')
                ->waitForText('Pengukuran berhasil disimpan dan status gizi telah dihitung.');

            $dibuat = Pengukuran::where('id_balita', $balita->id)->firstOrFail();

            $browser->assertPathIs("/pengukuran/{$dibuat->id}")
                ->assertSee('Detail Pengukuran')
                ->assertSee('Status Gizi Otomatis (WHO 2006)')
                ->assertSee('Normal')
                ->assertSee('12 bulan');
        });

        $pengukuran = Pengukuran::where('id_balita', $balita->id)->firstOrFail();
        $this->assertDatabaseHas('pengukuran', [
            'id' => $pengukuran->id,
            'usia_bulan' => 12,
            'cara_ukur' => 'terlentang',
        ]);
        $this->assertDatabaseHas('status_gizi', [
            'id_pengukuran' => $pengukuran->id,
            'kategori_bb_u' => 'Normal',
            'kategori_tb_u' => 'Normal',
            'kategori_bb_tb' => 'Normal',
        ]);
    }

    /** UAT-P13-05 */
    public function test_uat_p13_05_kader_mengubah_dan_menghapus_pengukuran_beserta_cascade_status_gizi(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $this->standarWho('L');

        $pengukuran = Pengukuran::create([
            'id_balita' => $balita->id,
            'tanggal_ukur' => now()->toDateString(),
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.7,
            'cara_ukur' => 'terlentang',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $balita, $pengukuran) {
            $this->masuk($browser, $kader)
                ->visit("/pengukuran/{$pengukuran->id}/edit")
                ->waitFor('input[name="berat_badan"]')
                ->type('berat_badan', '6.0')
                ->press('Simpan & Hitung Ulang Status Gizi')
                ->waitForText('Pengukuran diperbarui dan status gizi dihitung ulang.')
                ->assertPathIs("/pengukuran/{$pengukuran->id}")
                ->assertSee('Buruk');

            $this->assertSame('Buruk', $pengukuran->fresh()->statusGizi->kategori_bb_u);

            $browser->visit("/pengukuran?balita_id={$balita->id}")
                ->click("form[action$=\"/pengukuran/{$pengukuran->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data pengukuran ini?')
                ->acceptDialog()
                ->waitForText('Data pengukuran berhasil dihapus.')
                ->assertSee('Belum ada riwayat pengukuran untuk balita ini.');
        });

        $this->assertDatabaseMissing('pengukuran', ['id' => $pengukuran->id]);
        $this->assertDatabaseMissing('status_gizi', ['id_pengukuran' => $pengukuran->id]);
    }

    /** UAT-P13-06 */
    public function test_uat_p13_06_form_pengukuran_menolak_input_kosong_nol_dan_tanggal_tidak_valid(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $sebelumLahir = $balita->tanggal_lahir->copy()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $sebelumLahir) {
            $this->masuk($browser, $kader)
                ->visit('/pengukuran/create')
                ->waitFor('select[name="id_balita"]');

            $browser->script('document.querySelector(\'form[action$="/pengukuran"]\').noValidate = true;');
            $browser->press('Simpan & Hitung Status Gizi')
                ->waitForText('Balita wajib dipilih.')
                ->assertSee('Tanggal ukur wajib diisi.')
                ->assertSee('Berat badan wajib diisi.')
                ->assertSee('Tinggi badan wajib diisi.')
                ->assertSee('Cara ukur wajib dipilih.');

            $browser->select('id_balita', (string) $balita->id);
            $this->isiTanggal($browser, 'tanggal_ukur', $sebelumLahir);
            $browser->type('berat_badan', '0')
                ->type('tinggi_badan', '0')
                ->select('cara_ukur', 'terlentang');
            $browser->script('document.querySelector(\'form[action$="/pengukuran"]\').noValidate = true;');
            $browser->press('Simpan & Hitung Status Gizi')
                ->waitForText('Tanggal ukur tidak boleh sebelum tanggal lahir balita.')
                ->assertSee('Berat badan harus lebih dari 0.')
                ->assertSee('Tinggi badan harus lebih dari 0.');
        });

        $this->assertSame(0, Pengukuran::count());
    }
}
