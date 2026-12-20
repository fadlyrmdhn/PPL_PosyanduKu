<?php

namespace Tests\Feature;

use App\Models\LaporanBulanan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanBulananTest extends TestCase
{
    use RefreshDatabase;

    private User $kader;
    private User $orangTua;
    private UnitPosyandu $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kader = User::factory()->create([
            'role' => 'kader'
        ]);

        $this->orangTua = User::factory()->create([
            'role' => 'orang_tua'
        ]);

        $this->unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati',
        ]);
    }

    private function dataLaporan(array $override = []): array
    {
        return array_merge([
            'id_unit' => $this->unit->id,
            'bulan' => now()->month,
            'tahun' => now()->year,
            'jumlah_balita_hadir' => 20,
            'jumlah_balita_ditimbang' => 18,
            'catatan' => 'Kegiatan berjalan lancar.',
        ], $override);
    }

    public function test_kader_dapat_menambahkan_laporan_bulanan(): void
    {
        $response = $this->actingAs($this->kader)
            ->post(
                route('laporan-bulanan.store'),
                $this->dataLaporan()
            );

        $response->assertRedirect(route('laporan-bulanan.index'));

        $this->assertDatabaseHas('laporan_bulanan', [
            'id_unit' => $this->unit->id,
            'bulan' => now()->month,
            'tahun' => now()->year,
            'id_user' => $this->kader->id,
        ]);
    }

    public function test_jumlah_ditimbang_tidak_boleh_melebihi_jumlah_hadir(): void
    {
        $response = $this->actingAs($this->kader)->post(
            route('laporan-bulanan.store'),
            $this->dataLaporan([
                'jumlah_balita_ditimbang' => 21
            ])
        );

        $response->assertSessionHasErrors('jumlah_balita_ditimbang');

        $this->assertDatabaseCount('laporan_bulanan', 0);
    }

    public function test_laporan_dengan_unit_dan_periode_yang_sama_ditolak(): void
    {
        LaporanBulanan::create(
            $this->dataLaporan([
                'id_user' => $this->kader->id
            ])
        );

        $response = $this->actingAs($this->kader)
            ->from(route('laporan-bulanan.create'))
            ->post(
                route('laporan-bulanan.store'),
                $this->dataLaporan()
            );

        $response->assertSessionHasErrors('bulan');

        $this->assertDatabaseCount('laporan_bulanan', 1);
    }

    public function test_periode_masa_depan_ditolak(): void
    {
        $bulanDepan = now()->month === 12
            ? 1
            : now()->month + 1;

        $tahunDepan = now()->month === 12
            ? now()->year + 1
            : now()->year;

        $response = $this->actingAs($this->kader)->post(
            route('laporan-bulanan.store'),
            $this->dataLaporan([
                'bulan' => $bulanDepan,
                'tahun' => $tahunDepan
            ])
        );

        $response->assertSessionHasErrors('bulan');

        $this->assertDatabaseCount('laporan_bulanan', 0);
    }

    public function test_orang_tua_mendapatkan_403_saat_membuka_laporan(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('laporan-bulanan.index'))
            ->assertForbidden();
    }

    public function test_kader_dapat_memperbarui_catatan_laporan(): void
    {
        $laporan = LaporanBulanan::create(
            $this->dataLaporan([
                'id_user' => $this->kader->id
            ])
        );

        $response = $this->actingAs($this->kader)->put(
            route('laporan-bulanan.update', $laporan),
            $this->dataLaporan([
                'catatan' => 'Catatan sudah diperbarui.'
            ])
        );

        $response->assertRedirect(route('laporan-bulanan.index'));

        $this->assertDatabaseHas('laporan_bulanan', [
            'id' => $laporan->id,
            'catatan' => 'Catatan sudah diperbarui.',
        ]);
    }

    public function test_daftar_laporan_dapat_dibuka_dan_difilter(): void
    {
        LaporanBulanan::create(
            $this->dataLaporan([
                'id_user' => $this->kader->id
            ])
        );

        $response = $this->actingAs($this->kader)->get(
            route('laporan-bulanan.index', [
                'bulan' => now()->month,
                'tahun' => now()->year,
                'id_unit' => $this->unit->id,
            ])
        );

        $response->assertOk();
        $response->assertSee('Posyandu Melati');
    }
}
