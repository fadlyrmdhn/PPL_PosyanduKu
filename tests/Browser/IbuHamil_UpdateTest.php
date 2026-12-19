<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class IbuHamil_UpdateTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function kader(): User
    {
        return User::factory()->create(['role' => 'kader']);
    }

    private function unit(string $nama = 'Posyandu Melati'): UnitPosyandu
    {
        return UnitPosyandu::firstOrCreate(
            ['nama_pos' => $nama],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
    }

    public function test_kader_mengubah_data_ibu_hamil_valid(): void
    {
        $kader = $this->kader();
        $unit = $this->unit();
        $ibu = IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Siti Awal',
            'nik' => '3273015204950011',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
            ->visit('/ibu-hamil/' . $ibu->id . '/edit')
            ->waitFor('input[name="nama"]')
            ->clear('nama')
            ->type('nama', 'Siti Diubah')
            ->press('Perbarui')
            ->waitForText('Data ibu hamil berhasil diperbarui.')
            ->assertPathIs('/ibu-hamil/' . $ibu->id)
            ->assertSee('Siti Diubah');
        });

        $this->assertDatabaseHas('ibu_hamil', [
            'id' => $ibu->id,
            'nama' => 'Siti Diubah',
            'nik' => '3273015204950011',
        ]);
    }

    public function test_update_nik_duplikat_ibu_lain_ditolak(): void
    {
        $kader = $this->kader();
        $unit = $this->unit();
        IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nik' => '3273015204950022',
        ]);
        $ibu = IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nik' => '3273015204950033',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
            ->visit('/ibu-hamil/' . $ibu->id . '/edit')
            ->waitFor('input[name="nik"]')
            ->clear('nik')
            ->type('nik', '3273015204950022')
            ->press('Perbarui')
            ->waitForText('NIK sudah terdaftar pada ibu hamil lain.')
            ->assertPathIs('/ibu-hamil/' . $ibu->id . '/edit');
        });

        $this->assertDatabaseHas('ibu_hamil', [
            'id' => $ibu->id,
            'nik' => '3273015204950033',
        ]);
    }
}