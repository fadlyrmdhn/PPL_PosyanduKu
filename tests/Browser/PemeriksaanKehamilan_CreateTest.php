<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PemeriksaanKehamilan_CreateTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function kader(): User
    {
        return User::factory()->create(['role' => 'kader']);
    }

    private function isiTanggal(Browser $browser, string $name, string $ymd): void
    {
        $browser->script("document.querySelector('input[name=\"{$name}\"]').value = '{$ymd}';");
    }

    public function test_kader_menambah_pemeriksaan_kehamilan_valid(): void
    {
        $kader = $this->kader();
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $ibu = IbuHamil::factory()->create(['id_unit' => $unit->id, 'nama' => 'Rina Test']);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id . '/pemeriksaan/create')
                ->waitFor('input[name="usia_kandungan"]');

            $this->isiTanggal($browser, 'tanggal_periksa', now()->subDay()->toDateString());

            $browser->type('usia_kandungan', '24')
                ->type('berat_badan', '58.5')
                ->type('tekanan_darah', '120/80')
                ->type('keluhan', 'Pegal ringan')
                ->press('Simpan')
                ->waitForText('Data pemeriksaan kehamilan berhasil ditambahkan.')
                ->assertPathIs('/ibu-hamil/' . $ibu->id)
                ->assertSee('120/80');
        });

        $this->assertDatabaseHas('pemeriksaan_kehamilan', [
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'usia_kandungan' => 24,
            'tekanan_darah' => '120/80',
        ]);
    }

    public function test_tekanan_darah_sistolik_lebih_kecil_ditolak(): void
    {
        $kader = $this->kader();
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $ibu = IbuHamil::factory()->create(['id_unit' => $unit->id]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id . '/pemeriksaan/create')
                ->waitFor('input[name="usia_kandungan"]');

            $this->isiTanggal($browser, 'tanggal_periksa', now()->subDay()->toDateString());

            $browser->type('usia_kandungan', '20')
                ->type('berat_badan', '55')
                ->type('tekanan_darah', '70/120')
                ->press('Simpan')
                ->waitForText('Tekanan darah sistolik harus lebih besar dari diastolik.')
                ->assertPathIs('/ibu-hamil/' . $ibu->id . '/pemeriksaan/create');
        });
    }
}