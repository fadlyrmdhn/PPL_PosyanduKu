<?php

namespace Tests\Browser;

use App\Models\AbsensiKader;
use App\Models\JadwalKegiatan;
use App\Models\Kader;
use App\Models\UnitPosyandu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-08 Jadwal Kegiatan & Absensi Kader (FR-10).
 * Admin mengelola jadwal & melihat rekap; Kader melihat jadwal & mencatat kehadirannya sendiri; Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P8-xx).
 */
#[Group('uat')]
#[Group('uat-pbi8')]
class UatPbi08JadwalTest extends DuskTestCase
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

    /** Membuat satu jadwal kegiatan dasar. */
    private function jadwal(UnitPosyandu $unit, array $ubah = []): JadwalKegiatan
    {
        return JadwalKegiatan::create($ubah + [
            'id_unit' => $unit->id,
            'nama_kegiatan' => 'Posyandu Rutin UAT',
            'jenis_kegiatan' => 'penimbangan',
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '11:00',
            'keterangan' => 'Kegiatan bulanan posyandu.',
        ]);
    }

    /** Membuat profil kader yang terhubung ke user dan unit. */
    private function kaderProfil(UnitPosyandu $unit, int $userId, array $ubah = []): Kader
    {
        return Kader::create($ubah + [
            'id_user' => $userId,
            'id_unit' => $unit->id,
            'nama' => 'Kader Hadir UAT',
            'nik' => '3273015001900010',
            'jenis_kelamin' => 'P',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ]);
    }

    /** UAT-P8-01 */
    public function test_uat_p8_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $unit = $this->unit();
        $jadwal = $this->jadwal($unit);

        $this->browse(function (Browser $browser) use ($jadwal) {
            foreach ([
                '/jadwal',
                '/jadwal/create',
                "/jadwal/{$jadwal->id}",
                "/jadwal/{$jadwal->id}/edit",
                '/absensi',
                "/jadwal/{$jadwal->id}/absensi",
                '/absensi/rekap',
            ] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P8-02 */
    public function test_uat_p8_02_admin_dan_kader_membuka_jadwal_dan_admin_menyaring_data(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $unitA = $this->unit(['nama_pos' => 'Posyandu Anggrek UAT', 'rw_dusun' => 'RW 01']);
        $unitB = $this->unit(['nama_pos' => 'Posyandu Dahlia UAT', 'rw_dusun' => 'RW 02']);
        $this->kaderProfil($unitA, $kader->id);

        $jadwalImun = $this->jadwal($unitA, ['nama_kegiatan' => 'Pekan Imunisasi UAT', 'jenis_kegiatan' => 'imunisasi']);
        $this->jadwal($unitB, ['nama_kegiatan' => 'Penyuluhan Gizi UAT', 'jenis_kegiatan' => 'penyuluhan']);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader) use ($admin, $kader, $unitA, $jadwalImun) {
            $this->masuk($browserAdmin, $admin)
                ->click('.sidebar a[href$="/jadwal"]')
                ->waitForLocation('/jadwal')
                ->assertSee('Tambah Jadwal')
                ->select('id_unit', (string) $unitA->id)
                ->select('jenis', 'imunisasi')
                ->press('Filter');
            $this->tungguQuery($browserAdmin, 'jenis=imunisasi')
                ->assertSee('Pekan Imunisasi UAT')
                ->assertDontSee('Penyuluhan Gizi UAT')
                ->click("a[href$=\"/jadwal/{$jadwalImun->id}\"]")
                ->waitForLocation("/jadwal/{$jadwalImun->id}")
                ->assertSee('Daftar Kehadiran Kader');

            $this->masuk($browserKader, $kader)
                ->visit('/jadwal')
                ->assertDontSee('Tambah Jadwal')
                ->assertSee('Pekan Imunisasi UAT');
        });
    }

    /** UAT-P8-03 */
    public function test_uat_p8_03_admin_menambah_mengubah_dan_menghapus_jadwal_kegiatan(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();
        $tanggal = now()->addDays(2)->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $unit, $tanggal) {
            $this->masuk($browser, $admin)
                ->visit('/jadwal')
                ->clickLink('Tambah Jadwal')
                ->waitForLocation('/jadwal/create')
                ->waitFor('input[name="nama_kegiatan"]')
                ->type('nama_kegiatan', 'Imunisasi Terpadu UAT')
                ->select('jenis_kegiatan', 'imunisasi')
                ->select('id_unit', (string) $unit->id);
            $this->isiTanggal($browser, 'tanggal', $tanggal);
            $this->isiTanggal($browser, 'waktu_mulai', '08:30');
            $this->isiTanggal($browser, 'waktu_selesai', '11:30');
            $browser->type('keterangan', 'Bawa buku KIA.')
                ->press('Simpan')
                ->waitForText('Jadwal kegiatan berhasil ditambahkan.')
                ->assertPathIs('/jadwal')
                ->assertSee('Imunisasi Terpadu UAT');

            $dibuat = JadwalKegiatan::where('nama_kegiatan', 'Imunisasi Terpadu UAT')->firstOrFail();

            $browser->click("a[href$=\"/jadwal/{$dibuat->id}/edit\"]")
                ->waitForLocation("/jadwal/{$dibuat->id}/edit")
                ->waitFor('input[name="nama_kegiatan"]')
                ->type('nama_kegiatan', 'Imunisasi Terpadu Revisi UAT')
                ->select('jenis_kegiatan', 'penyuluhan')
                ->press('Perbarui')
                ->waitForText('Jadwal kegiatan berhasil diperbarui.')
                ->assertPathIs('/jadwal')
                ->assertSee('Imunisasi Terpadu Revisi UAT');

            $browser->click("form[action$=\"/jadwal/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus jadwal Imunisasi Terpadu Revisi UAT? Semua data absensi terkait ikut terhapus.')
                ->acceptDialog()
                ->waitForText('Jadwal kegiatan berhasil dihapus.')
                ->assertDontSee('Imunisasi Terpadu Revisi UAT');
        });

        $this->assertSame(0, JadwalKegiatan::count());
    }

    /** UAT-P8-04 */
    public function test_uat_p8_04_form_jadwal_menolak_input_kosong_dan_waktu_selesai_lebih_kecil(): void
    {
        $admin = $this->akun('admin');
        $unit = $this->unit();

        $this->browse(function (Browser $browser) use ($admin, $unit) {
            $this->masuk($browser, $admin)
                ->visit('/jadwal/create')
                ->waitFor('input[name="nama_kegiatan"]')
                ->press('Simpan')
                ->waitForText('Nama kegiatan wajib diisi.')
                ->assertSee('Jenis kegiatan wajib dipilih.')
                ->assertSee('Unit posyandu wajib dipilih.')
                ->assertSee('Tanggal wajib diisi.')
                ->assertSee('Waktu mulai wajib diisi.')
                ->assertSee('Waktu selesai wajib diisi.');

            $browser->type('nama_kegiatan', 'Jadwal Waktu Salah UAT')
                ->select('jenis_kegiatan', 'penimbangan')
                ->select('id_unit', (string) $unit->id);
            $this->isiTanggal($browser, 'tanggal', now()->toDateString());
            $this->isiTanggal($browser, 'waktu_mulai', '11:00');
            $this->isiTanggal($browser, 'waktu_selesai', '09:00');
            $browser->press('Simpan')
                ->waitForText('Waktu selesai harus lebih besar dari waktu mulai.')
                ->assertInputValue('nama_kegiatan', 'Jadwal Waktu Salah UAT');
        });

        $this->assertSame(0, JadwalKegiatan::count());
    }

    /** UAT-P8-05 */
    public function test_uat_p8_05_kader_mencatat_mengubah_kehadiran_dan_admin_melihat_rekap(): void
    {
        $admin = $this->akun('admin');
        $kaderUser = $this->akun('kader');
        $unit = $this->unit();
        $kaderProfil = $this->kaderProfil($unit, $kaderUser->id);
        $jadwal = $this->jadwal($unit, ['nama_kegiatan' => 'Posyandu Absensi UAT']);

        $this->browse(function (Browser $browserKader, Browser $browserAdmin) use ($kaderUser, $admin, $jadwal, $kaderProfil) {
            $this->masuk($browserKader, $kaderUser)
                ->click('.sidebar a[href$="/absensi"]')
                ->waitForLocation('/absensi')
                ->assertSee('Posyandu Absensi UAT')
                ->assertSee('Belum dicatat')
                ->click("a[href$=\"/jadwal/{$jadwal->id}/absensi\"]")
                ->waitForLocation("/jadwal/{$jadwal->id}/absensi")
                ->click('label[for="status_hadir"]')
                ->type('keterangan', 'Datang tepat waktu.')
                ->press('Simpan Kehadiran')
                ->waitForText('Kehadiran berhasil dicatat.')
                ->assertPathIs('/absensi')
                ->assertSee('Hadir');

            // Update kehadiran lewat tombol ubah pada jadwal yang sama.
            $browserKader->click("a[href$=\"/jadwal/{$jadwal->id}/absensi\"]")
                ->waitForLocation("/jadwal/{$jadwal->id}/absensi")
                ->waitForText('Anda sudah mencatat kehadiran sebagai')
                ->assertSee('Perbarui Kehadiran')
                ->click('label[for="status_izin"]')
                ->type('keterangan', 'Izin mendadak.')
                ->press('Perbarui Kehadiran')
                ->waitForText('Kehadiran berhasil dicatat.')
                ->assertSee('Izin');

            // Admin melihat rekap kehadiran kader dan detail jadwal.
            $this->masuk($browserAdmin, $admin)
                ->click('.sidebar a[href$="/absensi/rekap"]')
                ->waitForLocation('/absensi/rekap')
                ->assertSee('Rekap Kehadiran Kader')
                ->assertSee($kaderProfil->nama)
                ->visit("/jadwal/{$jadwal->id}")
                ->assertSee('1 tercatat')
                ->assertSee('Izin mendadak.');
        });

        $this->assertDatabaseHas('absensi_kader', [
            'id_jadwal' => $jadwal->id,
            'id_kader' => $kaderProfil->id,
            'status' => 'izin',
            'keterangan' => 'Izin mendadak.',
        ]);
    }

    /** UAT-P8-06 */
    public function test_uat_p8_06_kader_tanpa_profil_dan_kader_unit_lain_serta_non_berhak_ditolak(): void
    {
        $admin = $this->akun('admin');
        $kaderTanpaProfil = $this->akun('kader', ['username' => 'kader_kosong_uat']);
        $kaderUnitLainUser = $this->akun('kader', ['username' => 'kader_lain_uat']);
        $ortu = $this->akun('orang_tua');

        $unitA = $this->unit(['nama_pos' => 'Posyandu A UAT', 'rw_dusun' => 'RW 01']);
        $unitB = $this->unit(['nama_pos' => 'Posyandu B UAT', 'rw_dusun' => 'RW 02']);
        $this->kaderProfil($unitA, $kaderUnitLainUser->id, ['nik' => '3273015001900098']);
        $jadwalUnitB = $this->jadwal($unitB, ['nama_kegiatan' => 'Jadwal Unit B UAT']);

        $this->browse(function (Browser $browserAdmin, Browser $browserKaderKosong, Browser $browserKaderLain, Browser $browserOrtu) use ($admin, $kaderTanpaProfil, $kaderUnitLainUser, $ortu, $jadwalUnitB) {
            // Admin ditolak mengakses route catat absensi kader.
            $this->masuk($browserAdmin, $admin);
            $this->assertDitolak($browserAdmin, '/absensi');
            $this->assertDitolak($browserAdmin, "/jadwal/{$jadwalUnitB->id}/absensi");

            // Kader tanpa profil dialihkan ke beranda kader dengan pesan error.
            $this->masuk($browserKaderKosong, $kaderTanpaProfil)
                ->visit('/absensi')
                ->waitForLocation('/beranda/kader')
                ->assertSee('Profil kader tidak ditemukan untuk akun Anda.');
            $this->assertDitolak($browserKaderKosong, '/jadwal/create');
            $this->assertDitolak($browserKaderKosong, '/absensi/rekap');

            // Kader unit A ditolak absen pada jadwal unit B.
            $this->masuk($browserKaderLain, $kaderUnitLainUser);
            $this->assertDitolak($browserKaderLain, "/jadwal/{$jadwalUnitB->id}/absensi");

            // Orang tua ditolak di seluruh endpoint jadwal & absensi.
            $this->masuk($browserOrtu, $ortu)
                ->assertMissing('.sidebar a[href$="/jadwal"]');
            $this->assertDitolak($browserOrtu, '/jadwal');
            $this->assertDitolak($browserOrtu, '/absensi');
            $this->assertDitolak($browserOrtu, '/absensi/rekap');
        });
    }
}
