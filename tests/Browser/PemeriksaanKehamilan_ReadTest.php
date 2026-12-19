<?php

namespace Tests\Browser;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PemeriksaanKehamilan_ReadTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_riwayat_pemeriksaan_tampil_di_detail_ibu_hamil(): void
    {
        $kader = User::factory()->create(['role' => 'kader']);
        $unit = UnitPosyandu::firstOrCreate(
            ['nama_pos' => 'Posyandu Melati'],
            ['rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati No. 1']
        );
        $ibu = IbuHamil::factory()->create(['id_unit' => $unit->id, 'nama' => 'Dewi Test']);
        PemeriksaanKehamilan::factory()->create([
            'id_ibu_hamil' => $ibu->id,
            'id_user' => $kader->id,
            'usia_kandungan' => 28,
            'tekanan_darah' => '118/76',
            'keluhan' => 'Cepat lelah',
        ]);

        $this->browse(function (Browser $browser) use ($kader, $ibu) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/' . $ibu->id)
                ->waitForText('Detail Ibu Hamil')
                ->assertSee('Dewi Test')
                ->assertSee('118/76')
                ->assertSee('Cepat lelah');
        });
    }
}