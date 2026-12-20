<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\JadwalImunisasi;
use App\Models\Kipi;
use App\Models\OrangTua;
use App\Models\PemberianVitamin;
use App\Models\UnitPosyandu;
use App\Models\Vaksin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-11 Imunisasi, Pemberian Vitamin, Jadwal Imunisasi, & Portal Orang Tua.
 * Kader mengelola imunisasi/vitamin/jadwal; Orang Tua hanya melihat data balita miliknya (/anak).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P11-xx).
 */
#[Group('uat')]
#[Group('uat-pbi11')]
class UatPbi11ImunisasiTest extends DuskTestCase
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

    /** Membuat satu balita dasar. */
    private function balita(UnitPosyandu $unit, array $ubah = []): Balita
    {
        return Balita::create($ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Balita Imunisasi UAT',
            'nik' => '3273010101240011',
            'tanggal_lahir' => now()->subMonths(12)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
    }

    /** Membuat satu master vaksin dasar. */
    private function vaksin(array $ubah = []): Vaksin
    {
        return Vaksin::create($ubah + [
            'nama_vaksin' => 'Polio 2 UAT',
            'usia_pemberian_bulan' => 2,
            'dosis_ke' => 2,
            'jumlah_dosis' => '2 tetes',
        ]);
    }

    /** UAT-P11-01 */
    public function test_uat_p11_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $unit = $this->unit();
        $balita = $this->balita($unit);

        $this->browse(function (Browser $browser) use ($balita) {
            foreach ([
                '/imunisasi',
                '/imunisasi/create',
                '/pemberian-vitamin',
                '/pemberian-vitamin/create',
                '/jadwal-imunisasi',
                '/jadwal-imunisasi/create',
                '/anak',
                "/anak/{$balita->id}/imunisasi",
            ] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P11-02 */
    public function test_uat_p11_02_otorisasi_peran_pada_layanan_imunisasi_dan_portal_anak(): void
    {
        $admin = $this->akun('admin');
        $kader = $this->akun('kader');
        $ortu = $this->akun('orang_tua');
        $unit = $this->unit();
        $balita = $this->balita($unit);

        $this->browse(function (Browser $browserAdmin, Browser $browserKader, Browser $browserOrtu) use ($admin, $kader, $ortu, $balita) {
            $this->masuk($browserAdmin, $admin)
                ->assertMissing('.sidebar a[href$="/imunisasi"]')
                ->assertMissing('.sidebar a[href$="/anak"]');
            $this->assertDitolak($browserAdmin, '/imunisasi');
            $this->assertDitolak($browserAdmin, '/pemberian-vitamin');
            $this->assertDitolak($browserAdmin, '/jadwal-imunisasi');
            $this->assertDitolak($browserAdmin, '/anak');

            $this->masuk($browserKader, $kader)
                ->assertMissing('.sidebar a[href$="/anak"]');
            $this->assertDitolak($browserKader, '/anak');
            $this->assertDitolak($browserKader, "/anak/{$balita->id}/imunisasi");

            $this->masuk($browserOrtu, $ortu)
                ->assertMissing('.sidebar a[href$="/imunisasi"]');
            $this->assertDitolak($browserOrtu, '/imunisasi');
            $this->assertDitolak($browserOrtu, '/pemberian-vitamin');
            $this->assertDitolak($browserOrtu, '/jadwal-imunisasi');
        });
    }

    /** UAT-P11-03 */
    public function test_uat_p11_03_kader_mencatat_imunisasi_dan_menyelesaikan_jadwal_otomatis(): void
    {
        $kader = $this->akun('kader', ['nama' => 'Kader Imunisasi UAT']);
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $vaksin = $this->vaksin(['nama_vaksin' => 'DPT-1 UAT']);
        $jadwal = JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_jadwal' => now()->addDays(2)->toDateString(),
            'status' => 'terjadwal',
        ]);
        $tglBeri = now()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $vaksin, $tglBeri) {
            $this->masuk($browser, $kader)
                ->click('.sidebar a[href$="/imunisasi"]')
                ->waitForLocation('/imunisasi')
                ->select('balita', (string) $balita->id)
                ->waitForText('Belum ada catatan imunisasi.')
                ->clickLink('Catat Imunisasi')
                ->waitForLocation('/imunisasi/create')
                ->assertQueryStringHas('balita', (string) $balita->id)
                ->select('id_vaksin', (string) $vaksin->id);
            $this->isiTanggal($browser, 'tanggal_pemberian', $tglBeri);
            $browser->type('dosis_ke', '1')
                ->type('keterangan', 'Diberikan di lengan kiri.')
                ->press('Simpan')
                ->waitForText('Catatan imunisasi berhasil disimpan.')
                ->assertSee('DPT-1 UAT')
                ->assertSee('Kader Imunisasi UAT');
        });

        $this->assertDatabaseHas('imunisasi', [
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'dosis_ke' => 1,
        ]);
        $this->assertSame('selesai', $jadwal->fresh()->status);
    }

    /** UAT-P11-04 */
    public function test_uat_p11_04_kader_melihat_detail_mengubah_dan_menghapus_imunisasi_mengembalikan_jadwal(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $vaksin = $this->vaksin(['nama_vaksin' => 'Campak UAT']);
        $jadwal = JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_jadwal' => now()->addDays(5)->toDateString(),
            'status' => 'selesai',
        ]);
        $imun = Imunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_pemberian' => now()->subDays(3)->toDateString(),
            'dosis_ke' => 1,
            'keterangan' => 'Catatan awal.',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $balita, $imun) {
            $this->masuk($browser, $kader)
                ->visit("/imunisasi?balita={$balita->id}")
                ->click("a[href$=\"/imunisasi/{$imun->id}\"]")
                ->waitForLocation("/imunisasi/{$imun->id}")
                ->assertSee('Detail Catatan Imunisasi')
                ->assertSee('Campak UAT')
                ->clickLink('Ubah')
                ->waitForLocation("/imunisasi/{$imun->id}/edit")
                ->type('dosis_ke', '2')
                ->type('keterangan', 'Catatan diperbarui UAT.')
                ->press('Perbarui')
                ->waitForText('Catatan imunisasi berhasil diperbarui.')
                ->assertSee('Catatan diperbarui UAT.');

            $this->assertSame(2, $imun->fresh()->dosis_ke);

            $browser->click("form[action$=\"/imunisasi/{$imun->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus catatan imunisasi ini?')
                ->acceptDialog()
                ->waitForText('Catatan imunisasi berhasil dihapus.')
                ->assertSee('Belum ada catatan imunisasi.');
        });

        $this->assertDatabaseMissing('imunisasi', ['id' => $imun->id]);
        $this->assertSame('terjadwal', $jadwal->fresh()->status);
    }

    /** UAT-P11-05 */
    public function test_uat_p11_05_imunisasi_yang_memiliki_kipi_tidak_dapat_dihapus_dan_validasi_gagal(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $vaksin = $this->vaksin();
        $imun = Imunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_pemberian' => now()->subDays(2)->toDateString(),
            'id_user' => $kader->id,
        ]);
        Kipi::create([
            'id_balita' => $balita->id,
            'id_imunisasi' => $imun->id,
            'jenis_reaksi' => 'Demam ringan',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDay()->toDateString(),
            'tindak_lanjut' => 'Kompres hangat.',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $balita, $imun) {
            $this->masuk($browser, $kader)
                ->visit("/imunisasi?balita={$balita->id}")
                ->click("form[action$=\"/imunisasi/{$imun->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus catatan imunisasi ini?')
                ->acceptDialog()
                ->waitForText('Catatan imunisasi tidak dapat dihapus karena sudah memiliki data KIPI.')
                ->assertSee($imun->vaksin->nama_vaksin);

            $browser->visit("/imunisasi/create?balita={$balita->id}")
                ->press('Simpan')
                ->waitForText('Vaksin wajib dipilih.')
                ->assertSee('Tanggal pemberian wajib diisi.');

            $this->isiTanggal($browser, 'tanggal_pemberian', $balita->tanggal_lahir->copy()->subDay()->toDateString());
            $browser->script('document.querySelector(\'form[action$="/imunisasi"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Tanggal pemberian tidak boleh sebelum tanggal lahir balita.');
        });

        $this->assertDatabaseHas('imunisasi', ['id' => $imun->id]);
    }

    /** UAT-P11-06 */
    public function test_uat_p11_06_kader_crud_pemberian_vitamin_dan_validasi(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $tgl = now()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $tgl) {
            $this->masuk($browser, $kader)
                ->visit("/pemberian-vitamin/create?balita={$balita->id}")
                ->press('Simpan')
                ->waitForText('Nama vitamin wajib diisi.')
                ->assertSee('Tanggal pemberian wajib diisi.');

            $browser->type('nama_vitamin', 'Vitamin A Biru UAT')
                ->type('dosis', '100.000 IU');
            $this->isiTanggal($browser, 'tanggal_pemberian', $tgl);
            $browser->type('keterangan', 'Pemberian rutin.')
                ->press('Simpan')
                ->waitForText('Catatan pemberian vitamin berhasil disimpan.')
                ->assertSee('Vitamin A Biru UAT');

            $vit = PemberianVitamin::where('nama_vitamin', 'Vitamin A Biru UAT')->firstOrFail();

            $browser->click("a[href$=\"/pemberian-vitamin/{$vit->id}/edit\"]")
                ->waitForLocation("/pemberian-vitamin/{$vit->id}/edit")
                ->type('nama_vitamin', 'Vitamin A Merah UAT')
                ->type('dosis', '200.000 IU')
                ->press('Perbarui')
                ->waitForText('Catatan pemberian vitamin berhasil diperbarui.')
                ->assertSee('Vitamin A Merah UAT');

            $this->assertSame('Vitamin A Merah UAT', $vit->fresh()->nama_vitamin);

            $browser->click("form[action$=\"/pemberian-vitamin/{$vit->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus catatan pemberian vitamin ini?')
                ->acceptDialog()
                ->waitForText('Catatan pemberian vitamin berhasil dihapus.')
                ->assertSee('Belum ada catatan pemberian vitamin.');
        });

        $this->assertSame(0, PemberianVitamin::count());
    }

    /** UAT-P11-07 */
    public function test_uat_p11_07_kader_crud_jadwal_imunisasi_dan_buat_jadwal_otomatis(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit, ['tanggal_lahir' => now()->subMonths(6)->toDateString()]);
        $vaksinPast = $this->vaksin(['nama_vaksin' => 'HB0 UAT', 'usia_pemberian_bulan' => 0, 'dosis_ke' => 1]);
        $vaksinFuture = $this->vaksin(['nama_vaksin' => 'Campak 9 Bln UAT', 'usia_pemberian_bulan' => 9, 'dosis_ke' => 1]);

        $this->browse(function (Browser $browser) use ($kader, $balita, $vaksinPast, $vaksinFuture) {
            $this->masuk($browser, $kader)
                ->visit("/jadwal-imunisasi?balita={$balita->id}")
                ->press('Buat Otomatis')
                ->assertDialogOpened('Buat jadwal otomatis dari master vaksin? Jadwal yang sudah ada tidak akan digandakan.')
                ->acceptDialog()
                ->waitForText('Berhasil membuat 2 jadwal imunisasi otomatis.')
                ->assertSee('HB0 UAT')
                ->assertSee('Terlewat')
                ->assertSee('Campak 9 Bln UAT')
                ->assertSee('Terjadwal');

            // Jalankan ulang buat otomatis: tidak menggandakan jadwal yang sudah ada.
            $browser->press('Buat Otomatis')
                ->assertDialogOpened('Buat jadwal otomatis dari master vaksin? Jadwal yang sudah ada tidak akan digandakan.')
                ->acceptDialog()
                ->waitForText('Berhasil membuat 0 jadwal imunisasi otomatis.');

            $jadwal = JadwalImunisasi::where('id_balita', $balita->id)
                ->where('id_vaksin', $vaksinFuture->id)
                ->firstOrFail();

            $browser->click("a[href$=\"/jadwal-imunisasi/{$jadwal->id}/edit\"]")
                ->waitForLocation("/jadwal-imunisasi/{$jadwal->id}/edit")
                ->select('status', 'selesai')
                ->press('Perbarui')
                ->waitForText('Jadwal imunisasi berhasil diperbarui.')
                ->assertSee('Selesai');

            $this->assertSame('selesai', $jadwal->fresh()->status);

            $browser->click("form[action$=\"/jadwal-imunisasi/{$jadwal->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus jadwal imunisasi ini?')
                ->acceptDialog()
                ->waitForText('Jadwal imunisasi berhasil dihapus.')
                ->assertDontSee('Campak 9 Bln UAT');
        });

        $this->assertSame(1, JadwalImunisasi::where('id_balita', $balita->id)->where('id_vaksin', $vaksinPast->id)->count());
    }

    /** UAT-P11-08 */
    public function test_uat_p11_08_orang_tua_melihat_anak_sendiri_dan_ditolak_melihat_anak_lain(): void
    {
        $kader = $this->akun('kader');
        $ortuUser = $this->akun('orang_tua');
        $unit = $this->unit();
        $anakSendiri = $this->balita($unit, ['nama' => 'Anak Sendiri UAT', 'nik' => '3273010101240051']);
        $anakLain = $this->balita($unit, ['nama' => 'Anak Orang Lain UAT', 'nik' => '3273010101240052']);

        $profil = OrangTua::create([
            'id_user' => $ortuUser->id,
            'nama' => $ortuUser->nama,
            'nik' => '3273014402900051',
            'hubungan' => 'ibu',
        ]);
        $profil->balita()->attach($anakSendiri->id);

        $vaksin = $this->vaksin(['nama_vaksin' => 'PCV 1 UAT']);
        JadwalImunisasi::create([
            'id_balita' => $anakSendiri->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_jadwal' => now()->addDays(4)->toDateString(),
            'status' => 'terjadwal',
        ]);
        Imunisasi::create([
            'id_balita' => $anakSendiri->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_pemberian' => now()->subDays(5)->toDateString(),
            'dosis_ke' => 1,
            'id_user' => $kader->id,
        ]);
        PemberianVitamin::create([
            'id_balita' => $anakSendiri->id,
            'nama_vitamin' => 'Vitamin A UAT',
            'tanggal_pemberian' => now()->subDays(5)->toDateString(),
            'dosis' => '100.000 IU',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($ortuUser, $anakSendiri, $anakLain) {
            $this->masuk($browser, $ortuUser)
                ->click('.sidebar a[href$="/anak"]')
                ->waitForLocation('/anak')
                ->assertSee('Anak Sendiri UAT')
                ->assertDontSee('Anak Orang Lain UAT')
                ->clickLink('Lihat Imunisasi')
                ->waitForLocation("/anak/{$anakSendiri->id}/imunisasi")
                ->assertSee('Jadwal imunisasi berikutnya:')
                ->assertSee('PCV 1 UAT')
                ->assertSee('Vitamin A UAT');

            $this->assertDitolak($browser, "/anak/{$anakLain->id}/imunisasi");
        });
    }
}
