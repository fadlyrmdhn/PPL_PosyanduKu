<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\Kader;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-00 Manajemen Pengguna (Admin Users).
 * Hanya Admin yang mengelola akun pengguna; Kader dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P0-xx).
 */
#[Group('uat')]
#[Group('uat-pbi0')]
class UatPbi00KelolaPenggunaTest extends DuskTestCase
{
    use DatabaseMigrations;
    use SkenarioUat;

    /** Membuat satu unit posyandu dasar untuk fixture relasi kader/ibu hamil. */
    private function unit(array $ubah = []): UnitPosyandu
    {
        return UnitPosyandu::create($ubah + [
            'nama_pos' => 'Posyandu Melati UAT',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    /** Membuat satu profil kader yang belum tertaut ke akun login. */
    private function kaderProfil(UnitPosyandu $unit, array $ubah = []): Kader
    {
        return Kader::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Kader Tertaut UAT',
            'nik' => '3273015501900001',
            'jenis_kelamin' => 'P',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ]);
    }

    /** UAT-P0-01 */
    public function test_uat_p0_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            foreach (['/admin/users', '/admin/users/create', "/admin/users/{$admin->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P0-02 */
    public function test_uat_p0_02_role_non_admin_ditolak_mengakses_kelola_pengguna(): void
    {
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');

        $this->browse(function (Browser $browserKader, Browser $browserOrtu) use ($kader, $ortu) {
            foreach ([[$browserKader, $kader], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('a[href$="/admin/users"]');
                $this->assertDitolak($browser, '/admin/users');
                $this->assertDitolak($browser, '/admin/users/create');
                $this->assertDitolak($browser, "/admin/users/{$akun->id}/edit");
            }
        });
    }

    /** UAT-P0-03 */
    public function test_uat_p0_03_admin_membuka_menu_dan_melihat_ringkasan_serta_daftar_pengguna(): void
    {
        $admin = $this->akun('admin');
        $this->akun('kader', ['nama' => 'Kader Sari UAT']);
        $this->akun('orang_tua', ['nama' => 'Ibu Rina UAT']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->assertSeeIn('.sidebar', 'PENGATURAN')
                ->assertSeeIn('.sidebar', 'Kelola Pengguna')
                ->click('a[href$="/admin/users"]')
                ->waitForLocation('/admin/users')
                ->assertSee('Kelola Pengguna')
                ->assertSee('Total Akun')
                ->assertSee('Admin')
                ->assertSee('Kader')
                ->assertSee('Orang Tua/Wali')
                ->assertSee('Tambah Akun')
                ->assertPresent('button[title="Tidak dapat menghapus akun yang sedang aktif login"][disabled]')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('UAT Admin')
                        ->assertSee('Anda')
                        ->assertSee('Kader Sari UAT')
                        ->assertSee('Ibu Rina UAT');
                });
        });
    }

    /** UAT-P0-04 */
    public function test_uat_p0_04_admin_mencari_dan_menyaring_pengguna_berdasarkan_peran(): void
    {
        $admin = $this->akun('admin');
        $this->akun('kader', ['nama' => 'Kader Filter UAT', 'username' => 'kader_filter_uat']);
        $this->akun('orang_tua', ['nama' => 'Ortu Filter UAT', 'username' => 'ortu_filter_uat']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users')
                ->type('q', 'kader_filter_uat')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=kader_filter_uat')
                ->assertSee('Kader Filter UAT')
                ->assertDontSee('Ortu Filter UAT');

            $browser->click('a[title="Reset filter"]')
                ->waitForLocation('/admin/users')
                ->select('role', 'orang_tua')
                ->press('Cari');
            $this->tungguQuery($browser, 'role=orang_tua')
                ->assertSee('Ortu Filter UAT')
                ->assertDontSee('Kader Filter UAT');

            $browser->visit('/admin/users')
                ->click('a[href$="role=kader"]');
            $this->tungguQuery($browser, 'role=kader')
                ->assertSee('Kader Filter UAT')
                ->assertDontSee('Ortu Filter UAT');
        });
    }

    /** UAT-P0-05 */
    public function test_uat_p0_05_admin_menambah_pengguna_dan_menautkan_profil_kader(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $kaderProfil = $this->kaderProfil($unit);

        $this->browse(function (Browser $browser) use ($admin, $kaderProfil) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users')
                ->clickLink('Tambah Akun')
                ->waitForLocation('/admin/users/create')
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Kader Baru UAT')
                ->type('username', 'kader_baru_uat')
                ->type('email', 'kader.baru.uat@example.com')
                ->select('role', 'kader')
                ->type('password', 'rahasia123')
                ->type('password_confirmation', 'rahasia123')
                ->select('kader_id', (string) $kaderProfil->id)
                ->press('Simpan Akun')
                ->waitForText('Akun pengguna berhasil ditambahkan.')
                ->assertPathIs('/admin/users')
                ->with('table', function (Browser $tabel) use ($kaderProfil) {
                    $tabel->assertSee('Kader Baru UAT')
                        ->assertSee('kader_baru_uat')
                        ->assertSee($kaderProfil->nama);
                });
        });

        $dibuat = User::where('username', 'kader_baru_uat')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'id' => $dibuat->id,
            'nama' => 'Kader Baru UAT',
            'email' => 'kader.baru.uat@example.com',
            'role' => 'kader',
        ]);
        $this->assertSame($dibuat->id, $kaderProfil->fresh()->id_user);
    }

    /** UAT-P0-06 */
    public function test_uat_p0_06_admin_mengubah_pengguna_tanpa_mengubah_kata_sandi(): void
    {
        $admin = $this->akun('admin');
        $target = $this->akun('kader', [
            'nama' => 'Nama Sebelum Ubah UAT',
            'username' => 'target_ubah_uat',
            'email' => 'target.ubah@example.com',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $target) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users')
                ->click("a[href$=\"/admin/users/{$target->id}/edit\"]")
                ->waitForLocation("/admin/users/{$target->id}/edit")
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Nama Sesudah Ubah UAT')
                ->select('role', 'orang_tua')
                ->press('Simpan Perubahan')
                ->waitForText('Akun pengguna berhasil diperbarui.')
                ->assertPathIs('/admin/users')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Nama Sesudah Ubah UAT')->assertSee('Orang Tua');
                });
        });

        $segar = $target->fresh();
        $this->assertSame('Nama Sesudah Ubah UAT', $segar->nama);
        $this->assertSame('orang_tua', $segar->role);
        $this->assertTrue(Hash::check('password', $segar->password));
    }

    /** UAT-P0-07 */
    public function test_uat_p0_07_admin_menghapus_pengguna_setelah_konfirmasi(): void
    {
        $admin = $this->akun('admin');
        $target = $this->akun('orang_tua', ['nama' => 'Akun Akan Dihapus UAT']);

        $this->browse(function (Browser $browser) use ($admin, $target) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users')
                ->click("form[action$=\"/admin/users/{$target->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus akun pengguna Akun Akan Dihapus UAT?')
                ->dismissDialog()
                ->assertSee('Akun Akan Dihapus UAT')
                ->click("form[action$=\"/admin/users/{$target->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus akun pengguna Akun Akan Dihapus UAT?')
                ->acceptDialog()
                ->waitForText('Akun pengguna berhasil dihapus.')
                ->assertDontSee('Akun Akan Dihapus UAT');
        });

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    /** UAT-P0-08 */
    public function test_uat_p0_08_akun_dengan_riwayat_layanan_tidak_dapat_dihapus(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader', ['nama' => 'Kader Berriwayat UAT']);
        $unit = $this->unit();
        $ibu = IbuHamil::factory()->create(['id_unit' => $unit->id]);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kader) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users')
                ->click("form[action$=\"/admin/users/{$kader->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus akun pengguna Kader Berriwayat UAT?')
                ->acceptDialog()
                ->waitForText('Akun tidak dapat dihapus karena masih memiliki riwayat pencatatan layanan.')
                ->assertSee('Kader Berriwayat UAT');
        });

        $this->assertDatabaseHas('users', ['id' => $kader->id]);
    }

    /** UAT-P0-09 */
    public function test_uat_p0_09_form_menolak_input_kosong_sandi_pendek_dan_duplikat(): void
    {
        $admin = $this->akun('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->visit('/admin/users/create')
                ->waitFor('input[name="nama"]');

            // Nonaktifkan validasi native HTML5 agar pesan validasi sisi server tampil di UI.
            $browser->script('document.querySelector(\'form[action$="/admin/users"]\').noValidate = true;');
            $browser->press('Simpan Akun')
                ->waitForText('Nama lengkap wajib diisi.')
                ->assertSee('Username wajib diisi.')
                ->assertSee('Email wajib diisi.')
                ->assertSee('Peran pengguna wajib dipilih.')
                ->assertSee('Kata sandi wajib diisi.')
                ->assertPathIs('/admin/users/create');

            $browser->type('nama', 'Calon Akun UAT')
                ->type('username', $admin->username)
                ->type('email', $admin->email)
                ->select('role', 'kader')
                ->type('password', '123')
                ->type('password_confirmation', '123');
            $browser->script('document.querySelector(\'form[action$="/admin/users"]\').noValidate = true;');
            $browser->press('Simpan Akun')
                ->waitForText('Username sudah digunakan oleh akun lain.')
                ->assertSee('Email sudah terdaftar pada akun lain.')
                ->assertSee('Kata sandi minimal 8 karakter.')
                ->assertInputValue('nama', 'Calon Akun UAT');

            $browser->type('username', 'calon_unik_uat')
                ->type('email', 'calon.unik.uat@example.com')
                ->type('password', 'rahasia123')
                ->type('password_confirmation', 'tidaksama');
            $browser->script('document.querySelector(\'form[action$="/admin/users"]\').noValidate = true;');
            $browser->press('Simpan Akun')
                ->waitForText('Konfirmasi kata sandi tidak cocok.')
                ->assertInputValue('username', 'calon_unik_uat');
        });

        $this->assertSame(1, User::count());
    }
}
