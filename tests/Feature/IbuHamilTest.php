<?php

namespace Tests\Feature;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IbuHamilTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role): User
    {
        return User::factory()->role($role)->create();
    }

    private function unit(): UnitPosyandu
    {
        return UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    private function dataValid(UnitPosyandu $unit, array $ubah = []): array
    {
        return $ubah + [
            'id_unit' => $unit->id,
            'nama' => 'Rina Marlina',
            'nik' => '3273015204950001',
            'tanggal_lahir' => '1995-04-12',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 14',
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('ibu-hamil.index'))->assertRedirect(route('login'));
        $this->post(route('ibu-hamil.store'), [])->assertRedirect(route('login'));
    }

    public function test_admin_mendapat_403(): void
    {
        $admin = $this->akun('admin');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($admin)->get(route('ibu-hamil.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('ibu-hamil.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('ibu-hamil.store'), $this->dataValid($ibu->unit))->assertForbidden();
        $this->actingAs($admin)->get(route('ibu-hamil.show', $ibu))->assertForbidden();
    }

    public function test_orang_tua_mendapat_403(): void
    {
        $ortu = $this->akun('orang_tua');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($ortu)->get(route('ibu-hamil.index'))->assertForbidden();
        $this->actingAs($ortu)->post(route('ibu-hamil.store'), $this->dataValid($ibu->unit))->assertForbidden();
        $this->actingAs($ortu)->get(route('ibu-hamil.show', $ibu))->assertForbidden();
    }

    public function test_kader_membuka_daftar_status_200_dan_data_tampil(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create(['nama' => 'Dewi Kartika', 'nik' => '3273016508930002']);

        $this->actingAs($kader)
            ->get(route('ibu-hamil.index'))
            ->assertOk()
            ->assertSee('Dewi Kartika')
            ->assertSee('3273016508930002');
    }

    public function test_kader_menambah_ibu_hamil_valid_tersimpan_dan_redirect_sukses(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $payload = $this->dataValid($unit);

        $respons = $this->actingAs($kader)->post(route('ibu-hamil.store'), $payload);

        $ibu = IbuHamil::where('nik', $payload['nik'])->first();
        $this->assertNotNull($ibu);
        $respons->assertRedirect(route('ibu-hamil.show', $ibu))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('ibu_hamil', [
            'nama' => 'Rina Marlina',
            'nik' => '3273015204950001',
            'id_unit' => $unit->id,
        ]);
    }

    public function test_nik_15_digit_ditolak(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.store'), $this->dataValid($unit, ['nik' => '123456789012345']))
            ->assertSessionHasErrors('nik');

        $this->assertDatabaseCount('ibu_hamil', 0);
    }

    public function test_nik_duplikat_ditolak_tetapi_update_nik_milik_sendiri_diterima(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        $ibu = IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nik' => '3273015204950001',
            'nama' => 'Nama Awal',
        ]);

        // Tambah data baru dengan NIK yang sama harus ditolak
        $this->actingAs($kader)
            ->post(route('ibu-hamil.store'), $this->dataValid($unit, ['nik' => '3273015204950001']))
            ->assertSessionHasErrors('nik');

        // Update data sendiri dengan NIK tetap sama harus diterima
        $this->actingAs($kader)
            ->put(route('ibu-hamil.update', $ibu), $this->dataValid($unit, [
                'nama' => 'Nama Diperbarui',
                'nik' => '3273015204950001',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ibu-hamil.show', $ibu));

        $this->assertDatabaseHas('ibu_hamil', [
            'id' => $ibu->id,
            'nama' => 'Nama Diperbarui',
        ]);
    }

    public function test_tanggal_lahir_masa_depan_ditolak(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.store'), $this->dataValid($unit, [
                'tanggal_lahir' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_unit_tidak_ada_ditolak(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.store'), $this->dataValid($unit, ['id_unit' => 999999]))
            ->assertSessionHasErrors('id_unit');
    }

    public function test_pencarian_menemukan_berdasarkan_nama_dan_nik(): void
    {
        $kader = $this->akun('kader');
        $unit = $this->unit();
        IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Siti Aminah',
            'nik' => '1111222233334444',
        ]);
        IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Nadia Putri',
            'nik' => '5555666677778888',
        ]);

        $this->actingAs($kader)
            ->get(route('ibu-hamil.index', ['q' => 'Nadia']))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertDontSee('Siti Aminah');

        $this->actingAs($kader)
            ->get(route('ibu-hamil.index', ['q' => '11112222']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Nadia Putri');
    }

    public function test_menghapus_ibu_hamil_ikut_menghapus_pemeriksaannya(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();
        $pemeriksaan = PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
        ]);

        $this->actingAs($kader)
            ->delete(route('ibu-hamil.destroy', $ibu))
            ->assertRedirect(route('ibu-hamil.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('ibu_hamil', ['id' => $ibu->id]);
        $this->assertDatabaseMissing('pemeriksaan_kehamilan', ['id' => $pemeriksaan->id]);
    }
}
