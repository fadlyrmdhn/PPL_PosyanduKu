<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class IbuHamil_ReadTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_kader_melihat_daftar_dan_detail_ibu_hamil(): void
    {
        $kader = User::factory()->create(['role' => 'kader']);
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );

        $ibuA = IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Rina Marlina',
            'nik' => '3273015204950001',
        ]);
        IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Dewi Kartika',
            'nik' => '3273016508930002',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibuA) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil')
                ->waitForText('Rina Marlina')
                ->assertSee('Dewi Kartika')
                ->visit('/ibu-hamil/' . $ibuA->id)
                ->waitForText('Detail Ibu Hamil')
                ->assertSee('Rina Marlina')
                ->assertSee('3273015204950001');
        });
    }
}