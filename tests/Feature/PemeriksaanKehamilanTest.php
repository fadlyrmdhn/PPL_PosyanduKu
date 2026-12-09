<?php

namespace Tests\Feature;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemeriksaanKehamilanTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role): User
    {
        return User::factory()->role($role)->create();
    }

    private function dataValid(array $ubah = []): array
    {
        return $ubah + [
            'tanggal_periksa' => now()->subDay()->toDateString(),
            'usia_kandungan' => 24,
            'berat_badan' => 58.50,
            'tekanan_darah' => '120/80',
            'keluhan' => 'Pegal ringan',
        ];
    }

    public function test_kader_menambah_pemeriksaan_valid_id_user_sesuai_kader_login(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();
        $payload = $this->dataValid();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $payload)
            ->assertRedirect(route('ibu-hamil.show', $ibu))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pemeriksaan_kehamilan', [
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'usia_kandungan' => 24,
            'tekanan_darah' => '120/80',
        ]);
    }

    public function test_validasi_usia_kandungan_batas_1_sampai_42(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['usia_kandungan' => 50]))
            ->assertSessionHasErrors('usia_kandungan');

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['usia_kandungan' => 0]))
            ->assertSessionHasErrors('usia_kandungan');

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['usia_kandungan' => 42]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ibu-hamil.show', $ibu));
    }

    public function test_validasi_tekanan_darah_format_dan_sistolik_lebih_besar_dari_diastolik(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['tekanan_darah' => 'abc']))
            ->assertSessionHasErrors('tekanan_darah');

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['tekanan_darah' => '80/120']))
            ->assertSessionHasErrors('tekanan_darah');

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['tekanan_darah' => '120/80']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ibu-hamil.show', $ibu));
    }

    public function test_tanggal_periksa_masa_depan_ditolak(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid([
                'tanggal_periksa' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal_periksa');
    }

    public function test_berat_badan_nol_atau_negatif_ditolak(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['berat_badan' => 0]))
            ->assertSessionHasErrors('berat_badan');

        $this->actingAs($kader)
            ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid(['berat_badan' => -5]))
            ->assertSessionHasErrors('berat_badan');
    }

    public function test_halaman_detail_menampilkan_riwayat_urut_tanggal_terbaru(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();

        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'tanggal_periksa' => now()->subDays(30)->toDateString(),
            'keluhan' => 'Keluhan Terlama',
        ]);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'tanggal_periksa' => now()->subDays(2)->toDateString(),
            'keluhan' => 'Keluhan Terbaru',
        ]);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'tanggal_periksa' => now()->subDays(14)->toDateString(),
            'keluhan' => 'Keluhan Tengah',
        ]);

        $this->actingAs($kader)
            ->get(route('ibu-hamil.show', $ibu))
            ->assertOk()
            ->assertSeeInOrder(['Keluhan Terbaru', 'Keluhan Tengah', 'Keluhan Terlama']);
    }

    public function test_mengubah_dan_menghapus_pemeriksaan_berhasil(): void
    {
        $kader = $this->akun('kader');
        $ibu = IbuHamil::factory()->create();
        $pemeriksaan = PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'keluhan' => 'Keluhan Awal',
        ]);

        $this->actingAs($kader)
            ->put(route('ibu-hamil.pemeriksaan.update', [$ibu, $pemeriksaan]), $this->dataValid([
                'usia_kandungan' => 30,
                'keluhan' => 'Keluhan Diperbarui',
            ]))
            ->assertRedirect(route('ibu-hamil.show', $ibu))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pemeriksaan_kehamilan', [
            'id' => $pemeriksaan->id,
            'usia_kandungan' => 30,
            'keluhan' => 'Keluhan Diperbarui',
        ]);

        $this->actingAs($kader)
            ->delete(route('ibu-hamil.pemeriksaan.destroy', [$ibu, $pemeriksaan]))
            ->assertRedirect(route('ibu-hamil.show', $ibu))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pemeriksaan_kehamilan', ['id' => $pemeriksaan->id]);
    }

    public function test_pemeriksaan_milik_ibu_hamil_lain_lewat_url_salah_mendapat_404(): void
    {
        $kader = $this->akun('kader');
        $ibuA = IbuHamil::factory()->create();
        $ibuB = IbuHamil::factory()->create();
        $pemeriksaanMilikB = PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibuB->id,
            'id_user' => $kader->id,
        ]);

        $this->actingAs($kader)
            ->get(route('ibu-hamil.pemeriksaan.edit', [$ibuA, $pemeriksaanMilikB]))
            ->assertNotFound();

        $this->actingAs($kader)
            ->put(route('ibu-hamil.pemeriksaan.update', [$ibuA, $pemeriksaanMilikB]), $this->dataValid())
            ->assertNotFound();

        $this->actingAs($kader)
            ->delete(route('ibu-hamil.pemeriksaan.destroy', [$ibuA, $pemeriksaanMilikB]))
            ->assertNotFound();

        $this->assertDatabaseHas('pemeriksaan_kehamilan', ['id' => $pemeriksaanMilikB->id]);
    }

    public function test_orang_tua_dan_admin_tidak_bisa_menyimpan_pemeriksaan(): void
    {
        $ibu = IbuHamil::factory()->create();

        foreach (['admin', 'orang_tua'] as $role) {
            $user = $this->akun($role);

            $this->actingAs($user)
                ->post(route('ibu-hamil.pemeriksaan.store', $ibu), $this->dataValid())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('pemeriksaan_kehamilan', 0);
    }
}
