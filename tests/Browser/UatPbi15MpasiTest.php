<?php

namespace Tests\Browser;

use App\Models\MenuMpasi;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-15 Menu MPASI (FR-17).
 * Hanya Admin yang mengelola daftar resep Menu MPASI; Kader dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P15-xx).
 */
#[Group('uat')]
#[Group('uat-pbi15')]
class UatPbi15MpasiTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu resep menu MPASI dasar. */
    private function menu(array $ubah = []): MenuMpasi
    {
        return MenuMpasi::create($ubah + [
            'nama_menu' => 'Bubur Hati Ayam Bayam UAT',
            'usia_min_bulan' => 6,
            'usia_max_bulan' => 8,
            'bahan' => 'Beras 30 g, hati ayam 30 g, bayam 15 g.',
            'cara_pembuatan' => 'Rebus seluruh bahan lalu saring hingga halus.',
            'kandungan_gizi' => 'Energi 160 kkal, Protein 7 g.',
        ]);
    }

    /** UAT-P15-01 */
    public function test_uat_p15_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $menu = $this->menu();

        $this->browse(function (Browser $browser) use ($menu) {
            foreach (['/menu-mpasi', '/menu-mpasi/create', "/menu-mpasi/{$menu->id}", "/menu-mpasi/{$menu->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P15-02 */
    public function test_uat_p15_02_kader_dan_orang_tua_ditolak_mengakses_menu_mpasi(): void
    {
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');
        $menu = $this->menu();

        $this->browse(function (Browser $browserKader, Browser $browserOrtu) use ($kader, $ortu, $menu) {
            foreach ([[$browserKader, $kader], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('.sidebar a[href$="/menu-mpasi"]');

                $this->assertDitolak($browser, '/menu-mpasi');
                $this->assertDitolak($browser, '/menu-mpasi/create');
                $this->assertDitolak($browser, "/menu-mpasi/{$menu->id}");
                $this->assertDitolak($browser, "/menu-mpasi/{$menu->id}/edit");
            }
        });
    }

    /** UAT-P15-03 */
    public function test_uat_p15_03_admin_membuka_daftar_menyaring_rentang_usia_dan_melihat_detail(): void
    {
        $admin = $this->akun('admin');
        $menu6_8 = $this->menu(['nama_menu' => 'Puree Alpukat Pisang UAT', 'usia_min_bulan' => 6, 'usia_max_bulan' => 8]);
        $this->menu(['nama_menu' => 'Nasi Tim Ikan Salmon UAT', 'usia_min_bulan' => 9, 'usia_max_bulan' => 11]);

        $this->browse(function (Browser $browser) use ($admin, $menu6_8) {
            $this->masuk($browser, $admin)
                ->click('.sidebar a[href$="/menu-mpasi"]')
                ->waitForLocation('/menu-mpasi')
                ->assertSee('Menu MPASI')
                ->assertSee('Puree Alpukat Pisang UAT')
                ->assertSee('Nasi Tim Ikan Salmon UAT')
                ->clickLink('9–11 bulan');
            $this->tungguQuery($browser, 'rentang=9-11')
                ->assertSee('Nasi Tim Ikan Salmon UAT')
                ->assertDontSee('Puree Alpukat Pisang UAT')
                ->clickLink('12–23 bulan');
            $this->tungguQuery($browser, 'rentang=12-23')
                ->assertSee('Belum ada menu MPASI untuk rentang usia ini.')
                ->clickLink('6–8 bulan');
            $this->tungguQuery($browser, 'rentang=6-8')
                ->assertSee('Puree Alpukat Pisang UAT')
                ->click("a[href$=\"/menu-mpasi/{$menu6_8->id}\"]")
                ->waitForLocation("/menu-mpasi/{$menu6_8->id}")
                ->assertSee('Puree Alpukat Pisang UAT')
                ->assertSee('6–8 bulan')
                ->assertSee('Kandungan Gizi');
        });
    }

    /** UAT-P15-04 */
    public function test_uat_p15_04_admin_menambah_mengubah_dan_menghapus_menu_mpasi(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/menu-mpasi')
                ->clickLink('Tambah Menu')
                ->waitForLocation('/menu-mpasi/create')
                ->waitFor('input[name="nama_menu"]')
                ->type('nama_menu', 'Nasi Lembek Telur Puyuh UAT')
                ->type('usia_min_bulan', '12')
                ->type('usia_max_bulan', '23')
                ->type('bahan', 'Nasi 60 g, telur puyuh 2 butir, wortel 20 g.')
                ->type('cara_pembuatan', 'Kukus wortel dan orak-arik telur bersama nasi.')
                ->type('kandungan_gizi', 'Energi 210 kkal, Protein 9 g.')
                ->press('Simpan')
                ->waitForText('Menu MPASI berhasil ditambahkan.')
                ->assertPathIs('/menu-mpasi')
                ->assertSee('Nasi Lembek Telur Puyuh UAT')
                ->assertSee('12–23 bulan');

            $dibuat = MenuMpasi::where('nama_menu', 'Nasi Lembek Telur Puyuh UAT')->firstOrFail();

            $browser->click("a[href$=\"/menu-mpasi/{$dibuat->id}/edit\"]")
                ->waitForLocation("/menu-mpasi/{$dibuat->id}/edit")
                ->waitFor('input[name="nama_menu"]')
                ->type('nama_menu', 'Nasi Tim Telur Puyuh UAT')
                ->type('usia_min_bulan', '9')
                ->type('usia_max_bulan', '11')
                ->press('Simpan Perubahan')
                ->waitForText('Menu MPASI berhasil diperbarui.')
                ->assertPathIs("/menu-mpasi/{$dibuat->id}")
                ->assertSee('Nasi Tim Telur Puyuh UAT')
                ->assertSee('9–11 bulan');

            $segar = $dibuat->fresh();
            $this->assertSame('Nasi Tim Telur Puyuh UAT', $segar->nama_menu);
            $this->assertSame(9, (int) $segar->usia_min_bulan);
            $this->assertSame(11, (int) $segar->usia_max_bulan);

            $browser->visit('/menu-mpasi')
                ->click("form[action$=\"/menu-mpasi/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus menu ini?')
                ->dismissDialog()
                ->assertSee('Nasi Tim Telur Puyuh UAT')
                ->click("form[action$=\"/menu-mpasi/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus menu ini?')
                ->acceptDialog()
                ->waitForText('Menu MPASI berhasil dihapus.')
                ->assertDontSee('Nasi Tim Telur Puyuh UAT');
        });

        $this->assertSame(0, MenuMpasi::count());
    }

    /** UAT-P15-05 */
    public function test_uat_p15_05_form_mpasi_menolak_input_kosong_dan_rentang_usia_terbalik(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/menu-mpasi/create')
                ->waitFor('input[name="nama_menu"]');

            $browser->script('document.querySelector(\'form[action$="/menu-mpasi"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Nama menu wajib diisi.')
                ->assertSee('Bahan wajib diisi.')
                ->assertSee('Cara pembuatan wajib diisi.');

            $browser->type('nama_menu', 'Menu Usia Terbalik UAT')
                ->type('usia_min_bulan', '-1')
                ->type('usia_max_bulan', '5')
                ->type('bahan', 'Bahan uji.')
                ->type('cara_pembuatan', 'Cara uji.');
            $browser->script('document.querySelector(\'form[action$="/menu-mpasi"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Usia minimum tidak boleh negatif.');

            $browser->type('usia_min_bulan', '12')
                ->type('usia_max_bulan', '6');
            $browser->script('document.querySelector(\'form[action$="/menu-mpasi"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Usia maksimum harus ≥ usia minimum.')
                ->assertInputValue('nama_menu', 'Menu Usia Terbalik UAT');
        });

        $this->assertSame(0, MenuMpasi::count());
    }
}
