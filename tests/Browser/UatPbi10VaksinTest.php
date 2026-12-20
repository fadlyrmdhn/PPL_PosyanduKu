<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\UnitPosyandu;
use App\Models\Vaksin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-10 Master Vaksin.
 * Hanya Kader yang mengelola data master vaksin; Admin dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P10-xx).
 */
#[Group('uat')]
#[Group('uat-pbi10')]
class UatPbi10VaksinTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu master vaksin dasar. */
    private function vaksin(array $ubah = []): Vaksin
    {
        return Vaksin::create($ubah + [
            'nama_vaksin' => 'BCG UAT',
            'usia_pemberian_bulan' => 1,
            'dosis_ke' => 1,
            'jumlah_dosis' => '0,05 ml',
            'keterangan' => 'Vaksin dasar tuberkulosis.',
        ]);
    }

    /** UAT-P10-01 */
    public function test_uat_p10_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $vaksin = $this->vaksin();

        $this->browse(function (Browser $browser) use ($vaksin) {
            foreach (['/vaksin', '/vaksin/create', "/vaksin/{$vaksin->id}", "/vaksin/{$vaksin->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P10-02 */
    public function test_uat_p10_02_admin_dan_orang_tua_ditolak_mengakses_master_vaksin(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $vaksin = $this->vaksin();

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $vaksin) {
            foreach ([[$browserAdmin, $admin], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('.sidebar a[href$="/vaksin"]');

                $this->assertDitolak($browser, '/vaksin');
                $this->assertDitolak($browser, '/vaksin/create');
                $this->assertDitolak($browser, "/vaksin/{$vaksin->id}");
                $this->assertDitolak($browser, "/vaksin/{$vaksin->id}/edit");
            }
        });
    }

    /** UAT-P10-03 */
    public function test_uat_p10_03_kader_membuka_daftar_dan_detail_master_vaksin(): void
    {
        $kader = $this->akun('kader');
        $vaksin = $this->vaksin(['nama_vaksin' => 'Polio 1 UAT', 'usia_pemberian_bulan' => 1, 'dosis_ke' => 1]);

        $this->browse(function (Browser $browser) use ($kader, $vaksin) {
            $this->masuk($browser, $kader)
                ->assertSeeIn('.sidebar', 'KESEHATAN BALITA')
                ->click('.sidebar a[href$="/vaksin"]')
                ->waitForLocation('/vaksin')
                ->assertSee('Master Vaksin')
                ->assertSee('Polio 1 UAT')
                ->assertSee('1 bulan')
                ->visit("/vaksin/{$vaksin->id}")
                ->assertSee('Detail Vaksin')
                ->assertSee('Polio 1 UAT')
                ->assertSee('0,05 ml');
        });
    }

    /** UAT-P10-04 */
    public function test_uat_p10_04_kader_menambah_mengubah_dan_menghapus_vaksin(): void
    {
        $kader = $this->akun('kader');

        $this->browse(function (Browser $browser) use ($kader) {
            $this->masuk($browser, $kader)
                ->visit('/vaksin')
                ->clickLink('Tambah Vaksin')
                ->waitForLocation('/vaksin/create')
                ->waitFor('input[name="nama_vaksin"]')
                ->type('nama_vaksin', 'DPT-HB-Hib 1 UAT')
                ->type('usia_pemberian_bulan', '2')
                ->type('dosis_ke', '1')
                ->type('jumlah_dosis', '0,5 ml')
                ->type('keterangan', 'Imunisasi dasar usia 2 bulan.')
                ->press('Simpan')
                ->waitForText('Data vaksin berhasil ditambahkan.')
                ->assertPathIs('/vaksin')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('DPT-HB-Hib 1 UAT')->assertSee('2 bulan');
                });

            $dibuat = Vaksin::where('nama_vaksin', 'DPT-HB-Hib 1 UAT')->firstOrFail();

            $browser->click("a[href$=\"/vaksin/{$dibuat->id}/edit\"]")
                ->waitForLocation("/vaksin/{$dibuat->id}/edit")
                ->waitFor('input[name="nama_vaksin"]')
                ->type('nama_vaksin', 'DPT-HB-Hib 2 UAT')
                ->type('usia_pemberian_bulan', '3')
                ->type('dosis_ke', '2')
                ->press('Perbarui')
                ->waitForText('Data vaksin berhasil diperbarui.')
                ->assertPathIs('/vaksin')
                ->assertSee('DPT-HB-Hib 2 UAT')
                ->assertSee('3 bulan');

            $segar = $dibuat->fresh();
            $this->assertSame('DPT-HB-Hib 2 UAT', $segar->nama_vaksin);
            $this->assertSame(3, $segar->usia_pemberian_bulan);
            $this->assertSame(2, $segar->dosis_ke);

            $browser->click("form[action$=\"/vaksin/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus vaksin DPT-HB-Hib 2 UAT?')
                ->dismissDialog()
                ->assertSee('DPT-HB-Hib 2 UAT')
                ->click("form[action$=\"/vaksin/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus vaksin DPT-HB-Hib 2 UAT?')
                ->acceptDialog()
                ->waitForText('Data vaksin berhasil dihapus.')
                ->assertDontSee('DPT-HB-Hib 2 UAT');
        });

        $this->assertSame(0, Vaksin::count());
    }

    /** UAT-P10-05 */
    public function test_uat_p10_05_vaksin_yang_sudah_dipakai_imunisasi_tidak_dapat_dihapus(): void
    {
        $kader = $this->akun('kader');
        $vaksin = $this->vaksin(['nama_vaksin' => 'Campak Terpakai UAT']);
        $unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati UAT',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
        $balita = Balita::create([
            'id_unit' => $unit->id,
            'nama' => 'Balita Vaksin UAT',
            'nik' => '3273010101240010',
            'tanggal_lahir' => '2024-01-01',
            'jenis_kelamin' => 'L',
        ]);
        Imunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_pemberian' => now()->subDay()->toDateString(),
            'dosis_ke' => 1,
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $vaksin) {
            $this->masuk($browser, $kader)
                ->visit('/vaksin')
                ->click("form[action$=\"/vaksin/{$vaksin->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus vaksin Campak Terpakai UAT?')
                ->acceptDialog()
                ->waitForText('Vaksin tidak dapat dihapus karena sudah dipakai dalam catatan imunisasi.')
                ->assertSee('Campak Terpakai UAT');
        });

        $this->assertDatabaseHas('vaksin', ['id' => $vaksin->id]);
    }

    /** UAT-P10-06 */
    public function test_uat_p10_06_form_menolak_input_kosong_nilai_negatif_dan_nama_duplikat(): void
    {
        $kader = $this->akun('kader');
        $sudahAda = $this->vaksin(['nama_vaksin' => 'Hepatitis B UAT']);

        $this->browse(function (Browser $browser) use ($kader, $sudahAda) {
            $this->masuk($browser, $kader)
                ->visit('/vaksin/create')
                ->waitFor('input[name="nama_vaksin"]')
                ->press('Simpan')
                ->waitForText('Nama vaksin wajib diisi.')
                ->assertSee('Usia pemberian wajib diisi.')
                ->assertSee('Dosis ke- wajib diisi.')
                ->assertPathIs('/vaksin/create');

            $browser->type('nama_vaksin', $sudahAda->nama_vaksin)
                ->type('usia_pemberian_bulan', '-1')
                ->type('dosis_ke', '0');
            $browser->script('document.querySelector(\'form[action$="/vaksin"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Nama vaksin sudah terdaftar.')
                ->assertSee('Usia pemberian tidak boleh negatif.')
                ->assertSee('Dosis ke- minimal 1.')
                ->assertPathIs('/vaksin/create');
        });

        $this->assertSame(1, Vaksin::count());
    }
}
