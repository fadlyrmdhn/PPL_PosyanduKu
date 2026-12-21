<?php

namespace Tests\Browser;

use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class IbuHamil_CreateTest extends DuskTestCase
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

    private function isiTanggal(Browser $browser, string $name, string $ymd): void
    {
        $browser->script("document.querySelector('input[name=\"{$name}\"]').value = '{$ymd}';");
    }

    public function test_kader_menambah_data_ibu_hamil_valid(): void
    {
        $kader = $this->kader();
        $unit = $this->unit();

        $this->browse(function (Browser $browser) use ($kader, $unit) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/create')
                ->waitFor('input[name="nama"]')
                ->type('nama', 'Siti Rahmawati')
                ->type('nik', '3273015204950099')
                ->select('id_unit', (string) $unit->id);

            $this->isiTanggal($browser, 'tanggal_lahir', '1996-05-15');

            $browser->type('no_hp', '081234567890')
                ->type('alamat', 'Jl. Melati No. 10, RW 01')
                ->press('Simpan')
                ->waitForText('Data ibu hamil berhasil ditambahkan.')
                ->assertSee('Siti Rahmawati');
        });

        $this->assertDatabaseHas('ibu_hamil', [
            'nama' => 'Siti Rahmawati',
            'nik' => '3273015204950099',
            'id_unit' => $unit->id,
        ]);
    }

    public function test_form_kosong_menampilkan_pesan_validasi(): void
    {
        $kader = $this->kader();
        $this->unit();

        $this->browse(function (Browser $browser) use ($kader) {
            $browser->loginAs($kader)
                ->visit('/ibu-hamil/create')
                ->waitFor('input[name="nama"]')
                ->press('Simpan')
                ->waitForText('Nama ibu hamil wajib diisi.')
                ->assertSee('NIK wajib diisi.')
                ->assertSee('Tanggal lahir wajib diisi.')
                ->assertPathIs('/ibu-hamil/create');
        });

        $this->assertDatabaseCount('ibu_hamil', 0);
    }
}