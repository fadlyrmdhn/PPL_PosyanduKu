<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\UnitPosyandu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-01 Data Dasar — Orang Tua/Wali.
 * Admin dan Kader mengelola data Orang Tua/Wali serta tautan ke balita dan akun login; Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P1-xx).
 */
#[Group('uat')]
#[Group('uat-pbi1')]
class UatPbi01OrangTuaWaliTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu untuk fixture balita. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Melati UAT',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    /** Membuat satu data balita untuk ditautkan ke orang tua/wali. */
    private function balita(UnitPosyandu $unit, array $ubah = []): Balita
    {
        return Balita::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Balita Tautan UAT',
            'nik' => '3273010101240001',
            'tanggal_lahir' => '2024-01-10',
            'jenis_kelamin' => 'L',
        ]);
    }

    /** Membuat satu data orang tua/wali dasar. */
    private function orangTua(array $ubah = []): OrangTua
    {
        return OrangTua::create($ubah + [
            'nama' => 'Budi Santoso UAT',
            'nik' => '3273011203850001',
            'hubungan' => 'ayah',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Mawar No. 1',
        ]);
    }

    /** UAT-P1-01 */
    public function test_uat_p1_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $ortu = $this->orangTua();

        $this->browse(function (Browser $browser) use ($ortu) {
            foreach (['/orang-tua', '/orang-tua/create', "/orang-tua/{$ortu->id}", "/orang-tua/{$ortu->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P1-02 */
    public function test_uat_p1_02_admin_dan_kader_membuka_menu_dan_detail_orang_tua_wali(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $ortu = $this->orangTua();
        $ortu->balita()->attach($balita->id);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader) use ($admin, $kader, $ortu, $balita) {
            foreach ([[$browserAdmin, $admin], [$browserKader, $kader]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertSeeIn('.sidebar', 'DATA DASAR')
                    ->assertSeeIn('.sidebar', 'Orang Tua/Wali')
                    ->click('a[href$="/orang-tua"]')
                    ->waitForLocation('/orang-tua')
                    ->assertSee('Orang Tua/Wali')
                    ->assertSee('Data orang tua dan wali yang terhubung dengan balita.')
                    ->assertSee('Budi Santoso UAT')
                    ->assertSee('Tambah')
                    ->click("a[href$=\"/orang-tua/{$ortu->id}\"]")
                    ->waitForLocation("/orang-tua/{$ortu->id}")
                    ->assertSee('Detail Orang Tua/Wali')
                    ->assertSee('Identitas Orang Tua/Wali')
                    ->assertSee('3273011203850001')
                    ->assertSee('Balita Terhubung')
                    ->assertSee($balita->nama)
                    ->assertSee($balita->unitPosyandu->nama_pos);
            }
        });
    }

    /** UAT-P1-03 */
    public function test_uat_p1_03_admin_mencari_orang_tua_berdasarkan_nama_dan_nik(): void
    {
        $admin = $this->akun('admin');
        $this->orangTua(['nama' => 'Hendra Wijaya UAT', 'nik' => '3273011101850011']);
        $this->orangTua(['nama' => 'Kartika Dewi UAT', 'nik' => '3273012202860022', 'hubungan' => 'ibu']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/orang-tua')
                ->type('q', 'Kartika')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Kartika')
                ->assertSee('Kartika Dewi UAT')
                ->assertDontSee('Hendra Wijaya UAT');

            $browser->visit('/orang-tua')
                ->type('q', '3273011101850011')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=3273011101850011')
                ->assertSee('Hendra Wijaya UAT')
                ->assertDontSee('Kartika Dewi UAT');
        });
    }

    /** UAT-P1-04 */
    public function test_uat_p1_04_kader_menambah_orang_tua_beserta_tautan_akun_dan_balita(): void
    {
        $kader = $this->akun('kader');
        $akunOrtu = $this->akun('orang_tua', ['nama' => 'Akun Ibu Sinta UAT']);
        $unit = $this->unit();
        $balita = $this->balita($unit, ['nama' => 'Nadia Balita UAT']);

        $this->browse(function (Browser $browser) use ($kader, $akunOrtu, $balita) {
            $this->masuk($browser, $kader)
                ->visit('/orang-tua')
                ->clickLink('Tambah')
                ->waitForLocation('/orang-tua/create')
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Sinta Permata UAT')
                ->type('nik', '3273015505900011')
                ->select('hubungan', 'ibu')
                ->type('no_hp', '081355556666')
                ->select('id_user', (string) $akunOrtu->id)
                ->type('alamat', 'Jl. Anggrek No. 12')
                ->select('balita[]', (string) $balita->id)
                ->press('Simpan')
                ->waitForText('Data orang tua/wali berhasil ditambahkan.')
                ->assertPathIs('/orang-tua')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Sinta Permata UAT')
                        ->assertSee('3273015505900011')
                        ->assertSee('Ibu');
                });
        });

        $dibuat = OrangTua::where('nik', '3273015505900011')->firstOrFail();
        $this->assertDatabaseHas('orang_tua', [
            'id' => $dibuat->id,
            'id_user' => $akunOrtu->id,
            'nama' => 'Sinta Permata UAT',
            'hubungan' => 'ibu',
        ]);
        $this->assertDatabaseHas('balita_orang_tua', [
            'id_orang_tua' => $dibuat->id,
            'id_balita' => $balita->id,
        ]);
    }

    /** UAT-P1-05 */
    public function test_uat_p1_05_kader_mengubah_data_orang_tua_wali(): void
    {
        $kader = $this->akun('kader');
        $ortu = $this->orangTua(['nama' => 'Wali Lama UAT', 'nik' => '3273011001800005']);

        $this->browse(function (Browser $browser) use ($kader, $ortu) {
            $this->masuk($browser, $kader)
                ->visit('/orang-tua')
                ->click("a[href$=\"/orang-tua/{$ortu->id}/edit\"]")
                ->waitForLocation("/orang-tua/{$ortu->id}/edit")
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Wali Diperbarui UAT')
                ->select('hubungan', 'wali')
                ->type('no_hp', '089988776655')
                ->type('alamat', 'Jl. Kenanga Baru No. 8')
                ->press('Perbarui')
                ->waitForText('Data orang tua/wali berhasil diperbarui.')
                ->assertPathIs('/orang-tua')
                ->assertSee('Wali Diperbarui UAT')
                ->assertDontSee('Wali Lama UAT');
        });

        $segar = $ortu->fresh();
        $this->assertSame('Wali Diperbarui UAT', $segar->nama);
        $this->assertSame('wali', $segar->hubungan);
        $this->assertSame('089988776655', $segar->no_hp);
    }

    /** UAT-P1-06 */
    public function test_uat_p1_06_admin_menghapus_orang_tua_wali_setelah_konfirmasi(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->orangTua(['nama' => 'Ortu Akan Dihapus UAT']);

        $this->browse(function (Browser $browser) use ($admin, $ortu) {
            $this->masuk($browser, $admin)
                ->visit('/orang-tua')
                ->click("form[action$=\"/orang-tua/{$ortu->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data ini?')
                ->dismissDialog()
                ->assertSee('Ortu Akan Dihapus UAT')
                ->click("form[action$=\"/orang-tua/{$ortu->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data ini?')
                ->acceptDialog()
                ->waitForText('Data orang tua/wali berhasil dihapus.')
                ->assertDontSee('Ortu Akan Dihapus UAT');
        });

        $this->assertDatabaseMissing('orang_tua', ['id' => $ortu->id]);
    }

    /** UAT-P1-07 */
    public function test_uat_p1_07_form_menolak_input_kosong_nik_tidak_valid_dan_duplikat(): void
    {
        $kader = $this->akun('kader');
        $akunOrtu = $this->akun('orang_tua');
        $sudahAda = $this->orangTua([
            'nik' => '3273019901880009',
            'id_user' => $akunOrtu->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $sudahAda, $akunOrtu) {
            $this->masuk($browser, $kader)
                ->visit('/orang-tua/create')
                ->waitFor('input[name="nama"]')
                ->press('Simpan')
                ->waitForText('Nama wajib diisi.')
                ->assertSee('NIK wajib diisi.')
                ->assertSee('Hubungan wajib dipilih.')
                ->assertPathIs('/orang-tua/create');

            $browser->type('nama', 'Siti Aminah UAT')
                ->type('nik', '12345')
                ->select('hubungan', 'ibu')
                ->press('Simpan')
                ->waitForText('NIK harus terdiri dari 16 digit angka.')
                ->assertInputValue('nama', 'Siti Aminah UAT')
                ->assertPathIs('/orang-tua/create');

            $browser->type('nik', $sudahAda->nik)
                ->select('id_user', (string) $akunOrtu->id)
                ->press('Simpan')
                ->waitForText('NIK sudah terdaftar pada orang tua/wali lain.')
                ->assertSee('Akun tersebut sudah terhubung ke orang tua/wali lain.')
                ->assertPathIs('/orang-tua/create');
        });

        $this->assertSame(1, OrangTua::count());
    }

    /** UAT-P1-08 */
    public function test_uat_p1_08_orang_tua_ditolak_mengakses_halaman_kelola(): void
    {
        $ortu = $this->akun('orang_tua');
        $record = $this->orangTua(['nama' => 'Ratna Sari UAT', 'nik' => '3273014502880002', 'hubungan' => 'ibu']);

        $this->browse(function (Browser $browser) use ($ortu, $record) {
            $this->masuk($browser, $ortu)
                ->assertDontSeeIn('.sidebar', 'Orang Tua/Wali')
                ->assertMissing('.sidebar a[href$="/balita"]');

            $this->assertDitolak($browser, '/orang-tua');
            $this->assertDitolak($browser, '/orang-tua/create');
            $this->assertDitolak($browser, "/orang-tua/{$record->id}");
            $this->assertDitolak($browser, "/orang-tua/{$record->id}/edit");
        });
    }
}
