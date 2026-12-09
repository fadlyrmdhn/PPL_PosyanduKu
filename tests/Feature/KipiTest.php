<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Kipi;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KipiTest extends TestCase
{
    use RefreshDatabase;

    private User $kader;
    private User $orangTua;
    private User $admin;
    private Balita $balitaA;
    private Balita $balitaB;
    private Imunisasi $imunisasiA;
    private Imunisasi $imunisasiB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kader = User::factory()->role('kader')->create();
        $this->orangTua = User::factory()->role('orang_tua')->create();
        $this->admin = User::factory()->role('admin')->create();

        $unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);

        $this->balitaA = Balita::create([
            'id_unit' => $unit->id,
            'nama' => 'Alya Putri',
            'nik' => '3273010101240001',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $this->balitaB = Balita::create([
            'id_unit' => $unit->id,
            'nama' => 'Bima Pratama',
            'nik' => '3273010101240002',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $vaksinBcg = Vaksin::create([
            'nama_vaksin' => 'BCG',
            'usia_pemberian_bulan' => 1,
            'dosis_ke' => 1,
        ]);

        $vaksinPolio = Vaksin::create([
            'nama_vaksin' => 'Polio 1',
            'usia_pemberian_bulan' => 2,
            'dosis_ke' => 1,
        ]);

        $this->imunisasiA = Imunisasi::create([
            'id_balita' => $this->balitaA->id,
            'id_vaksin' => $vaksinBcg->id,
            'tanggal_pemberian' => now()->subDays(5)->toDateString(),
            'dosis_ke' => 1,
            'id_user' => $this->kader->id,
        ]);

        $this->imunisasiB = Imunisasi::create([
            'id_balita' => $this->balitaB->id,
            'id_vaksin' => $vaksinPolio->id,
            'tanggal_pemberian' => now()->subDays(4)->toDateString(),
            'dosis_ke' => 1,
            'id_user' => $this->kader->id,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_dan_selain_kader_ditolak_403(): void
    {
        $this->get(route('kipi.index'))->assertRedirect(route('login'));

        $this->actingAs($this->orangTua)->get(route('kipi.index'))->assertForbidden();
        $this->actingAs($this->orangTua)->get(route('kipi.create'))->assertForbidden();
        $this->actingAs($this->orangTua)->post(route('kipi.store'), [])->assertForbidden();

        $this->actingAs($this->admin)->get(route('kipi.index'))->assertForbidden();
    }

    public function test_kader_memilih_balita_di_form_tambah_hanya_menampilkan_imunisasi_balita_tersebut(): void
    {
        $response = $this->actingAs($this->kader)
            ->get(route('kipi.create', ['balita' => $this->balitaA->id]));

        $response->assertOk()
            ->assertSee('BCG')
            ->assertDontSee('Polio 1');
    }

    public function test_kader_dapat_mencatat_kipi_dan_tampil_di_daftar_serta_detail(): void
    {
        $response = $this->actingAs($this->kader)->post(route('kipi.store'), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'jenis_reaksi' => 'Demam ringan',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(4)->toDateString(),
            'tindak_lanjut' => 'Kompres hangat dan pantau suhu tubuh.',
        ]);

        $response->assertRedirect(route('kipi.index'));

        $kipi = Kipi::first();
        $this->assertNotNull($kipi);
        $this->assertSame($this->balitaA->id, $kipi->id_balita);
        $this->assertSame($this->imunisasiA->id, $kipi->id_imunisasi);
        $this->assertSame($this->kader->id, $kipi->id_user);

        $this->actingAs($this->kader)->get(route('kipi.index'))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('BCG')
            ->assertSee('Demam ringan');

        $this->actingAs($this->kader)->get(route('kipi.show', $kipi))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('BCG')
            ->assertSee('Kompres hangat dan pantau suhu tubuh.');
    }

    public function test_memilih_imunisasi_milik_balita_lain_ditolak(): void
    {
        $response = $this->actingAs($this->kader)->post(route('kipi.store'), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiB->id,
            'jenis_reaksi' => 'Ruam kulit',
            'tingkat_keparahan' => 'sedang',
            'tanggal_kejadian' => now()->subDays(2)->toDateString(),
            'tindak_lanjut' => 'Observasi 24 jam.',
        ]);

        $response->assertSessionHasErrors('id_imunisasi');
        $this->assertDatabaseCount('kipi', 0);
    }

    public function test_tanggal_kejadian_sebelum_tanggal_imunisasi_dan_masa_depan_ditolak(): void
    {
        $sebelum = $this->actingAs($this->kader)->post(route('kipi.store'), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'jenis_reaksi' => 'Demam',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(6)->toDateString(),
            'tindak_lanjut' => 'Pantau suhu.',
        ]);

        $sebelum->assertSessionHasErrors('tanggal_kejadian');

        $masaDepan = $this->actingAs($this->kader)->post(route('kipi.store'), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'jenis_reaksi' => 'Demam',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->addDay()->toDateString(),
            'tindak_lanjut' => 'Pantau suhu.',
        ]);

        $masaDepan->assertSessionHasErrors('tanggal_kejadian');
        $this->assertDatabaseCount('kipi', 0);
    }

    public function test_tingkat_keparahan_di_luar_pilihan_ditolak(): void
    {
        $response = $this->actingAs($this->kader)->post(route('kipi.store'), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'jenis_reaksi' => 'Demam tinggi',
            'tingkat_keparahan' => 'kritis',
            'tanggal_kejadian' => now()->subDays(3)->toDateString(),
            'tindak_lanjut' => 'Rujuk ke puskesmas.',
        ]);

        $response->assertSessionHasErrors('tingkat_keparahan');
        $this->assertDatabaseCount('kipi', 0);
    }

    public function test_kader_dapat_mengubah_dan_menghapus_kipi(): void
    {
        $kipi = Kipi::factory()->create([
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'id_user' => $this->kader->id,
            'jenis_reaksi' => 'Rewel',
            'tingkat_keparahan' => 'ringan',
            'tanggal_kejadian' => now()->subDays(4)->toDateString(),
            'tindak_lanjut' => 'Observasi di rumah.',
        ]);

        $this->actingAs($this->kader)->get(route('kipi.edit', $kipi))
            ->assertOk()
            ->assertSee('Alya Putri');

        $this->actingAs($this->kader)->put(route('kipi.update', $kipi), [
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'jenis_reaksi' => 'Demam tinggi dan kejang',
            'tingkat_keparahan' => 'berat',
            'tanggal_kejadian' => now()->subDays(3)->toDateString(),
            'tindak_lanjut' => 'Dirujuk ke puskesmas.',
        ])->assertRedirect(route('kipi.index'));

        $this->assertDatabaseHas('kipi', [
            'id' => $kipi->id,
            'jenis_reaksi' => 'Demam tinggi dan kejang',
            'tingkat_keparahan' => 'berat',
        ]);

        $this->actingAs($this->kader)->delete(route('kipi.destroy', $kipi))
            ->assertRedirect(route('kipi.index'));

        $this->assertDatabaseMissing('kipi', ['id' => $kipi->id]);
    }

    public function test_pencarian_nama_balita_dan_paginasi_10_per_halaman(): void
    {
        Kipi::factory()->count(11)->create([
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'id_user' => $this->kader->id,
            'tanggal_kejadian' => now()->subDays(2)->toDateString(),
        ]);

        Kipi::factory()->create([
            'id_balita' => $this->balitaB->id,
            'id_imunisasi' => $this->imunisasiB->id,
            'id_user' => $this->kader->id,
            'jenis_reaksi' => 'Bengkak lokal',
            'tanggal_kejadian' => now()->subDays(2)->toDateString(),
        ]);

        $halaman1 = $this->actingAs($this->kader)->get(route('kipi.index'));
        $halaman1->assertOk();
        $this->assertCount(10, $halaman1->viewData('kipi'));

        $cariBima = $this->actingAs($this->kader)->get(route('kipi.index', ['q' => 'Bima']));
        $cariBima->assertOk()
            ->assertSee('Bima Pratama')
            ->assertSee('Bengkak lokal')
            ->assertDontSee('Alya Putri');
    }

    public function test_menghapus_imunisasi_yang_punya_kipi_ditolak_dengan_pesan(): void
    {
        Kipi::factory()->create([
            'id_balita' => $this->balitaA->id,
            'id_imunisasi' => $this->imunisasiA->id,
            'id_user' => $this->kader->id,
            'tanggal_kejadian' => now()->subDays(4)->toDateString(),
        ]);

        $this->assertTrue($this->imunisasiA->kipi()->exists());
        $this->assertTrue($this->balitaA->kipi()->exists());

        $response = $this->actingAs($this->kader)
            ->from(route('imunisasi.index', ['balita' => $this->balitaA->id]))
            ->delete(route('imunisasi.destroy', $this->imunisasiA));

        $response->assertRedirect(route('imunisasi.index', ['balita' => $this->balitaA->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('imunisasi', ['id' => $this->imunisasiA->id]);

        // Imunisasi tanpa KIPI tetap bisa dihapus
        $this->actingAs($this->kader)
            ->delete(route('imunisasi.destroy', $this->imunisasiB))
            ->assertRedirect(route('imunisasi.index', ['balita' => $this->balitaB->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('imunisasi', ['id' => $this->imunisasiB->id]);
    }
}
