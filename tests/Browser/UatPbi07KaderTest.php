<?php

namespace Tests\Browser;

use App\Models\AbsensiKader;
use App\Models\JadwalKegiatan;
use App\Models\Kader;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-07 Data Kader (FR-09).
 * Hanya Admin yang mengelola data kader; Kader dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P7-xx).
 */
#[Group('uat')]
#[Group('uat-pbi7')]
class UatPbi07KaderTest extends DuskTestCase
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

    /** Membuat satu data kader dasar. */
    private function kaderData(UnitPosyandu $unit, array $ubah = []): Kader
    {
        return Kader::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Siti Aminah UAT',
            'nik' => '3273015001900001',
            'jenis_kelamin' => 'P',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ]);
    }

    /** UAT-P7-01 */
    public function test_uat_p7_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $unit = $this->unit();
        $kader = $this->kaderData($unit);

        $this->browse(function (Browser $browser) use ($kader) {
            foreach (['/kader', '/kader/create', "/kader/{$kader->id}", "/kader/{$kader->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P7-02 */
    public function test_uat_p7_02_kader_dan_orang_tua_ditolak_mengakses_data_kader(): void
    {
        $kaderUser = $this->akun('kader');
        $ortuUser = $this->akun('orang_tua');
        $unit = $this->unit();
        $kader = $this->kaderData($unit);

        $this->browse(function (Browser $browserKader, Browser $browserOrtu) use ($kaderUser, $ortuUser, $kader) {
            foreach ([[$browserKader, $kaderUser], [$browserOrtu, $ortuUser]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertDontSeeIn('.sidebar', 'Data Kader');

                $this->assertDitolak($browser, '/kader');
                $this->assertDitolak($browser, '/kader/create');
                $this->assertDitolak($browser, "/kader/{$kader->id}");
                $this->assertDitolak($browser, "/kader/{$kader->id}/edit");
            }
        });
    }

    /** UAT-P7-03 */
    public function test_uat_p7_03_admin_membuka_daftar_dan_detail_beserta_riwayat_kehadiran(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $kader = $this->kaderData($unit, ['nama' => 'Rina Kader Detail UAT']);
        $jadwal = JadwalKegiatan::create([
            'id_unit' => $unit->id,
            'nama_kegiatan' => 'Penimbangan Bulanan UAT',
            'jenis_kegiatan' => 'penimbangan',
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
        ]);
        AbsensiKader::create([
            'id_jadwal' => $jadwal->id,
            'id_kader' => $kader->id,
            'status' => 'hadir',
            'dicatat_pada' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kader) {
            $this->masuk($browser, $admin)
                ->click('.sidebar a[href$="/kader"]')
                ->waitForLocation('/kader')
                ->assertSee('Data Kader')
                ->assertSee('Rina Kader Detail UAT')
                ->click("a[href$=\"/kader/{$kader->id}\"]")
                ->waitForLocation("/kader/{$kader->id}")
                ->assertSee('Detail Kader')
                ->assertSee('Rina Kader Detail UAT')
                ->assertSee('3273015001900001')
                ->assertSee('Riwayat Kehadiran')
                ->assertSee('Penimbangan Bulanan UAT')
                ->assertSee('Hadir');
        });
    }

    /** UAT-P7-04 */
    public function test_uat_p7_04_admin_mencari_dan_menyaring_kader_berdasarkan_unit_dan_status(): void
    {
        $admin = $this->akun('admin');
        $unitA = $this->unit(['nama_pos' => 'Posyandu Anggrek UAT', 'rw_dusun' => 'RW 01']);
        $unitB = $this->unit(['nama_pos' => 'Posyandu Kenanga UAT', 'rw_dusun' => 'RW 02']);
        $this->kaderData($unitA, ['nama' => 'Budi Aktif UAT', 'nik' => '3273011101900011', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $this->kaderData($unitB, ['nama' => 'Dewi Nonaktif UAT', 'nik' => '3273012202900022', 'status' => 'nonaktif']);

        $this->browse(function (Browser $browser) use ($admin, $unitB) {
            $this->masuk($browser, $admin)
                ->visit('/kader')
                ->type('cari', 'Budi')
                ->press('Filter');
            $this->tungguQuery($browser, 'cari=Budi')
                ->assertSee('Budi Aktif UAT')
                ->assertDontSee('Dewi Nonaktif UAT');

            $browser->clickLink('Reset')
                ->waitForLocation('/kader')
                ->select('id_unit', (string) $unitB->id)
                ->select('status', 'nonaktif')
                ->press('Filter');
            $this->tungguQuery($browser, 'status=nonaktif')
                ->assertSee('Dewi Nonaktif UAT')
                ->assertDontSee('Budi Aktif UAT');
        });
    }

    /** UAT-P7-05 */
    public function test_uat_p7_05_admin_menambah_kader_beserta_akun_login_opsional(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();

        $this->browse(function (Browser $browser) use ($admin, $unit) {
            $this->masuk($browser, $admin)
                ->visit('/kader')
                ->clickLink('Tambah Kader')
                ->waitForLocation('/kader/create')
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Kader Baru Akun UAT')
                ->type('nik', '3273015505920005')
                ->select('jenis_kelamin', 'P')
                ->type('no_hp', '081377778888')
                ->select('id_unit', (string) $unit->id)
                ->select('status', 'aktif')
                ->type('email', 'kader.baru.akun@example.com')
                ->type('username', 'kader_baru_akun')
                ->type('password', 'password123')
                ->press('Simpan')
                ->waitForText('Data kader berhasil ditambahkan.')
                ->assertPathIs('/kader')
                ->assertSee('Kader Baru Akun UAT');
        });

        $user = User::where('username', 'kader_baru_akun')->firstOrFail();
        $this->assertSame('kader', $user->role);
        $this->assertDatabaseHas('kader', [
            'nama' => 'Kader Baru Akun UAT',
            'nik' => '3273015505920005',
            'id_user' => $user->id,
        ]);
    }

    /** UAT-P7-06 */
    public function test_uat_p7_06_admin_mengubah_data_dan_toggle_status_kader(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $kader = $this->kaderData($unit, ['nama' => 'Kader Lama UAT', 'status' => 'aktif']);

        $this->browse(function (Browser $browser) use ($admin, $kader) {
            $this->masuk($browser, $admin)
                ->visit('/kader')
                ->click("a[href$=\"/kader/{$kader->id}/edit\"]")
                ->waitForLocation("/kader/{$kader->id}/edit")
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Kader Diubah UAT')
                ->type('no_hp', '089911223344')
                ->press('Perbarui')
                ->waitForText('Data kader berhasil diperbarui.')
                ->assertPathIs('/kader')
                ->assertSee('Kader Diubah UAT')
                ->click("form[action$=\"/kader/{$kader->id}/toggle-status\"] button")
                ->waitForText('Kader Kader Diubah UAT berhasil dinonaktifkan.')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Nonaktif');
                });
        });

        $segar = $kader->fresh();
        $this->assertSame('Kader Diubah UAT', $segar->nama);
        $this->assertSame('nonaktif', $segar->status);
    }

    /** UAT-P7-07 */
    public function test_uat_p7_07_admin_menghapus_kader_tetap_mempertahankan_akun_user(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $userKader = $this->akun('kader');
        $kader = $this->kaderData($unit, [
            'id_user' => $userKader->id,
            'nama' => 'Kader Dihapus UAT',
            'nik' => '3273015505920077',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kader) {
            $this->masuk($browser, $admin)
                ->visit('/kader')
                ->click("form[action$=\"/kader/{$kader->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data kader Kader Dihapus UAT? Tindakan ini tidak dapat dibatalkan.')
                ->dismissDialog()
                ->assertSee('Kader Dihapus UAT')
                ->click("form[action$=\"/kader/{$kader->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data kader Kader Dihapus UAT? Tindakan ini tidak dapat dibatalkan.')
                ->acceptDialog()
                ->waitForText('Data kader berhasil dihapus.')
                ->assertDontSee('Kader Dihapus UAT');
        });

        $this->assertDatabaseMissing('kader', ['id' => $kader->id]);
        $this->assertDatabaseHas('users', ['id' => $userKader->id]);
    }

    /** UAT-P7-08 */
    public function test_uat_p7_08_form_kader_menolak_input_kosong_dan_nik_tidak_valid_atau_duplikat(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $sudahAda = $this->kaderData($unit, ['nik' => '3273015001900099']);

        $this->browse(function (Browser $browser) use ($admin, $unit, $sudahAda) {
            $this->masuk($browser, $admin)
                ->visit('/kader/create')
                ->waitFor('input[name="nama"]')
                ->press('Simpan')
                ->waitForText('Nama kader wajib diisi.')
                ->assertSee('NIK wajib diisi.')
                ->assertSee('Jenis kelamin wajib dipilih.')
                ->assertSee('Nomor HP wajib diisi.')
                ->assertSee('Unit posyandu wajib dipilih.')
                ->assertPathIs('/kader/create');

            $browser->type('nama', 'Calon Kader UAT')
                ->type('nik', '12345')
                ->select('jenis_kelamin', 'P')
                ->type('no_hp', '081234567890')
                ->select('id_unit', (string) $unit->id)
                ->press('Simpan')
                ->waitForText('NIK harus tepat 16 digit angka.')
                ->assertInputValue('nama', 'Calon Kader UAT');

            $browser->type('nik', $sudahAda->nik)
                ->press('Simpan')
                ->waitForText('NIK sudah terdaftar untuk kader lain.')
                ->assertPathIs('/kader/create');
        });

        $this->assertSame(1, Kader::count());
    }
}
