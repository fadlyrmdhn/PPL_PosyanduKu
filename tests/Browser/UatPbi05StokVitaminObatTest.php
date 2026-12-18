<?php

namespace Tests\Browser;

use App\Models\StokVitaminObat;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-05 Stok Vitamin dan Obat (FR-07).
 * Hanya Admin yang mengelola stok; Kader dan Orang Tua tidak memiliki akses.
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P5-xx).
 */
#[Group('uat')]
#[Group('uat-pbi5')]
class UatPbi05StokVitaminObatTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu item stok dengan tanggal kedaluwarsa satu tahun ke depan, kecuali diubah. */
    private function stok(array $ubah = []): StokVitaminObat
    {
        return StokVitaminObat::factory()->create($ubah + [
            'nama' => 'Vitamin UAT',
            'jenis' => 'vitamin',
            'jumlah' => 100,
            'satuan' => 'kapsul',
            'stok_minimum' => 10,
            'tanggal_kedaluwarsa' => StokVitaminObat::hariIni()->addYear()->toDateString(),
        ]);
    }

    /** UAT-P5-01 */
    public function test_uat_p5_01_admin_membuka_halaman_stok_lewat_menu(): void
    {
        $admin = $this->akun('admin');
        $this->stok(['nama' => 'Vitamin A Biru UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->click('a[href$="/stok-vitamin-obat"]')
                ->waitForLocation('/stok-vitamin-obat')
                ->assertSee('Stok Vitamin dan Obat')
                ->assertSee('Vitamin A Biru UAT')
                ->assertSee('Stok menipis')
                ->assertSee('Sudah kedaluwarsa')
                ->assertSee('Tambah Stok');
        });
    }

    /** UAT-P5-02 */
    public function test_uat_p5_02_admin_menambah_stok_baru(): void
    {
        $admin = $this->akun('admin');
        $kedaluwarsa = StokVitaminObat::hariIni()->addYear()->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $kedaluwarsa) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->clickLink('Tambah Stok')
                ->waitForLocation('/stok-vitamin-obat/create')
                ->type('nama', 'Tablet Tambah Darah UAT')
                ->select('jenis', 'obat')
                ->type('satuan', 'tablet')
                ->type('jumlah', '200')
                ->type('stok_minimum', '30');
            $this->isiTanggal($browser, 'tanggal_kedaluwarsa', $kedaluwarsa);
            $browser->press('Simpan')
                ->waitForText('Data stok berhasil ditambahkan.')
                ->assertPathIs('/stok-vitamin-obat')
                ->assertSee('Tablet Tambah Darah UAT')
                ->assertSee('200 tablet');
        });

        $this->assertTrue(StokVitaminObat::where('nama', 'Tablet Tambah Darah UAT')->where('jumlah', 200)->exists());
    }

    /** UAT-P5-03 */
    public function test_uat_p5_03_form_menolak_data_yang_belum_lengkap(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat/create')
                ->press('Simpan')
                ->waitForText('Nama vitamin/obat wajib diisi.')
                ->assertSee('Jenis wajib dipilih.')
                ->assertSee('Satuan wajib diisi.')
                ->assertSee('Tanggal kedaluwarsa wajib diisi.')
                ->assertPathIs('/stok-vitamin-obat/create');
        });

        $this->assertSame(0, StokVitaminObat::count());
    }

    /** UAT-P5-04 */
    public function test_uat_p5_04_admin_mengubah_data_stok(): void
    {
        $admin = $this->akun('admin');
        $stok = $this->stok(['nama' => 'Zinc Sirup UAT']);

        $this->browse(function (Browser $browser) use ($admin, $stok) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->click('a[title="Ubah"]')
                ->waitForLocation("/stok-vitamin-obat/{$stok->id}/edit")
                ->type('nama', 'Zinc Sirup Diperbarui UAT')
                ->press('Perbarui')
                ->waitForText('Data stok berhasil diperbarui.')
                ->assertSee('Zinc Sirup Diperbarui UAT')
                ->assertDontSee('Zinc Sirup UAT');
        });
    }

    /** UAT-P5-05 */
    public function test_uat_p5_05_admin_menambah_jumlah_stok(): void
    {
        $admin = $this->akun('admin');
        $stok = $this->stok(['jumlah' => 100]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->type('jumlah', '25')
                ->click('button[title="Tambah stok"]')
                ->waitForText('ditambah 25 kapsul')
                ->assertSee('125 kapsul');
        });

        $this->assertSame(125, $stok->fresh()->jumlah);
    }

    /** UAT-P5-06 */
    public function test_uat_p5_06_admin_mengurangi_jumlah_stok(): void
    {
        $admin = $this->akun('admin');
        $stok = $this->stok(['jumlah' => 100]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->type('jumlah', '20')
                ->click('button[title="Kurangi stok"]')
                ->waitForText('dikurangi 20 kapsul')
                ->assertSee('80 kapsul');
        });

        $this->assertSame(80, $stok->fresh()->jumlah);
    }

    /** UAT-P5-07 */
    public function test_uat_p5_07_pengurangan_melebihi_stok_ditolak(): void
    {
        $admin = $this->akun('admin');
        $stok = $this->stok(['jumlah' => 10]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->type('jumlah', '50')
                ->click('button[title="Kurangi stok"]')
                ->waitForText('tidak cukup')
                ->assertSee('10 kapsul');
        });

        $this->assertSame(10, $stok->fresh()->jumlah);
    }

    /** UAT-P5-08 */
    public function test_uat_p5_08_penanda_menipis_habis_dan_kedaluwarsa_tampil_di_tabel(): void
    {
        $admin = $this->akun('admin');
        $hari = StokVitaminObat::hariIni();
        $this->stok(['nama' => 'Aman UAT']);
        $this->stok(['nama' => 'Menipis UAT', 'jumlah' => 3]);
        $this->stok(['nama' => 'Habis UAT', 'jumlah' => 0]);
        $this->stok(['nama' => 'Mendekati UAT', 'tanggal_kedaluwarsa' => $hari->copy()->addDays(10)->toDateString()]);
        $this->stok(['nama' => 'Lewat UAT', 'tanggal_kedaluwarsa' => $hari->copy()->subDay()->toDateString()]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Aman')
                        ->assertSee('Menipis')
                        ->assertSee('Habis')
                        ->assertSee('Mendekati kedaluwarsa')
                        ->assertSee('Kedaluwarsa');
                });
        });
    }

    /** UAT-P5-09 */
    public function test_uat_p5_09_kartu_ringkasan_menyaring_daftar_stok(): void
    {
        $admin = $this->akun('admin');
        $this->stok(['nama' => 'Aman UAT']);
        $this->stok(['nama' => 'Menipis UAT', 'jumlah' => 3]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->clickLink('Stok menipis');
            $this->tungguQuery($browser, 'peringatan=menipis')
                ->assertSee('Menipis UAT')
                ->assertDontSee('Aman UAT');
        });
    }

    /** UAT-P5-10 */
    public function test_uat_p5_10_admin_mencari_dan_menyaring_berdasarkan_jenis(): void
    {
        $admin = $this->akun('admin');
        $this->stok(['nama' => 'Vitamin A UAT', 'jenis' => 'vitamin']);
        $this->stok(['nama' => 'Paracetamol Sirup UAT', 'jenis' => 'obat']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->type('q', 'Paracetamol')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Paracetamol')
                ->assertSee('Paracetamol Sirup UAT')
                ->assertDontSee('Vitamin A UAT');

            $browser->visit('/stok-vitamin-obat')
                ->select('jenis', 'vitamin')
                ->press('Cari');
            $this->tungguQuery($browser, 'jenis=vitamin')
                ->assertSee('Vitamin A UAT')
                ->assertDontSee('Paracetamol Sirup UAT');
        });
    }

    /** UAT-P5-11 */
    public function test_uat_p5_11_admin_menghapus_stok_setelah_konfirmasi(): void
    {
        $admin = $this->akun('admin');
        $stok = $this->stok(['nama' => 'Stok Akan Dihapus UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/stok-vitamin-obat')
                ->click('button[title="Hapus"]')
                ->assertDialogOpened('Hapus data stok ini?')
                ->acceptDialog()
                ->waitForText('Data stok berhasil dihapus.')
                ->assertDontSee('Stok Akan Dihapus UAT');
        });

        $this->assertNull(StokVitaminObat::find($stok->id));
    }

    /** UAT-P5-12 */
    public function test_uat_p5_12_dashboard_admin_menampilkan_peringatan_stok(): void
    {
        $admin = $this->akun('admin');
        $this->stok(['jumlah' => 2]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->assertSee('Peringatan Stok')
                ->assertSee('Stok menipis')
                ->clickLink('Kelola stok')
                ->waitForLocation('/stok-vitamin-obat')
                ->assertSee('Stok Vitamin dan Obat');
        });
    }

    /** UAT-P5-13 */
    public function test_uat_p5_13_dashboard_admin_menyatakan_stok_aman_bila_tidak_ada_peringatan(): void
    {
        $admin = $this->akun('admin');
        $this->stok();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)->assertSee('Semua stok vitamin dan obat aman.');
        });
    }

    /** UAT-P5-14 */
    public function test_uat_p5_14_kader_dan_orang_tua_tidak_memiliki_akses_stok(): void
    {
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');
        $this->stok();

        $this->browse(function (Browser $browserKader, Browser $browserOrtu) use ($kader, $ortu) {
            $this->masuk($browserKader, $kader)->assertMissing('a[href$="/stok-vitamin-obat"]');
            $this->assertDitolak($browserKader, '/stok-vitamin-obat');
            $this->assertDitolak($browserKader, '/stok-vitamin-obat/create');

            $this->masuk($browserOrtu, $ortu)->assertMissing('a[href$="/stok-vitamin-obat"]');
            $this->assertDitolak($browserOrtu, '/stok-vitamin-obat');
        });
    }

    /** UAT-P5-15 */
    public function test_uat_p5_15_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/stok-vitamin-obat')->assertPathIs('/login')->assertSee('Selamat datang');
        });
    }
}
