<?php

namespace Tests\Browser;

use App\Models\LaporanBulanan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\SkenarioUat;
use Tests\DuskTestCase;

/**
 * UAT PBI-09 Laporan Bulanan.
 * Hanya Kader yang mengelola laporan bulanan; Admin dan Orang Tua ditolak (403).
 * Setiap test mewakili satu skenario pada dokumen UAT (UAT-P9-xx).
 */
#[Group('uat')]
#[Group('uat-pbi9')]
class UatPbi09LaporanBulananTest extends DuskTestCase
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

    /** Membuat satu laporan bulanan periode masa lalu agar aman dari aturan masa depan. */
    private function laporan(UnitPosyandu $unit, User $user, array $ubah = []): LaporanBulanan
    {
        $periode = now()->subMonthNoOverflow();

        return LaporanBulanan::create($ubah + [
            'id_unit' => $unit->id,
            'bulan' => $periode->month,
            'tahun' => $periode->year,
            'jumlah_balita_hadir' => 30,
            'jumlah_balita_ditimbang' => 28,
            'catatan' => 'Rekap rutin UAT.',
            'id_user' => $user->id,
        ]);
    }

    /** UAT-P9-01 */
    public function test_uat_p9_01_tamu_dialihkan_ke_halaman_login(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $laporan = $this->laporan($unit, $kader);

        $this->browse(function (Browser $browser) use ($laporan) {
            foreach ([
                '/laporan-bulanan',
                '/laporan-bulanan/create',
                "/laporan-bulanan/{$laporan->id}",
                "/laporan-bulanan/{$laporan->id}/edit",
            ] as $path) {
                $browser->visit($path)
                    ->assertPathIs('/login')
                    ->assertSee('Selamat datang');
            }
        });
    }

    /** UAT-P9-02 */
    public function test_uat_p9_02_admin_dan_orang_tua_ditolak_mengakses_laporan_bulanan(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $laporan = $this->laporan($unit, $kader);

        $this->browse(function (Browser $browserAdmin, Browser $browserOrtu) use ($admin, $ortu, $laporan) {
            foreach ([[$browserAdmin, $admin], [$browserOrtu, $ortu]] as [$browser, $akun]) {
                $this->masuk($browser, $akun)
                    ->assertMissing('.sidebar a[href$="/laporan-bulanan"]');

                $this->assertDitolak($browser, '/laporan-bulanan');
                $this->assertDitolak($browser, '/laporan-bulanan/create');
                $this->assertDitolak($browser, "/laporan-bulanan/{$laporan->id}");
                $this->assertDitolak($browser, "/laporan-bulanan/{$laporan->id}/edit");
            }
        });
    }

    /** UAT-P9-03 */
    public function test_uat_p9_03_kader_membuka_daftar_filter_dan_detail_laporan(): void
    {
        $kader = $this->akun('kader', ['nama' => 'Kader Pelapor UAT']);
        $unitA = $this->unit(['nama_pos' => 'Posyandu Anggrek UAT', 'rw_dusun' => 'RW 01']);
        $unitB = $this->unit(['nama_pos' => 'Posyandu Dahlia UAT', 'rw_dusun' => 'RW 02']);
        $lapA = $this->laporan($unitA, $kader, ['bulan' => 1, 'tahun' => now()->year - 1, 'jumlah_balita_hadir' => 25, 'jumlah_balita_ditimbang' => 20]);
        $this->laporan($unitB, $kader, ['bulan' => 2, 'tahun' => now()->year - 1, 'jumlah_balita_hadir' => 40, 'jumlah_balita_ditimbang' => 38]);

        $this->browse(function (Browser $browser) use ($kader, $unitA, $lapA) {
            $this->masuk($browser, $kader)
                ->click('.sidebar a[href$="/laporan-bulanan"]')
                ->waitForLocation('/laporan-bulanan')
                ->assertSee('Laporan Bulanan')
                ->assertSee('Posyandu Anggrek UAT')
                ->assertSee('Posyandu Dahlia UAT')
                ->select('bulan', '1')
                ->type('tahun', (string) (now()->year - 1))
                ->select('id_unit', (string) $unitA->id)
                ->press('Filter');
            $this->tungguQuery($browser, 'bulan=1')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('Posyandu Anggrek UAT')
                        ->assertDontSee('Posyandu Dahlia UAT');
                })
                ->click("a[href$=\"/laporan-bulanan/{$lapA->id}\"]")
                ->waitForLocation("/laporan-bulanan/{$lapA->id}")
                ->assertSee('Detail Laporan Bulanan')
                ->assertSee('Kader Pelapor UAT')
                ->assertSee('Rekap rutin UAT.');
        });
    }

    /** UAT-P9-04 */
    public function test_uat_p9_04_kader_menambah_mengubah_dan_menghapus_laporan_bulanan(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $periode = now()->subMonthNoOverflow();

        $this->browse(function (Browser $browser) use ($kader, $unit, $periode) {
            $this->masuk($browser, $kader)
                ->visit('/laporan-bulanan')
                ->clickLink('Tambah Laporan')
                ->waitForLocation('/laporan-bulanan/create')
                ->waitFor('select[name="id_unit"]')
                ->select('id_unit', (string) $unit->id)
                ->select('bulan', (string) $periode->month)
                ->type('tahun', (string) $periode->year)
                ->type('jumlah_balita_hadir', '45')
                ->type('jumlah_balita_ditimbang', '42')
                ->type('catatan', 'Semua balita hadir tercatat.')
                ->press('Simpan')
                ->waitForText('Laporan berhasil ditambahkan.')
                ->assertPathIs('/laporan-bulanan')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('45')->assertSee('42');
                });

            $dibuat = LaporanBulanan::where('id_unit', $unit->id)
                ->where('bulan', $periode->month)
                ->where('tahun', $periode->year)
                ->firstOrFail();

            $browser->click("a[href$=\"/laporan-bulanan/{$dibuat->id}/edit\"]")
                ->waitForLocation("/laporan-bulanan/{$dibuat->id}/edit")
                ->waitFor('input[name="jumlah_balita_hadir"]')
                ->type('jumlah_balita_hadir', '50')
                ->type('jumlah_balita_ditimbang', '48')
                ->type('catatan', 'Catatan diperbarui UAT.')
                ->press('Simpan')
                ->waitForText('Laporan berhasil diperbarui.')
                ->assertPathIs('/laporan-bulanan')
                ->with('table', function (Browser $tabel) {
                    $tabel->assertSee('50')->assertSee('48');
                });

            $segar = $dibuat->fresh();
            $this->assertSame(50, $segar->jumlah_balita_hadir);
            $this->assertSame(48, $segar->jumlah_balita_ditimbang);

            $browser->click("form[action$=\"/laporan-bulanan/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Yakin ingin menghapus laporan ini?')
                ->dismissDialog()
                ->assertSee('Posyandu Melati UAT')
                ->click("form[action$=\"/laporan-bulanan/{$dibuat->id}\"] button[title=\"Hapus\"]")
                ->assertDialogOpened('Yakin ingin menghapus laporan ini?')
                ->acceptDialog()
                ->waitForText('Laporan berhasil dihapus.')
                ->assertSee('Belum ada laporan bulanan.');
        });

        $this->assertSame(0, LaporanBulanan::count());
    }

    /** UAT-P9-05 */
    public function test_uat_p9_05_form_menolak_ditimbang_lebih_besar_periode_masa_depan_dan_duplikat(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $periodeAda = now()->subMonthNoOverflow();
        $this->laporan($unit, $kader, ['bulan' => $periodeAda->month, 'tahun' => $periodeAda->year]);

        $bulanDepan = now()->month < 12 ? now()->month + 1 : 1;
        $tahunDepan = now()->month < 12 ? now()->year : now()->year + 1;

        $this->browse(function (Browser $browser) use ($kader, $unit, $periodeAda, $bulanDepan, $tahunDepan) {
            $this->masuk($browser, $kader)
                ->visit('/laporan-bulanan/create')
                ->waitFor('select[name="id_unit"]')
                ->select('id_unit', (string) $unit->id)
                ->select('bulan', (string) $bulanDepan)
                ->type('tahun', (string) $tahunDepan)
                ->type('jumlah_balita_hadir', '20')
                ->type('jumlah_balita_ditimbang', '25');
            $browser->script('document.querySelector(\'form[action$="/laporan-bulanan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Jumlah balita ditimbang tidak boleh lebih besar dari jumlah hadir.');

            $browser->type('jumlah_balita_hadir', '20')
                ->type('jumlah_balita_ditimbang', '18');
            $browser->script('document.querySelector(\'form[action$="/laporan-bulanan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Periode laporan tidak boleh di masa depan.');

            $browser->select('bulan', (string) $periodeAda->month)
                ->type('tahun', (string) $periodeAda->year);
            $browser->script('document.querySelector(\'form[action$="/laporan-bulanan"]\').noValidate = true;');
            $browser->press('Simpan')
                ->waitForText('Laporan periode ini sudah ada');
        });

        $this->assertSame(1, LaporanBulanan::count());
    }
}
