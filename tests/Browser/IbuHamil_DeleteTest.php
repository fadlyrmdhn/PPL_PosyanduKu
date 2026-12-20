<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class IbuHamil_DeleteTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_kader_menghapus_ibu_hamil_dan_pemeriksaannya_ikut_terhapus(): void
    {
        $kader = User::factory()->create(['role' => 'kader']);
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $ibu = IbuHamil::factory()->create([
            'id_unit' => $unit->id,
            'nama' => 'Siti Dihapus',
        ]);
        $pemeriksaan = PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id)
                ->waitForText('Detail Ibu Hamil')
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Data ibu hamil berhasil dihapus.')
                ->assertPathIs('/ibu-hamil')
                ->assertDontSee('Siti Dihapus');
        });

        $this->assertDatabaseMissing('ibu_hamil', ['id' => $ibu->id]);
        $this->assertDatabaseMissing('pemeriksaan_kehamilan', ['id' => $pemeriksaan->id]);
    }
}