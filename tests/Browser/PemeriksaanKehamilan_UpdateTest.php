<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PemeriksaanKehamilan_UpdateTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_kader_mengubah_data_pemeriksaan_kehamilan(): void
    {
        $kader = User::factory()->create(['role' => 'kader']);
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $ibu = IbuHamil::factory()->create(['id_unit' => $unit->id]);
        $pemeriksaan = PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'usia_kandungan' => 20,
            'tekanan_darah' => '115/75',
            'keluhan' => 'Keluhan awal',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu, $pemeriksaan) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id . '/pemeriksaan/' . $pemeriksaan->id . '/edit')
                ->waitFor('textarea[name="keluhan"], input[name="keluhan"]')
                ->clear('keluhan')
                ->type('keluhan', 'Kondisi membaik')
                ->press('Perbarui')
                ->waitForText('Data pemeriksaan kehamilan berhasil diperbarui.')
                ->assertPathIs('/ibu-hamil/' . $ibu->id)
                ->assertSee('Kondisi membaik');
        });

        $this->assertDatabaseHas('pemeriksaan_kehamilan', [
            'id' => $pemeriksaan->id,
            'keluhan' => 'Kondisi membaik',
        ]);
    }
}