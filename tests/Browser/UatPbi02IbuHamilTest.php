<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-02 Data Ibu Hamil (POSYANDUKU-18).
 * Hanya Kader yang mengelola data ibu hamil dan riwayat pemeriksaan kehamilan; Admin dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P2-xx).
 */
#[Group('uat')]
#[Group('uat-pbi2')]
class UatPbi02IbuHamilTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu untuk fixture ibu hamil. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Anggrek UAT',
            'rw_dusun' => 'RW 03',
            'alamat' => 'Jl. Anggrek No. 3',
        ]);
    }

    /** Membuat satu data ibu hamil dasar. */
    private function ibuHamil(UnitPosyandu $unit, array $ubah = []): IbuHamil
    {
        return IbuHamil::factory()->create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Dewi Lestari UAT',
            'nik' => '3273015101940001',
            'tanggal_lahir' => '1994-01-11',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Anggrek No. 10',
        ]);
    }

    /** Membuat satu riwayat pemeriksaan kehamilan pada ibu hamil. */
    private function pemeriksaan(IbuHamil $ibu, User $pencatat, array $ubah = []): PemeriksaanKehamilan
    {
        return PemeriksaanKehamilan::factory()->create($ubah + [
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $pencatat->id,
            'tanggal_periksa' => now()->subDays(2)->toDateString(),
            'usia_kandungan' => 24,
            'berat_badan' => 58.50,
            'tekanan_darah' => '110/70',
            'keluhan' => 'Tidak ada keluhan.',
        ]);
    }

    /** UAT-P2-01 */
    public function test_uat_p2_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit);

        $this->browse(function (Browser $browser) use ($ibu) {
            foreach ([
                '/ibu-hamil',
                '/ibu-hamil/create',
                "/ibu-hamil/{$ibu->id}",
                "/ibu-hamil/{$ibu->id}/edit",
                "/ibu-hamil/{$ibu->id}/pemeriksaan/create",
            ] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P2-02 */
    public function test_uat_p2_02_kader_membuka_daftar_dan_detail_ibu_hamil(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $this->masuk($browser, $kader)
                ->click('a[href$="/ibu-hamil"]')
                ->waitForLocation('/ibu-hamil')
                ->assertSee('Data Ibu Hamil')
                ->assertSee('Dewi Lestari UAT')
                ->assertSee('Posyandu Anggrek UAT')
                ->click("a[href$=\"/ibu-hamil/{$ibu->id}\"]")
                ->waitForLocation("/ibu-hamil/{$ibu->id}")
                ->assertSee('Detail Ibu Hamil')
                ->assertSee('Identitas Ibu Hamil')
                ->assertSee('Dewi Lestari UAT')
                ->assertSee('3273015101940001')
                ->assertSee('Riwayat Pemeriksaan Kehamilan')
                ->assertSee('Belum ada riwayat pemeriksaan kehamilan.');
        });
    }

    /** UAT-P2-03 */
    public function test_uat_p2_03_kader_mencari_ibu_hamil_berdasarkan_nama_dan_nik(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $this->ibuHamil($unit, ['nama' => 'Nita Kusuma UAT', 'nik' => '3273015001920011']);
        $this->ibuHamil($unit, ['nama' => 'Yanti Melisa UAT', 'nik' => '3273016002930022']);

        $this->browse(function (Browser $browser) use ($kader) {
            $this->masuk($browser, $kader)
                ->visit('/ibu-hamil')
                ->type('q', 'Yanti')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Yanti')
                ->assertSee('Yanti Melisa UAT')
                ->assertDontSee('Nita Kusuma UAT');

            $browser->visit('/ibu-hamil')
                ->type('q', '3273015001920011')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=3273015001920011')
                ->assertSee('Nita Kusuma UAT')
                ->assertDontSee('Yanti Melisa UAT');
        });
    }

    /** UAT-P2-04 */
    public function test_uat_p2_04_kader_menambah_dan_mengubah_data_ibu_hamil(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit(['nama_pos' => 'Posyandu Melati UAT', 'rw_dusun' => 'RW 01']);

        $this->browse(function (Browser $browser) use ($kader, $unit) {
            $this->masuk($browser, $kader)
                ->visit('/ibu-hamil')
                ->clickLink('Tambah Ibu Hamil')
                ->waitForLocation('/ibu-hamil/create')
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Rina Marlina UAT')
                ->type('nik', '3273015204950002')
                ->select('id_unit', (string) $unit->id);
            $this->isiTanggal($browser, 'tanggal_lahir', '1995-04-12');
            $browser->type('no_hp', '081234567890')
                ->type('alamat', 'Jl. Kenanga No. 5')
                ->press('Simpan')
                ->waitForText('Data ibu hamil berhasil ditambahkan.');

            $dibuat = IbuHamil::where('nik', '3273015204950002')->firstOrFail();

            $browser->assertPathIs("/ibu-hamil/{$dibuat->id}")
                ->assertSee('Rina Marlina UAT')
                ->clickLink('Ubah')
                ->waitForLocation("/ibu-hamil/{$dibuat->id}/edit")
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Rina Marlina Revisi UAT')
                ->type('no_hp', '081987654321')
                ->press('Perbarui')
                ->waitForText('Data ibu hamil berhasil diperbarui.')
                ->assertPathIs("/ibu-hamil/{$dibuat->id}")
                ->assertSee('Rina Marlina Revisi UAT')
                ->assertSee('081987654321');
        });

        $segar = IbuHamil::where('nik', '3273015204950002')->firstOrFail();
        $this->assertSame('Rina Marlina Revisi UAT', $segar->nama);
        $this->assertSame('081987654321', $segar->no_hp);
    }

    /** UAT-P2-05 */
    public function test_uat_p2_05_form_ibu_hamil_menolak_input_tidak_valid_dan_nik_duplikat(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $sudahAda = $this->ibuHamil($unit, ['nik' => '3273015101940099']);
        $besok = now()->addDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $unit, $sudahAda, $besok) {
            $this->masuk($browser, $kader)
                ->visit('/ibu-hamil/create')
                ->waitFor('input[name="nama"]')
                ->press('Simpan')
                ->waitForText('Nama ibu hamil wajib diisi.')
                ->assertSee('NIK wajib diisi.')
                ->assertSee('Unit posyandu wajib dipilih.')
                ->assertSee('Tanggal lahir wajib diisi.')
                ->assertPathIs('/ibu-hamil/create');

            $browser->type('nama', 'Calon Ibu Hamil UAT')
                ->type('nik', '12345')
                ->select('id_unit', (string) $unit->id);
            $this->isiTanggal($browser, 'tanggal_lahir', $besok);
            $browser->type('no_hp', 'abc');
            $browser->script('document.querySelector(\'form[action$="/ibu-hamil"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('NIK harus terdiri dari 16 digit angka.')
                ->assertSee('Tanggal lahir harus sebelum hari ini.')
                ->assertSee('Nomor HP harus diisi angka.')
                ->assertInputValue('nama', 'Calon Ibu Hamil UAT');

            $browser->type('nik', $sudahAda->nik);
            $this->isiTanggal($browser, 'tanggal_lahir', '1995-05-10');
            $browser->type('no_hp', '081234567890')
                ->press('Simpan')
                ->waitForText('NIK sudah terdaftar pada ibu hamil lain.')
                ->assertPathIs('/ibu-hamil/create');
        });

        $this->assertSame(1, IbuHamil::count());
    }

    /** UAT-P2-06 */
    public function test_uat_p2_06_kader_menambah_mengubah_dan_menghapus_pemeriksaan_kehamilan(): void
    {
        $kader = $this->akun('kader', ['nama' => 'Kader Pemeriksa UAT']);
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit);
        $tanggalPeriksa = now()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $ibu, $tanggalPeriksa) {
            $this->masuk($browser, $kader)
                ->visit("/ibu-hamil/{$ibu->id}")
                ->clickLink('Tambah Pemeriksaan')
                ->waitForLocation("/ibu-hamil/{$ibu->id}/pemeriksaan/create")
                ->waitFor('input[name="usia_kandungan"]');
            $this->isiTanggal($browser, 'tanggal_periksa', $tanggalPeriksa);
            $browser->type('usia_kandungan', '28')
                ->type('berat_badan', '60.5')
                ->type('tekanan_darah', '120/80')
                ->type('keluhan', 'Sering pegal di punggung')
                ->press('Simpan')
                ->waitForText('Data pemeriksaan kehamilan berhasil ditambahkan.')
                ->assertPathIs("/ibu-hamil/{$ibu->id}")
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('28 minggu')
                        ->assertSee('120/80 mmHg')
                        ->assertSee('Sering pegal di punggung')
                        ->assertSee('Kader Pemeriksa UAT');
                });

            $periksa = PemeriksaanKehamilan::where('id_ibu_hamil', $ibu->id)->firstOrFail();

            $browser->click("a[href$=\"/ibu-hamil/{$ibu->id}/pemeriksaan/{$periksa->id}/edit\"]")
                ->waitForLocation("/ibu-hamil/{$ibu->id}/pemeriksaan/{$periksa->id}/edit")
                ->waitFor('input[name="usia_kandungan"]')
                ->type('usia_kandungan', '29')
                ->type('tekanan_darah', '115/75')
                ->type('keluhan', 'Sudah membaik')
                ->press('Perbarui')
                ->waitForText('Data pemeriksaan kehamilan berhasil diperbarui.')
                ->assertPathIs("/ibu-hamil/{$ibu->id}")
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('29 minggu')
                        ->assertSee('115/75 mmHg')
                        ->assertSee('Sudah membaik');
                });

            $browser->click("form[action$=\"/ibu-hamil/{$ibu->id}/pemeriksaan/{$periksa->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data pemeriksaan ini?')
                ->acceptDialog()
                ->waitForText('Data pemeriksaan kehamilan berhasil dihapus.')
                ->assertSee('Belum ada riwayat pemeriksaan kehamilan.');
        });

        $this->assertSame(0, PemeriksaanKehamilan::count());
    }

    /** UAT-P2-07 */
    public function test_uat_p2_07_form_pemeriksaan_menolak_input_tidak_valid(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $this->masuk($browser, $kader)
                ->visit("/ibu-hamil/{$ibu->id}/pemeriksaan/create")
                ->waitFor('input[name="usia_kandungan"]');

            $this->isiTanggal($browser, 'tanggal_periksa', '');
            $browser->script('document.querySelector(\'form[action$="/pemeriksaan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Tanggal periksa wajib diisi.')
                ->assertSee('Usia kandungan wajib diisi.')
                ->assertSee('Berat badan wajib diisi.')
                ->assertSee('Tekanan darah wajib diisi.');

            $this->isiTanggal($browser, 'tanggal_periksa', now()->toDateString());
            $browser->type('usia_kandungan', '50')
                ->type('berat_badan', '55')
                ->type('tekanan_darah', 'tidak-valid');
            $browser->script('document.querySelector(\'form[action$="/pemeriksaan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Usia kandungan harus antara 1 sampai 42 minggu.')
                ->assertSee('Format tekanan darah harus seperti 120/80.');

            $browser->type('usia_kandungan', '24')
                ->type('tekanan_darah', '80/120');
            $browser->script('document.querySelector(\'form[action$="/pemeriksaan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Tekanan darah sistolik harus lebih besar dari diastolik.');
        });

        $this->assertSame(0, PemeriksaanKehamilan::count());
    }

    /** UAT-P2-08 */
    public function test_uat_p2_08_kader_menghapus_ibu_hamil_ikut_menghapus_riwayat_pemeriksaan(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit, ['nama' => 'Ibu Hapus Cascade UAT']);
        $periksa = $this->pemeriksaan($ibu, $kader);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $this->masuk($browser, $kader)
                ->visit('/ibu-hamil')
                ->click("form[action$=\"/ibu-hamil/{$ibu->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Menghapus data ibu hamil ini juga akan menghapus seluruh riwayat pemeriksaannya.')
                ->dismissDialog()
                ->assertSee('Ibu Hapus Cascade UAT')
                ->click("form[action$=\"/ibu-hamil/{$ibu->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Menghapus data ibu hamil ini juga akan menghapus seluruh riwayat pemeriksaannya.')
                ->acceptDialog()
                ->waitForText('Data ibu hamil berhasil dihapus.')
                ->assertDontSee('Ibu Hapus Cascade UAT');
        });

        $this->assertDatabaseMissing('ibu_hamil', ['id' => $ibu->id]);
        $this->assertDatabaseMissing('pemeriksaan_kehamilan', ['id' => $periksa->id]);
    }

    /** UAT-P2-09 */
    public function test_uat_p2_09_admin_dan_orang_tua_ditolak_mengakses_ibu_hamil(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $unit = $this->unit();
        $ibu = $this->ibuHamil($unit);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $ibu) {
            foreach ([[$browserAdmin, $admin], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('a[href$="/ibu-hamil"]');

                $this->assertDitolak($browser, '/ibu-hamil');
                $this->assertDitolak($browser, '/ibu-hamil/create');
                $this->assertDitolak($browser, "/ibu-hamil/{$ibu->id}");
                $this->assertDitolak($browser, "/ibu-hamil/{$ibu->id}/edit");
                $this->assertDitolak($browser, "/ibu-hamil/{$ibu->id}/pemeriksaan/create");
            }
        });
    }
}
