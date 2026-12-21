<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\UnitPosyandu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-03 Unit Posyandu.
 * Admin dan Kader mengelola unit posyandu; Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P3-xx).
 */
#[Group('uat')]
#[Group('uat-pbi3')]
class UatPbi03UnitPosyanduTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu dasar. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Dahlia UAT',
            'rw_dusun' => 'RW 05',
            'alamat' => 'Jl. Dahlia No. 5',
        ]);
    }

    /** Membuat satu data balita di bawah unit tertentu. */
    private function balita(UnitPosyandu $unit, array $ubah = []): Balita
    {
        return Balita::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Balita Unit UAT',
            'nik' => '3273010101240099',
            'tanggal_lahir' => '2024-02-14',
            'jenis_kelamin' => 'P',
        ]);
    }

    /** UAT-P3-01 */
    public function test_uat_p3_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $unit = $this->unit();

        $this->browse(function (Browser $browser) use ($unit) {
            foreach (['/unit-posyandu', '/unit-posyandu/create', "/unit-posyandu/{$unit->id}", "/unit-posyandu/{$unit->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P3-02 */
    public function test_uat_p3_02_admin_dan_kader_mengakses_daftar_dan_detail_unit_posyandu(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader) use ($admin, $kader, $unit, $balita) {
            foreach ([[$browserAdmin, $admin], [$browserKader, $kader]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertSeeIn('.sidebar', 'DATA DASAR')
                    ->assertSeeIn('.sidebar', 'Unit Posyandu')
                    ->click('a[href$="/unit-posyandu"]')
                    ->waitForLocation('/unit-posyandu')
                    ->assertSee('Unit Posyandu')
                    ->assertSee('Posyandu Dahlia UAT')
                    ->assertSee('RW 05')
                    ->assertSee('Tambah Unit')
                    ->click("a[href$=\"/unit-posyandu/{$unit->id}\"]")
                    ->waitForLocation("/unit-posyandu/{$unit->id}")
                    ->assertSee('Detail Unit Posyandu')
                    ->assertSee('Informasi Unit Posyandu')
                    ->assertSee('1 balita terdaftar')
                    ->assertSee('Daftar Balita Terdaftar')
                    ->assertSee($balita->nama)
                    ->assertSee('Kader Terdaftar');
            }
        });
    }

    /** UAT-P3-03 */
    public function test_uat_p3_03_admin_menambah_unit_posyandu_baru(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/unit-posyandu')
                ->clickLink('Tambah Unit')
                ->waitForLocation('/unit-posyandu/create')
                ->waitFor('input[name="nama_pos"]')
                ->type('nama_pos', 'Posyandu Teratai UAT')
                ->type('rw_dusun', 'RW 07')
                ->type('alamat', 'Jl. Teratai No. 7')
                ->press('Simpan')
                ->waitForText('Unit posyandu berhasil ditambahkan.')
                ->assertPathIs('/unit-posyandu')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Posyandu Teratai UAT')
                        ->assertSee('RW 07')
                        ->assertSee('Jl. Teratai No. 7');
                });
        });

        $this->assertDatabaseHas('unit_posyandu', [
            'nama_pos' => 'Posyandu Teratai UAT',
            'rw_dusun' => 'RW 07',
            'alamat' => 'Jl. Teratai No. 7',
        ]);
    }

    /** UAT-P3-04 */
    public function test_uat_p3_04_kader_mengubah_unit_posyandu(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit(['nama_pos' => 'Posyandu Lama UAT']);

        $this->browse(function (Browser $browser) use ($kader, $unit) {
            $this->masuk($browser, $kader)
                ->visit('/unit-posyandu')
                ->click("a[href$=\"/unit-posyandu/{$unit->id}/edit\"]")
                ->waitForLocation("/unit-posyandu/{$unit->id}/edit")
                ->waitFor('input[name="nama_pos"]')
                ->type('nama_pos', 'Posyandu Teratai Baru UAT')
                ->type('rw_dusun', 'RW 08')
                ->type('alamat', 'Jl. Teratai Baru No. 8')
                ->press('Perbarui')
                ->waitForText('Unit posyandu berhasil diperbarui.')
                ->assertPathIs('/unit-posyandu')
                ->assertSee('Posyandu Teratai Baru UAT')
                ->assertSee('RW 08')
                ->assertDontSee('Posyandu Lama UAT');
        });

        $segar = $unit->fresh();
        $this->assertSame('Posyandu Teratai Baru UAT', $segar->nama_pos);
        $this->assertSame('RW 08', $segar->rw_dusun);
        $this->assertSame('Jl. Teratai Baru No. 8', $segar->alamat);
    }

    /** UAT-P3-05 */
    public function test_uat_p3_05_form_menolak_input_kosong(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/unit-posyandu/create')
                ->waitFor('input[name="nama_pos"]')
                ->press('Simpan')
                ->waitForText('Nama pos wajib diisi.')
                ->assertSee('RW/Dusun wajib diisi.')
                ->assertSee('Alamat wajib diisi.')
                ->assertPathIs('/unit-posyandu/create');
        });

        $this->assertSame(0, UnitPosyandu::count());
    }

    /** UAT-P3-06 */
    public function test_uat_p3_06_admin_menghapus_unit_kosong_dan_menolak_hapus_unit_dipakai(): void
    {
        $admin = $this->akun('admin');
        $unitKosong = $this->unit(['nama_pos' => 'Posyandu Kosong UAT', 'rw_dusun' => 'RW 01']);
        $unitDipakai = $this->unit(['nama_pos' => 'Posyandu Terpakai UAT', 'rw_dusun' => 'RW 02']);
        $this->balita($unitDipakai);

        $this->browse(function (Browser $browser) use ($admin, $unitKosong, $unitDipakai) {
            $this->masuk($browser, $admin)
                ->visit('/unit-posyandu')
                ->click("form[action$=\"/unit-posyandu/{$unitDipakai->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus unit posyandu ini?')
                ->acceptDialog()
                ->waitForText('Unit tidak bisa dihapus karena masih dipakai data balita atau kader.')
                ->assertSee('Posyandu Terpakai UAT');

            $browser->click("form[action$=\"/unit-posyandu/{$unitKosong->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus unit posyandu ini?')
                ->dismissDialog()
                ->assertSee('Posyandu Kosong UAT')
                ->click("form[action$=\"/unit-posyandu/{$unitKosong->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus unit posyandu ini?')
                ->acceptDialog()
                ->waitForText('Unit posyandu berhasil dihapus.')
                ->assertDontSee('Posyandu Kosong UAT');
        });

        $this->assertDatabaseHas('unit_posyandu', ['id' => $unitDipakai->id]);
        $this->assertDatabaseMissing('unit_posyandu', ['id' => $unitKosong->id]);
    }

    /** UAT-P3-07 */
    public function test_uat_p3_07_orang_tua_ditolak_mengakses_unit_posyandu(): void
    {
        $ortu = $this->akun('orang_tua');
        $unit = $this->unit(['nama_pos' => 'Posyandu Mawar UAT', 'rw_dusun' => 'RW 02']);

        $this->browse(function (Browser $browser) use ($ortu, $unit) {
            $this->masuk($browser, $ortu)
                ->assertMissing('a[href$="/unit-posyandu"]');

            $this->assertDitolak($browser, '/unit-posyandu');
            $this->assertDitolak($browser, '/unit-posyandu/create');
            $this->assertDitolak($browser, "/unit-posyandu/{$unit->id}");
            $this->assertDitolak($browser, "/unit-posyandu/{$unit->id}/edit");
        });
    }
}
