<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use App\Models\UnitPosyandu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-14 Pemantauan Perkembangan Anak (FR-16).
 * Hanya Kader yang mengelola pemantauan perkembangan balita; Admin dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P14-xx).
 */
#[Group('uat')]
#[Group('uat-pbi14')]
class UatPbi14PerkembanganAnakTest extends DuskTestCase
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
            'nama' => 'Balita Kembang UAT',
            'nik' => '3273010101240014',
            'tanggal_lahir' => now()->subMonths(18)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);
    }

    /** UAT-P14-01 */
    public function test_uat_p14_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $catat = PemantauanPerkembangan::factory()->create([
            'id_balita' => $balita->id,
            'id_user' => $kader->id,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($catat) {
            foreach (['/perkembangan', '/perkembangan/create', "/perkembangan/{$catat->id}/edit"] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P14-02 */
    public function test_uat_p14_02_admin_dan_orang_tua_ditolak_mengakses_perkembangan_anak(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $catat = PemantauanPerkembangan::factory()->create([
            'id_balita' => $balita->id,
            'id_user' => $kader->id,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $catat) {
            foreach ([[$browserAdmin, $admin], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('.sidebar a[href$="/perkembangan"]');

                $this->assertDitolak($browser, '/perkembangan');
                $this->assertDitolak($browser, '/perkembangan/create');
                $this->assertDitolak($browser, "/perkembangan/{$catat->id}/edit");
            }
        });
    }

    /** UAT-P14-03 */
    public function test_uat_p14_03_kader_mencari_balita_dan_melihat_riwayat_perkembangan(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balitaA = $this->balita($unit, ['nama' => 'Balita Motorik UAT', 'nik' => '3273010101240061']);
        $this->balita($unit, ['nama' => 'Balita Lainnya UAT', 'nik' => '3273010101240062']);

        $this->browse(function (Browser $browser) use ($kader, $balitaA) {
            $this->masuk($browser, $kader)
                ->click('.sidebar a[href$="/perkembangan"]')
                ->waitForLocation('/perkembangan')
                ->assertSee('Pemantauan Perkembangan Anak')
                ->type('q', 'Motorik')
                ->press('Cari');
            $this->tungguQuery($browser, 'q=Motorik')
                ->assertSee('Balita Motorik UAT')
                ->assertDontSee('Balita Lainnya UAT')
                ->clickLink('Lihat Riwayat')
                ->waitForLocation('/perkembangan');
            $this->tungguQuery($browser, "balita_id={$balitaA->id}")
                ->assertSee('Belum ada data pemantauan perkembangan untuk balita ini.');
        });
    }

    /** UAT-P14-04 */
    public function test_uat_p14_04_kader_menambah_mengubah_interpretasi_dan_menghapus_perkembangan(): void
    {
        $kader = $this->akun('kader', ['nama' => 'Kader KPSP UAT']);
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $tgl = now()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $tgl) {
            $this->masuk($browser, $kader)
                ->visit("/perkembangan?balita_id={$balita->id}")
                ->clickLink('Catat Perkembangan')
                ->waitForLocation('/perkembangan/create')
                ->assertQueryStringHas('balita_id', (string) $balita->id)
                ->waitFor('select[name="motorik"]');
            $this->isiTanggal($browser, 'tanggal_kunjungan', $tgl);
            $browser->select('motorik', PemantauanPerkembangan::STATUS_SESUAI)
                ->select('bahasa', PemantauanPerkembangan::STATUS_SESUAI)
                ->select('sosial', PemantauanPerkembangan::STATUS_SESUAI)
                ->type('catatan', 'Semua aspek berkembang baik.')
                ->press('Simpan')
                ->waitForText('Data pemantauan perkembangan berhasil ditambahkan (Sesuai usia).')
                ->assertPathIs('/perkembangan')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('18 bulan')
                        ->assertSee('Sesuai usia')
                        ->assertSee('Kader KPSP UAT');
                });

            $dibuat = PemantauanPerkembangan::where('id_balita', $balita->id)->firstOrFail();

            $browser->click("a[href$=\"/perkembangan/{$dibuat->id}/edit\"]")
                ->waitForLocation("/perkembangan/{$dibuat->id}/edit")
                ->waitFor('select[name="bahasa"]')
                ->select('bahasa', PemantauanPerkembangan::STATUS_PERLU_RUJUKAN)
                ->type('catatan', 'Rujuk klinik tumbuh kembang.')
                ->press('Perbarui')
                ->waitForText('Data pemantauan perkembangan berhasil diperbarui (Perlu rujukan).')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Perlu rujukan')->assertSee('Perlu Rujukan');
                });

            $segar = $dibuat->fresh();
            $this->assertSame('Perlu rujukan', $segar->interpretasi);
            $this->assertSame(18, $segar->usia_bulan);

            $browser->click("form[action$=\"/perkembangan/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Hapus data pemantauan perkembangan ini?')
                ->acceptDialog()
                ->waitForText('Data pemantauan perkembangan berhasil dihapus.')
                ->assertSee('Belum ada data pemantauan perkembangan untuk balita ini.');
        });

        $this->assertSame(0, PemantauanPerkembangan::count());
    }

    /** UAT-P14-05 */
    public function test_uat_p14_05_form_perkembangan_menolak_input_kosong_dan_tanggal_tidak_valid(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $balita = $this->balita($unit);
        $sebelumLahir = $balita->tanggal_lahir->copy()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($kader, $balita, $sebelumLahir) {
            $this->masuk($browser, $kader)
                ->visit('/perkembangan/create')
                ->waitFor('select[name="id_balita"]')
                ->press('Simpan')
                ->waitForText('Balita wajib dipilih.')
                ->assertSee('Tanggal kunjungan wajib diisi.')
                ->assertSee('Penilaian aspek motorik wajib dipilih.')
                ->assertSee('Penilaian aspek bahasa wajib dipilih.')
                ->assertSee('Penilaian aspek sosial wajib dipilih.');

            $browser->select('id_balita', (string) $balita->id);
            $this->isiTanggal($browser, 'tanggal_kunjungan', $sebelumLahir);
            $browser->select('motorik', PemantauanPerkembangan::STATUS_SESUAI)
                ->select('bahasa', PemantauanPerkembangan::STATUS_MERAGUKAN)
                ->select('sosial', PemantauanPerkembangan::STATUS_SESUAI)
                ->press('Simpan')
                ->waitForText('Tanggal kunjungan tidak boleh sebelum tanggal lahir balita.');

            $this->isiTanggal($browser, 'tanggal_kunjungan', now()->addDay()->toDateString());
            $browser->script('document.querySelector(\'form[action$="/perkembangan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Tanggal kunjungan tidak boleh di masa depan.');
        });

        $this->assertSame(0, PemantauanPerkembangan::count());
    }
}
