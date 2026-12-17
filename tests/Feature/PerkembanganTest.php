<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests untuk PBI-14 Pemantauan Perkembangan Anak (FR-16).
 */
class PerkembanganTest extends TestCase
{
    use RefreshDatabase;

    private User $kader;
    private User $orangTua;
    private User $admin;
    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kader = User::factory()->kader()->create();
        $this->orangTua = User::factory()->role('orang_tua')->create();
        $this->admin = User::factory()->admin()->create();

        $unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat'   => 'Jl. Melati No. 1',
        ]);

        $this->balita = Balita::create([
            'id_unit'       => $unit->id,
            'nama'          => 'Rafi Pratama',
            'nik'           => '3273011507250002',
            'tanggal_lahir' => '2025-01-01',
            'jenis_kelamin' => 'L',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('perkembangan.index'))->assertRedirect(route('login'));
    }

    public function test_orang_tua_mendapat_403_saat_buka_halaman_perkembangan(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('perkembangan.index'))
            ->assertForbidden();

        $this->actingAs($this->orangTua)
            ->post(route('perkembangan.store'), [])
            ->assertForbidden();
    }

    public function test_admin_mendapat_403_karena_akses_khusus_kader(): void
    {
        $this->actingAs($this->admin)
            ->get(route('perkembangan.index'))
            ->assertForbidden();
    }

    public function test_relasi_balita_pemantauan_dan_pencatat_mengembalikan_model_yang_benar(): void
    {
        $pemantauan = PemantauanPerkembangan::factory()->create([
            'id_balita' => $this->balita->id,
            'id_user'   => $this->kader->id,
        ]);

        $this->assertInstanceOf(Balita::class, $pemantauan->balita);
        $this->assertSame($this->balita->id, $pemantauan->balita->id);
        $this->assertInstanceOf(User::class, $pemantauan->pencatat);
        $this->assertSame($this->kader->id, $pemantauan->pencatat->id);
        $this->assertTrue(
            $this->balita->pemantauanPerkembangan()->whereKey($pemantauan->id)->exists(),
        );
    }

    public function test_menghapus_balita_menghapus_pemantauan_dengan_cascade(): void
    {
        $pemantauan = PemantauanPerkembangan::factory()->create([
            'id_balita' => $this->balita->id,
            'id_user'   => $this->kader->id,
        ]);

        $this->balita->delete();

        $this->assertDatabaseMissing('pemantauan_perkembangan', ['id' => $pemantauan->id]);
    }

    public function test_menghapus_user_dengan_pemantauan_ditolak_dengan_restrict(): void
    {
        PemantauanPerkembangan::factory()->create([
            'id_balita' => $this->balita->id,
            'id_user'   => $this->kader->id,
        ]);

        $this->expectException(QueryException::class);

        $this->kader->delete();
    }

    public function test_kader_dapat_mencari_balita_dan_melihat_riwayat_terurut_terbaru(): void
    {
        Balita::create([
            'id_unit'       => $this->balita->id_unit,
            'nama'          => 'Aisyah Putri',
            'nik'           => '3273016001260001',
            'tanggal_lahir' => '2025-06-01',
            'jenis_kelamin' => 'P',
        ]);

        $this->actingAs($this->kader)
            ->get(route('perkembangan.index', ['q' => 'Rafi']))
            ->assertOk()
            ->assertSee('Rafi Pratama')
            ->assertDontSee('Aisyah Putri');

        PemantauanPerkembangan::factory()->create([
            'id_balita'         => $this->balita->id,
            'tanggal_kunjungan' => '2025-07-01',
            'usia_bulan'        => 6,
            'motorik'           => 'sesuai',
            'bahasa'            => 'sesuai',
            'sosial'            => 'sesuai',
            'interpretasi'      => 'Sesuai usia',
            'catatan'           => 'Kunjungan lama',
            'id_user'           => $this->kader->id,
        ]);

        PemantauanPerkembangan::factory()->create([
            'id_balita'         => $this->balita->id,
            'tanggal_kunjungan' => '2025-10-01',
            'usia_bulan'        => 9,
            'motorik'           => 'meragukan',
            'bahasa'            => 'sesuai',
            'sosial'            => 'sesuai',
            'interpretasi'      => 'Perlu dipantau',
            'catatan'           => 'Kunjungan baru',
            'id_user'           => $this->kader->id,
        ]);

        $this->actingAs($this->kader)
            ->get(route('perkembangan.index', ['balita_id' => $this->balita->id]))
            ->assertOk()
            ->assertSeeInOrder(['Kunjungan baru', 'Kunjungan lama']);
    }

    public function test_tiga_aspek_sesuai_menghasilkan_interpretasi_sesuai_usia_dan_usia_bulan_otomatis(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => '2026-01-01',
                'motorik'           => 'sesuai',
                'bahasa'            => 'sesuai',
                'sosial'            => 'sesuai',
                'catatan'           => 'Anak aktif dan responsif',
            ])
            ->assertRedirect(route('perkembangan.index', ['balita_id' => $this->balita->id]));

        $this->assertDatabaseHas('pemantauan_perkembangan', [
            'id_balita'    => $this->balita->id,
            'usia_bulan'   => 12,
            'motorik'      => 'sesuai',
            'bahasa'       => 'sesuai',
            'sosial'       => 'sesuai',
            'interpretasi' => 'Sesuai usia',
            'id_user'      => $this->kader->id,
        ]);
    }

    public function test_satu_aspek_meragukan_menghasilkan_perlu_dipantau(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => '2025-10-01',
                'motorik'           => 'sesuai',
                'bahasa'            => 'meragukan',
                'sosial'            => 'sesuai',
            ])
            ->assertRedirect(route('perkembangan.index', ['balita_id' => $this->balita->id]));

        $this->assertDatabaseHas('pemantauan_perkembangan', [
            'id_balita'    => $this->balita->id,
            'usia_bulan'   => 9,
            'interpretasi' => 'Perlu dipantau',
        ]);
    }

    public function test_satu_aspek_perlu_rujukan_menghasilkan_perlu_rujukan_meski_aspek_lain_meragukan(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => '2025-10-01',
                'motorik'           => 'meragukan',
                'bahasa'            => 'perlu_rujukan',
                'sosial'            => 'sesuai',
            ])
            ->assertRedirect(route('perkembangan.index', ['balita_id' => $this->balita->id]));

        $this->assertDatabaseHas('pemantauan_perkembangan', [
            'id_balita'    => $this->balita->id,
            'interpretasi' => 'Perlu rujukan',
        ]);
    }

    public function test_tanggal_kunjungan_di_masa_depan_atau_sebelum_lahir_ditolak(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => now()->addDay()->toDateString(),
                'motorik'           => 'sesuai',
                'bahasa'            => 'sesuai',
                'sosial'            => 'sesuai',
            ])
            ->assertSessionHasErrors('tanggal_kunjungan');

        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => '2024-12-31',
                'motorik'           => 'sesuai',
                'bahasa'            => 'sesuai',
                'sosial'            => 'sesuai',
            ])
            ->assertSessionHasErrors('tanggal_kunjungan');
    }

    public function test_format_tanggal_kunjungan_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => 'bukan-tanggal',
                'motorik'           => 'sesuai',
                'bahasa'            => 'sesuai',
                'sosial'            => 'sesuai',
            ])
            ->assertSessionHasErrors('tanggal_kunjungan');
    }

    public function test_kader_dapat_membuka_halaman_tambah_dan_ubah(): void
    {
        $this->actingAs($this->kader)
            ->get(route('perkembangan.create', ['balita_id' => $this->balita->id]))
            ->assertOk()
            ->assertSee('Catat Pemantauan Perkembangan')
            ->assertSee($this->balita->nama);

        $data = PemantauanPerkembangan::factory()->create([
            'id_balita' => $this->balita->id,
            'id_user'   => $this->kader->id,
        ]);

        $this->actingAs($this->kader)
            ->get(route('perkembangan.edit', $data))
            ->assertOk()
            ->assertSee('Ubah Pemantauan Perkembangan')
            ->assertSee($this->balita->nama);
    }

    public function test_aspek_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->kader)
            ->post(route('perkembangan.store'), [
                'id_balita'         => $this->balita->id,
                'tanggal_kunjungan' => '2026-01-01',
                'motorik'           => 'tidak_valid',
                'bahasa'            => 'sesuai',
                'sosial'            => 'sesuai',
            ])
            ->assertSessionHasErrors('motorik');
    }

    public function test_kader_dapat_mengubah_dan_menghapus_pemantauan_perkembangan(): void
    {
        $data = PemantauanPerkembangan::factory()->create([
            'id_balita'         => $this->balita->id,
            'tanggal_kunjungan' => '2025-07-01',
            'usia_bulan'        => 6,
            'motorik'           => 'sesuai',
            'bahasa'            => 'sesuai',
            'sosial'            => 'sesuai',
            'interpretasi'      => 'Sesuai usia',
            'id_user'           => $this->kader->id,
        ]);

        $this->actingAs($this->kader)
            ->put(route('perkembangan.update', $data), [
                'tanggal_kunjungan' => '2026-01-01',
                'motorik'           => 'sesuai',
                'bahasa'            => 'meragukan',
                'sosial'            => 'sesuai',
                'catatan'           => 'Perlu stimulasi bicara',
            ])
            ->assertRedirect(route('perkembangan.index', ['balita_id' => $this->balita->id]));

        $this->assertDatabaseHas('pemantauan_perkembangan', [
            'id'           => $data->id,
            'usia_bulan'   => 12,
            'interpretasi' => 'Perlu dipantau',
            'catatan'      => 'Perlu stimulasi bicara',
        ]);

        $this->actingAs($this->kader)
            ->delete(route('perkembangan.destroy', $data))
            ->assertRedirect(route('perkembangan.index', ['balita_id' => $this->balita->id]));

        $this->assertDatabaseMissing('pemantauan_perkembangan', ['id' => $data->id]);
    }
}
