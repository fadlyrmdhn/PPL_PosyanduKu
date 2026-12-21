<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PemeriksaanKehamilan_DeleteTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_kader_menghapus_data_pemeriksaan_kehamilan(): void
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
            'keluhan' => 'Data periksa dihapus',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id)
                ->waitForText('Data periksa dihapus')
                ->click('button[title="Hapus"]')
                ->acceptDialog()
                ->waitForText('Data pemeriksaan kehamilan berhasil dihapus.')
                ->assertPathIs('/ibu-hamil/' . $ibu->id)
                ->assertDontSee('Data periksa dihapus');
        });

        $this->assertDatabaseMissing('pemeriksaan_kehamilan', ['id' => $pemeriksaan->id]);
    }
}