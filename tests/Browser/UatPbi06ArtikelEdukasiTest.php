<?php

namespace Tests\Browser;

use App\Models\ArtikelEdukasi;
use Database\Seeders\ArtikelEdukasiSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-06 Artikel Edukasi (FR-08).
 * Admin dan Kader mengelola artikel; Orang Tua hanya membaca artikel yang sudah dipublikasikan.
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P6-xx).
 */
#[Group('uat')]
#[Group('uat-pbi6')]
class UatPbi06ArtikelEdukasiTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    private const ISI_PANJANG = 'Isi artikel edukasi yang cukup panjang untuk lolos validasi minimal dua puluh karakter.';

    /** UAT-P6-01 */
    public function test_uat_p6_01_orang_tua_membuka_daftar_artikel_lewat_menu(): void
    {
        $ortu = $this->akun('orang_tua');
        ArtikelEdukasi::factory()->kategori('gizi')->create([
            'judul' => 'ASI Eksklusif UAT',
            'ringkasan' => 'Ringkasan manfaat ASI eksklusif.',
        ]);

        $this->browse(function (Browser $browser) use ($ortu) {
            $this->masuk($browser, $ortu)
                ->click('a[href$="/artikel-edukasi"]')
                ->waitForLocation('/artikel-edukasi')
                ->assertSee('Bacaan seputar kesehatan ibu dan anak untuk orang tua/wali.')
                ->assertSee('ASI Eksklusif UAT')
                ->assertSee('Ringkasan manfaat ASI eksklusif.')
                ->assertSee('menit baca')
                ->assertDontSee('Tambah Artikel');
        });
    }

    /** UAT-P6-02 */
    public function test_uat_p6_02_orang_tua_tidak_melihat_artikel_draft(): void
    {
        $ortu = $this->akun('orang_tua');
        ArtikelEdukasi::factory()->create(['judul' => 'Artikel Terbit UAT']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Artikel Draft UAT']);

        $this->browse(function (Browser $browser) use ($ortu) {
            $this->masuk($browser, $ortu)
                ->visit('/artikel-edukasi')
                ->assertSee('Artikel Terbit UAT')
                ->assertDontSee('Artikel Draft UAT')
                ->assertMissing('a[title="Ubah"]')
                ->assertMissing('button[title="Hapus"]');
        });
    }

    /** UAT-P6-03 */
    public function test_uat_p6_03_orang_tua_membaca_artikel_dan_melihat_artikel_terkait(): void
    {
        $ortu = $this->akun('orang_tua');
        $utama = ArtikelEdukasi::factory()->kategori('mpasi')->create([
            'judul' => 'Memulai MPASI UAT',
            'isi' => "Paragraf pembuka artikel.\n\n## Subjudul Uji\n- Butir satu\n- Butir dua",
        ]);
        $terkait = ArtikelEdukasi::factory()->kategori('mpasi')->create(['judul' => 'Resep Bubur UAT']);
        ArtikelEdukasi::factory()->kategori('imunisasi')->create(['judul' => 'Jadwal Imunisasi UAT']);

        $this->browse(function (Browser $browser) use ($ortu, $utama, $terkait) {
            $this->masuk($browser, $ortu)
                ->visit('/artikel-edukasi')
                ->clickLink('Memulai MPASI UAT')
                ->waitForLocation("/artikel-edukasi/{$utama->id}")
                ->assertSee('Detail Artikel')
                ->assertSee('Paragraf pembuka artikel.')
                ->assertSee('Subjudul Uji')
                ->assertSee('Butir satu')
                ->assertSee('Butir dua')
                ->assertSee('menit baca')
                ->assertSee('tidak menggantikan pemeriksaan atau saran tenaga kesehatan')
                ->assertSee('Artikel Terkait')
                ->assertSee('Resep Bubur UAT')
                ->assertDontSee('Jadwal Imunisasi UAT')
                ->clickLink('Resep Bubur UAT')
                ->waitForLocation("/artikel-edukasi/{$terkait->id}")
                ->assertSee('Detail Artikel');
        });
    }

    /** UAT-P6-04 */
    public function test_uat_p6_04_orang_tua_mencari_dan_menyaring_berdasarkan_kategori(): void
    {
        $ortu = $this->akun('orang_tua');
        ArtikelEdukasi::factory()->kategori('mpasi')->create(['judul' => 'Bubur Pertama UAT']);
        ArtikelEdukasi::factory()->kategori('imunisasi')->create(['judul' => 'Imunisasi Campak UAT']);

        $this->browse(function (Browser $browser) use ($ortu) {
            $this->masuk($browser, $ortu)
                ->visit('/artikel-edukasi')
                ->type('q', 'Campak')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Campak')
                ->assertSee('Imunisasi Campak UAT')
                ->assertDontSee('Bubur Pertama UAT');

            $browser->visit('/artikel-edukasi')
                ->select('kategori', 'mpasi')
                ->press('Cari');
            $this->tungguQuery($browser, 'kategori=mpasi')
                ->assertSee('Bubur Pertama UAT')
                ->assertDontSee('Imunisasi Campak UAT');
        });
    }

    /** UAT-P6-05 */
    public function test_uat_p6_05_orang_tua_ditolak_pada_draft_dan_halaman_kelola(): void
    {
        $ortu = $this->akun('orang_tua');
        $draft = ArtikelEdukasi::factory()->draft()->create();

        $this->browse(function (Browser $browser) use ($ortu, $draft) {
            $this->masuk($browser, $ortu);
            $this->assertDitolak($browser, "/artikel-edukasi/{$draft->id}");
            $this->assertDitolak($browser, '/artikel-edukasi/create');
            $this->assertDitolak($browser, "/artikel-edukasi/{$draft->id}/edit");
        });
    }

    /** UAT-P6-06 */
    public function test_uat_p6_06_admin_menambah_artikel_yang_langsung_dipublikasikan(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/artikel-edukasi')
                ->clickLink('Tambah Artikel')
                ->waitForLocation('/artikel-edukasi/create')
                ->type('judul', 'Cuci Tangan Pakai Sabun UAT')
                ->select('kategori', 'kebersihan')
                ->type('ringkasan', 'Langkah mudah mencegah diare pada anak.')
                ->type('isi', self::ISI_PANJANG)
                ->select('status', 'dipublikasikan')
                ->press('Simpan')
                ->waitForText('Data artikel edukasi berhasil ditambahkan.')
                ->assertPathIs('/artikel-edukasi')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Cuci Tangan Pakai Sabun UAT')->assertSee('Dipublikasikan');
                });
        });

        $artikel = ArtikelEdukasi::where('judul', 'Cuci Tangan Pakai Sabun UAT')->firstOrFail();
        $this->assertSame($admin->id, $artikel->id_user);
        $this->assertNotNull($artikel->tanggal_publikasi);
    }

    /** UAT-P6-07 */
    public function test_uat_p6_07_kader_menambah_artikel_sebagai_draft(): void
    {
        $kader = $this->akun('kader');

        $this->browse(function (Browser $browser) use ($kader) {
            $this->masuk($browser, $kader)
                ->visit('/artikel-edukasi/create')
                ->type('judul', 'Tumbuh Kembang Bayi UAT')
                ->select('kategori', 'tumbuh_kembang')
                ->type('isi', self::ISI_PANJANG)
                ->select('status', 'draft')
                ->press('Simpan')
                ->waitForText('Data artikel edukasi berhasil ditambahkan.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Tumbuh Kembang Bayi UAT')->assertSee('Draft');
                });
        });

        $this->assertNull(ArtikelEdukasi::where('judul', 'Tumbuh Kembang Bayi UAT')->firstOrFail()->tanggal_publikasi);
    }

    /** UAT-P6-08 */
    public function test_uat_p6_08_form_menolak_input_yang_tidak_valid(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/artikel-edukasi/create')
                ->press('Simpan')
                ->waitForText('Judul artikel wajib diisi.')
                ->assertSee('Kategori wajib dipilih.')
                ->assertSee('Isi artikel wajib diisi.');

            $browser->type('judul', 'Judul Valid UAT')
                ->select('kategori', 'gizi')
                ->type('isi', 'terlalu pendek')
                ->press('Simpan')
                ->waitForText('Isi artikel minimal 20 karakter.')
                ->assertInputValue('judul', 'Judul Valid UAT');
        });

        $this->assertSame(0, ArtikelEdukasi::count());
    }

    /** UAT-P6-09 */
    public function test_uat_p6_09_admin_mengubah_artikel_dan_kembali_ke_halaman_detail(): void
    {
        $admin = $this->akun('admin');
        $artikel = ArtikelEdukasi::factory()->create(['judul' => 'Judul Lama UAT']);

        $this->browse(function (Browser $browser) use ($admin, $artikel) {
            $this->masuk($browser, $admin)
                ->visit('/artikel-edukasi')
                ->click('a[title="Ubah"]')
                ->waitForLocation("/artikel-edukasi/{$artikel->id}/edit")
                ->type('judul', 'Judul Baru UAT')
                ->press('Perbarui')
                ->waitForText('Data artikel edukasi berhasil diperbarui.')
                ->assertPathIs("/artikel-edukasi/{$artikel->id}")
                ->assertSee('Judul Baru UAT');
        });
    }

    /** UAT-P6-10 */
    public function test_uat_p6_10_artikel_yang_dipublikasikan_admin_langsung_terlihat_orang_tua(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Vitamin A Balita UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu) {
            $this->masuk($browserOrtu, $ortu)
                ->visit('/artikel-edukasi')
                ->assertDontSee('Vitamin A Balita UAT');

            $this->masuk($browserAdmin, $admin)
                ->visit('/artikel-edukasi')
                ->click('button[title="Publikasikan"]')
                ->waitForText('Data artikel edukasi berhasil dipublikasikan.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Dipublikasikan');
                });

            $browserOrtu->refresh()->assertSee('Vitamin A Balita UAT');
        });
    }

    /** UAT-P6-11 */
    public function test_uat_p6_11_artikel_yang_ditarik_menjadi_draft_hilang_dari_orang_tua(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $artikel = ArtikelEdukasi::factory()->create(['judul' => 'Artikel Akan Ditarik UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $artikel) {
            $this->masuk($browserOrtu, $ortu)
                ->visit('/artikel-edukasi')
                ->assertSee('Artikel Akan Ditarik UAT');

            $this->masuk($browserAdmin, $admin)
                ->visit('/artikel-edukasi')
                ->click('button[title="Tarik jadi draft"]')
                ->assertDialogOpened('Tarik artikel ini menjadi draft? Orang tua tidak akan bisa membacanya.')
                ->acceptDialog()
                ->waitForText('Artikel berhasil ditarik menjadi draft.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Draft');
                });

            $browserOrtu->refresh()->assertDontSee('Artikel Akan Ditarik UAT');
            $this->assertDitolak($browserOrtu, "/artikel-edukasi/{$artikel->id}");
        });
    }

    /** UAT-P6-12 */
    public function test_uat_p6_12_pengelola_mempublikasikan_draft_dari_halaman_detail(): void
    {
        $kader = $this->akun('kader');
        $draft = ArtikelEdukasi::factory()->draft()->create(['judul' => 'Draft Dari Detail UAT']);

        $this->browse(function (Browser $browser) use ($kader, $draft) {
            $this->masuk($browser, $kader)
                ->visit("/artikel-edukasi/{$draft->id}")
                ->assertSee('Draft')
                ->press('Publikasikan')
                ->waitForText('Data artikel edukasi berhasil dipublikasikan.')
                ->assertSee('Dipublikasikan')
                ->assertSee('Tarik jadi Draft');
        });

        $this->assertSame('dipublikasikan', $draft->fresh()->status);
    }

    /** UAT-P6-13 */
    public function test_uat_p6_13_admin_menghapus_artikel_setelah_konfirmasi(): void
    {
        $admin = $this->akun('admin');
        $artikel = ArtikelEdukasi::factory()->create(['judul' => 'Artikel Akan Dihapus UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/artikel-edukasi')
                ->click('button[title="Hapus"]')
                ->assertDialogOpened('Hapus artikel ini?')
                ->acceptDialog()
                ->waitForText('Data artikel edukasi berhasil dihapus.')
                ->assertDontSee('Artikel Akan Dihapus UAT');
        });

        $this->assertNull(ArtikelEdukasi::find($artikel->id));
    }

    /** UAT-P6-14 */
    public function test_uat_p6_14_kartu_ringkasan_menyaring_artikel_draft(): void
    {
        $admin = $this->akun('admin');
        ArtikelEdukasi::factory()->create(['judul' => 'Artikel Terbit UAT']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Artikel Draft UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/artikel-edukasi')
                ->assertSee('Total artikel')
                ->assertSee('Artikel Terbit UAT')
                ->assertSee('Artikel Draft UAT')
                ->clickLink('belum terlihat orang tua');
            $this->tungguQuery($browser, 'status=draft')
                ->assertSee('Artikel Draft UAT')
                ->assertDontSee('Artikel Terbit UAT');
        });
    }

    /** UAT-P6-15 */
    public function test_uat_p6_15_jumlah_dibaca_bertambah_saat_orang_tua_membaca(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $artikel = ArtikelEdukasi::factory()->create(['judul' => 'Artikel Dibaca UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $artikel) {
            $this->masuk($browserAdmin, $admin)
                ->visit("/artikel-edukasi/{$artikel->id}")
                ->assertSee('Dibaca 0x');

            $this->masuk($browserOrtu, $ortu)
                ->visit("/artikel-edukasi/{$artikel->id}")
                ->assertSee('Artikel Dibaca UAT')
                ->assertDontSee('Dibaca 1x');

            $browserAdmin->refresh()->assertSee('Dibaca 1x');
        });

        $this->assertSame(1, $artikel->fresh()->jumlah_dibaca);
    }

    /** UAT-P6-16 */
    public function test_uat_p6_16_widget_artikel_tampil_di_dashboard_semua_peran(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');
        ArtikelEdukasi::factory()->create(['judul' => 'Artikel Dashboard UAT']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Draft Dashboard UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader, Browser $browserOrtu) use ($admin, $kader, $ortu) {
            foreach ([[$browserAdmin, $admin], [$browserKader, $kader], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertSee('Artikel Edukasi')
                    ->assertSee('Artikel Dashboard UAT')
                    ->assertDontSee('Draft Dashboard UAT');
            }

            // Tombol "Lihat semua" milik widget artikel (bukan milik widget pengumuman).
            $browserOrtu->click('a.btn[href$="/artikel-edukasi"]')
                ->waitForLocation('/artikel-edukasi')
                ->assertSee('Artikel Dashboard UAT');
        });
    }

    /** UAT-P6-17 */
    public function test_uat_p6_17_data_contoh_dari_seeder_siap_didemokan(): void
    {
        $ortu = $this->akun('orang_tua');
        (new ArtikelEdukasiSeeder)->run();

        $this->browse(function (Browser $browser) use ($ortu) {
            $this->masuk($browser, $ortu)
                ->visit('/artikel-edukasi')
                ->assertSee('ASI Eksklusif: Makanan Terbaik untuk Bayi 6 Bulan Pertama')
                ->assertDontSee('Persiapan Ibu Hamil Menjelang Persalinan')
                ->clickLink('Mengenali Stunting dan Cara Mencegahnya')
                ->waitForText('Detail Artikel')
                ->assertSee('Langkah pencegahan');
        });

        $this->assertSame(7, ArtikelEdukasi::dipublikasikan()->count());
    }

    /** UAT-P6-18 */
    public function test_uat_p6_18_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/artikel-edukasi')->assertPathIs('/login')->assertSee('Selamat datang');
        });
    }
}
