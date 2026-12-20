<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Kipi;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-12 Data KIPI (Kejadian Ikutan Pasca Imunisasi).
 * Hanya Kader yang mengelola dan merekap data KIPI; Admin dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P12-xx).
 */
#[Group('uat')]
#[Group('uat-pbi12')]
class UatPbi12KipiTest extends DuskTestCase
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
            'nama' => 'Balita KIPI UAT',
            'nik' => '3273010101240012',
            'tanggal_lahir' => '2024-01-01',
            'jenis_kelamin' => 'P',
        ]);
    }

    /** Membuat satu catatan imunisasi lengkap dengan master vaksinnya. */
    private function imunisasi(Balita $balita, User $pencatat, array $ubah = []): Imunisasi
    {
        $vaksin = Vaksin::firstOrCreate(
            ['nama_vaksin' => $ubah['nama_vaksin'] ?? 'DPT-HB-Hib UAT'],
            ['usia_pemberian_bulan' => 2, 'dosis_ke' => 1]
        );
        unset($ubah['nama_vaksin']);

        return Imunisasi::create($ubah + [
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksin->id,
            'tanggal_pemberian' => now()->subDays(5)->toDateString(),
            'dosis_ke' => 1,
            'id_user' => $pencatat->id,
        ]);
    }

    /** UAT-P12-01 */
    public function test_uat_p12_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $imun = $this->imunisasi($balita, $kader);
        $kipi = Kipi::create([
            'id_balita' => $balita->id,
            'id_imunisasi' => $imun->id,
            'jenis_reaksi' => 'Demam ringan',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(4)->toDateString(),
            'tindak_lanjut' => 'Observasi rumah.',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kipi) {
            foreach (['/kipi', '/kipi/rekap', '/kipi/create', "/kipi/{$kipi->id}", "/kipi/{$kipi->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P12-02 */
    public function test_uat_p12_02_admin_dan_orang_tua_ditolak_mengakses_data_kipi(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $imun = $this->imunisasi($balita, $kader);
        $kipi = Kipi::create([
            'id_balita' => $balita->id,
            'id_imunisasi' => $imun->id,
            'jenis_reaksi' => 'Bengkak ringan',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(4)->toDateString(),
            'tindak_lanjut' => 'Kompres dingin.',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $kipi) {
            foreach ([[$browserAdmin, $admin], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('.sidebar a[href$="/kipi"]');

                $this->assertDitolak($browser, '/kipi');
                $this->assertDitolak($browser, '/kipi/rekap');
                $this->assertDitolak($browser, '/kipi/create');
                $this->assertDitolak($browser, "/kipi/{$kipi->id}");
                $this->assertDitolak($browser, "/kipi/{$kipi->id}/edit");
            }
        });
    }

    /** UAT-P12-03 */
    public function test_uat_p12_03_kader_mencari_dan_menyaring_kipi_serta_melihat_rekap(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balitaA = $this->balita($unit, ['nama' => 'Balita Ringan UAT', 'nik' => '3273010101240021']);
        $balitaB = $this->balita($unit, ['nama' => 'Balita Berat UAT', 'nik' => '3273010101240022']);
        $imunA = $this->imunisasi($balitaA, $kader, ['nama_vaksin' => 'Polio UAT']);
        $imunB = $this->imunisasi($balitaB, $kader, ['nama_vaksin' => 'Campak UAT']);

        Kipi::create([
            'id_balita' => $balitaA->id,
            'id_imunisasi' => $imunA->id,
            'jenis_reaksi' => 'Demam ringan',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(3)->toDateString(),
            'tindak_lanjut' => 'Paracetamol.',
            'id_user' => $kader->id,
        ]);
        Kipi::create([
            'id_balita' => $balitaB->id,
            'id_imunisasi' => $imunB->id,
            'jenis_reaksi' => 'Kejang demam',
            'tingkat_keparahan' => 'berat',
            'tanggal_kejadian' => now()->subDays(2)->toDateString(),
            'tindak_lanjut' => 'Rujuk ke puskesmas segera.',
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $imunB) {
            $this->masuk($browser, $kader)
                ->click('.sidebar a[href$="/kipi"]')
                ->waitForLocation('/kipi')
                ->assertSee('Total Kasus KIPI')
                ->assertSee('Balita Ringan UAT')
                ->assertSee('Balita Berat UAT')
                ->clickLink('Reaksi Berat');
            $this->tungguQuery($browser, 'keparahan=berat')
                ->assertSee('Balita Berat UAT')
                ->assertDontSee('Balita Ringan UAT');

            $browser->click('a[title="Reset filter"]')
                ->waitForLocation('/kipi')
                ->type('q', 'Ringan')
                ->select('vaksin', (string) $imunB->id_vaksin)
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Ringan')
                ->assertSee('Belum ada catatan KIPI.');

            $browser->visit('/kipi')
                ->clickLink('Rekap KIPI')
                ->waitForLocation('/kipi/rekap')
                ->assertSee('Rekap Berdasarkan Jenis Vaksin')
                ->assertSee('Campak UAT')
                ->assertSee('Daftar Kasus Berat (1)')
                ->assertSee('Kejang demam');
        });
    }

    /** UAT-P12-04 */
    public function test_uat_p12_04_kader_menambah_melihat_detail_mengubah_dan_menghapus_kipi(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit, ['nama' => 'Balita Reaksi UAT']);
        $balitaKosong = $this->balita($unit, ['nama' => 'Balita Tanpa Imun UAT', 'nik' => '3273010101240029']);
        $imun = $this->imunisasi($balita, $kader);
        $tglKejadian = now()->subDays(2)->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $balitaKosong, $imun, $tglKejadian) {
            // Balita tanpa imunisasi menampilkan peringatan.
            $this->masuk($browser, $kader)
                ->visit('/kipi/create')
                ->select('balita', (string) $balitaKosong->id)
                ->press('Tampilkan Imunisasi')
                ->waitForText('belum memiliki catatan imunisasi.');

            // Catat KIPI untuk balita dengan imunisasi.
            $browser->select('balita', (string) $balita->id)
                ->press('Tampilkan Imunisasi')
                ->waitFor('select[name="id_imunisasi"]')
                ->select('id_imunisasi', (string) $imun->id)
                ->type('jenis_reaksi', 'Demam tinggi dan rewel')
                ->select('tingkat_keparahan', 'berat');
            $this->isiTanggal($browser, 'tanggal_kejadian', $tglKejadian);
            $browser->type('tindak_lanjut', 'Rujuk ke puskesmas terdekat.')
                ->press('Simpan')
                ->waitForText('Catatan KIPI berhasil disimpan.')
                ->assertPathIs('/kipi')
                ->assertSee('Demam tinggi dan rewel');

            $dibuat = Kipi::where('id_balita', $balita->id)->firstOrFail();

            $browser->click("a[href$=\"/kipi/{$dibuat->id}\"]")
                ->waitForLocation("/kipi/{$dibuat->id}")
                ->assertSee('Detail Catatan KIPI')
                ->assertSee('memerlukan rujukan atau pemantauan lanjutan')
                ->assertSee('Lihat Imunisasi')
                ->clickLink('Ubah')
                ->waitForLocation("/kipi/{$dibuat->id}/edit")
                ->type('jenis_reaksi', 'Bengkak ringan membaik')
                ->select('tingkat_keparahan', 'ringan')
                ->type('tindak_lanjut', 'Observasi di rumah.')
                ->press('Perbarui')
                ->waitForText('Catatan KIPI berhasil diperbarui.')
                ->assertPathIs('/kipi')
                ->assertSee('Bengkak ringan membaik');

            $segar = $dibuat->fresh();
            $this->assertSame('ringan', $segar->tingkat_keparahan);
            $this->assertSame('Bengkak ringan membaik', $segar->jenis_reaksi);

            $browser->click("form[action$=\"/kipi/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus catatan KIPI ini?')
                ->acceptDialog()
                ->waitForText('Catatan KIPI berhasil dihapus.')
                ->assertDontSee('Bengkak ringan membaik');
        });

        $this->assertSame(0, Kipi::count());
    }

    /** UAT-P12-05 */
    public function test_uat_p12_05_form_kipi_menolak_input_kosong_dan_tanggal_sebelum_imunisasi(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $imun = $this->imunisasi($balita, $kader);
        $sebelumImun = $imun->tanggal_pemberian->copy()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $imun, $sebelumImun) {
            $this->masuk($browser, $kader)
                ->visit("/kipi/create?balita={$balita->id}")
                ->waitFor('select[name="id_imunisasi"]')
                ->press('Simpan')
                ->waitForText('Imunisasi wajib dipilih.')
                ->assertSee('Jenis reaksi wajib diisi.')
                ->assertSee('Tingkat keparahan wajib dipilih.')
                ->assertSee('Tanggal kejadian wajib diisi.')
                ->assertSee('Tindak lanjut wajib diisi.');

            $browser->select('id_imunisasi', (string) $imun->id)
                ->type('jenis_reaksi', 'Demam')
                ->select('tingkat_keparahan', 'ringan');
            $this->isiTanggal($browser, 'tanggal_kejadian', $sebelumImun);
            $browser->type('tindak_lanjut', 'Kompres.')
                ->press('Simpan')
                ->waitForText('Tanggal kejadian tidak boleh sebelum tanggal pemberian imunisasi.');
        });

        $this->assertSame(0, Kipi::count());
    }
}
