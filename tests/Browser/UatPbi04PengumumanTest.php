<?php

namespace Tests\Browser;

use App\Models\Pengumuman;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-04 Pengumuman (FR-06).
 * Admin mengelola pengumuman; Kader dan Orang Tua hanya membaca yang sudah dipublikasikan.
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P4-xx).
 */
#[Group('uat')]
#[Group('uat-pbi4')]
class UatPbi04PengumumanTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** UAT-P4-01 */
    public function test_uat_p4_01_admin_masuk_dan_membuka_daftar_pengumuman(): void
    {
        $admin = $this->akun('admin');
        Pengumuman::factory()->create(['judul' => 'Jadwal Posyandu Desember UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->click('a[href$="/pengumuman"]')
                ->waitForLocation('/pengumuman')
                ->assertSee('Informasi kegiatan posyandu untuk kader dan orang tua/wali.')
                ->assertSee('Jadwal Posyandu Desember UAT')
                ->assertSee('Tambah Pengumuman');
        });
    }

    /** UAT-P4-02 */
    public function test_uat_p4_02_admin_menambah_pengumuman_yang_langsung_dipublikasikan(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->clickLink('Tambah Pengumuman')
                ->waitForLocation('/pengumuman/create')
                ->type('judul', 'Imunisasi Campak Gratis UAT')
                ->type('isi', 'Imunisasi campak gratis untuk balita usia sembilan bulan ke atas.')
                ->select('status', 'dipublikasikan')
                ->press('Simpan')
                ->waitForText('Data pengumuman berhasil ditambahkan.')
                ->assertPathIs('/pengumuman')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Imunisasi Campak Gratis UAT')->assertSee('Dipublikasikan');
                });
        });

        $this->assertTrue(Pengumuman::where('judul', 'Imunisasi Campak Gratis UAT')->where('status', 'dipublikasikan')->exists());
    }

    /** UAT-P4-03 */
    public function test_uat_p4_03_form_menolak_judul_dan_isi_yang_kosong(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman/create')
                ->press('Simpan')
                ->waitForText('Judul pengumuman wajib diisi.')
                ->assertSee('Isi pengumuman wajib diisi.')
                ->assertPathIs('/pengumuman/create');
        });

        $this->assertSame(0, Pengumuman::count());
    }

    /** UAT-P4-04 */
    public function test_uat_p4_04_admin_menyimpan_pengumuman_sebagai_draft(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman/create')
                ->type('judul', 'Penyuluhan Gizi Seimbang UAT')
                ->type('isi', 'Rancangan pengumuman penyuluhan gizi yang belum diterbitkan.')
                ->select('status', 'draft')
                ->press('Simpan')
                ->waitForText('Data pengumuman berhasil ditambahkan.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Penyuluhan Gizi Seimbang UAT')->assertSee('Draft');
                });
        });

        $this->assertNull(Pengumuman::where('judul', 'Penyuluhan Gizi Seimbang UAT')->firstOrFail()->tanggal_terbit);
    }

    /** UAT-P4-05 */
    public function test_uat_p4_05_admin_mengubah_pengumuman(): void
    {
        $admin = $this->akun('admin');
        $pengumuman = Pengumuman::factory()->create(['judul' => 'Judul Lama UAT']);

        $this->browse(function (Browser $browser) use ($admin, $pengumuman) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->click('a[title="Ubah"]')
                ->waitForLocation("/pengumuman/{$pengumuman->id}/edit")
                ->type('judul', 'Judul Baru UAT')
                ->press('Perbarui')
                ->waitForText('Data pengumuman berhasil diperbarui.')
                ->assertSee('Judul Baru UAT')
                ->assertDontSee('Judul Lama UAT');
        });
    }

    /** UAT-P4-06 */
    public function test_uat_p4_06_admin_mempublikasikan_draft_dari_daftar(): void
    {
        $admin = $this->akun('admin');
        $draft = Pengumuman::factory()->draft()->create(['judul' => 'Draft Siap Terbit UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->click('button[title="Publikasikan"]')
                ->waitForText('Data pengumuman berhasil dipublikasikan.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Dipublikasikan')->assertMissing('button[title="Publikasikan"]');
                });
        });

        $this->assertSame('dipublikasikan', $draft->fresh()->status);
        $this->assertNotNull($draft->fresh()->tanggal_terbit);
    }

    /** UAT-P4-07 */
    public function test_uat_p4_07_admin_mencari_dan_menyaring_pengumuman(): void
    {
        $admin = $this->akun('admin');
        Pengumuman::factory()->create(['judul' => 'Imunisasi Campak UAT']);
        Pengumuman::factory()->draft()->create(['judul' => 'Penyuluhan Gizi UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->type('q', 'Campak')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Campak')
                ->assertSee('Imunisasi Campak UAT')
                ->assertDontSee('Penyuluhan Gizi UAT');

            $browser->visit('/pengumuman')
                ->select('status', 'draft')
                ->press('Cari');
            $this->tungguQuery($browser, 'status=draft')
                ->assertSee('Penyuluhan Gizi UAT')
                ->assertDontSee('Imunisasi Campak UAT');
        });
    }

    /** UAT-P4-08 */
    public function test_uat_p4_08_admin_melihat_detail_pengumuman(): void
    {
        $admin = $this->akun('admin');
        $pengumuman = Pengumuman::factory()->create([
            'judul' => 'Detail Pengumuman UAT',
            'isi' => 'Isi lengkap pengumuman untuk pengujian detail.',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $pengumuman) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->click('a[title="Detail"]')
                ->waitForLocation("/pengumuman/{$pengumuman->id}")
                ->assertSee('Detail Pengumuman UAT')
                ->assertSee('Isi lengkap pengumuman untuk pengujian detail.')
                ->assertSee('Dipublikasikan');
        });
    }

    /** UAT-P4-09 */
    public function test_uat_p4_09_admin_menghapus_pengumuman_setelah_konfirmasi(): void
    {
        $admin = $this->akun('admin');
        $pengumuman = Pengumuman::factory()->create(['judul' => 'Pengumuman Akan Dihapus UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/pengumuman')
                ->click('button[title="Hapus"]')
                ->assertDialogOpened('Hapus pengumuman ini?')
                ->acceptDialog()
                ->waitForText('Data pengumuman berhasil dihapus.')
                ->assertDontSee('Pengumuman Akan Dihapus UAT');
        });

        $this->assertNull(Pengumuman::find($pengumuman->id));
    }

    /** UAT-P4-10 */
    public function test_uat_p4_10_orang_tua_hanya_melihat_pengumuman_terbit_dan_tanpa_tombol_kelola(): void
    {
        $ortu = $this->akun('orang_tua');
        Pengumuman::factory()->create(['judul' => 'Pengumuman Terbit UAT']);
        Pengumuman::factory()->draft()->create(['judul' => 'Pengumuman Draft UAT']);

        $this->browse(function (Browser $browser) use ($ortu) {
            $this->masuk($browser, $ortu)
                ->visit('/pengumuman')
                ->assertSee('Pengumuman Terbit UAT')
                ->assertDontSee('Pengumuman Draft UAT')
                ->assertDontSee('Tambah Pengumuman')
                ->assertMissing('a[title="Ubah"]')
                ->assertMissing('button[title="Hapus"]');
        });
    }

    /** UAT-P4-11 */
    public function test_uat_p4_11_orang_tua_membaca_detail_dan_ditolak_pada_halaman_kelola(): void
    {
        $ortu = $this->akun('orang_tua');
        $terbit = Pengumuman::factory()->create(['judul' => 'Pengumuman Terbit UAT']);
        $draft = Pengumuman::factory()->draft()->create(['judul' => 'Pengumuman Draft UAT']);

        $this->browse(function (Browser $browser) use ($ortu, $terbit, $draft) {
            $this->masuk($browser, $ortu)
                ->visit('/pengumuman')
                ->clickLink('Pengumuman Terbit UAT')
                ->waitForLocation("/pengumuman/{$terbit->id}")
                ->assertSee('Detail Pengumuman')
                ->assertSee('Pengumuman Terbit UAT');

            $this->assertDitolak($browser, "/pengumuman/{$draft->id}");
            $this->assertDitolak($browser, '/pengumuman/create');
            $this->assertDitolak($browser, "/pengumuman/{$terbit->id}/edit");
        });
    }

    /** UAT-P4-12 */
    public function test_uat_p4_12_kader_dapat_membaca_tetapi_tidak_dapat_mengelola(): void
    {
        $kader = $this->akun('kader');
        Pengumuman::factory()->create(['judul' => 'Pengumuman Terbit UAT']);
        Pengumuman::factory()->draft()->create(['judul' => 'Pengumuman Draft UAT']);

        $this->browse(function (Browser $browser) use ($kader) {
            $this->masuk($browser, $kader)
                ->visit('/pengumuman')
                ->assertSee('Pengumuman Terbit UAT')
                ->assertDontSee('Pengumuman Draft UAT')
                ->assertDontSee('Tambah Pengumuman');

            $this->assertDitolak($browser, '/pengumuman/create');
        });
    }

    /** UAT-P4-13 */
    public function test_uat_p4_13_pengumuman_terbaru_tampil_di_dashboard_orang_tua(): void
    {
        $ortu = $this->akun('orang_tua');
        $pengumuman = Pengumuman::factory()->create(['judul' => 'Posyandu Pindah Lokasi UAT']);
        Pengumuman::factory()->draft()->create(['judul' => 'Draft Tidak Tampil UAT']);

        $this->browse(function (Browser $browser) use ($ortu, $pengumuman) {
            $this->masuk($browser, $ortu)
                ->assertSee('Pengumuman Terbaru')
                ->assertSee('Posyandu Pindah Lokasi UAT')
                ->assertDontSee('Draft Tidak Tampil UAT')
                ->clickLink('Posyandu Pindah Lokasi UAT')
                ->waitForLocation("/pengumuman/{$pengumuman->id}")
                ->assertSee('Detail Pengumuman');
        });
    }

    /** UAT-P4-14 */
    public function test_uat_p4_14_pengumuman_yang_dipublikasikan_admin_langsung_terlihat_orang_tua(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        Pengumuman::factory()->draft()->create(['judul' => 'Jadwal Penimbangan UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu) {
            $this->masuk($browserOrtu, $ortu)
                ->visit('/pengumuman')
                ->assertDontSee('Jadwal Penimbangan UAT');

            $this->masuk($browserAdmin, $admin)
                ->visit('/pengumuman')
                ->click('button[title="Publikasikan"]')
                ->waitForText('Data pengumuman berhasil dipublikasikan.');

            $browserOrtu->refresh()->assertSee('Jadwal Penimbangan UAT');
        });
    }

    /** UAT-P4-15 */
    public function test_uat_p4_15_tamu_dialihkan_ke_login_dan_sesi_berakhir_setelah_keluar(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->visit('/pengumuman')->assertPathIs('/login');

            $this->masuk($browser, $admin)->visit('/pengumuman')->assertSee('Tambah Pengumuman');
            $this->keluar($browser)->visit('/pengumuman')->assertPathIs('/login');
        });
    }
}
