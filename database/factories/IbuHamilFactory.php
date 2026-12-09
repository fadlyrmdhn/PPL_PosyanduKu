<?php

namespace Database\Factories;

use App\Models\IbuHamil;
use App\Models\UnitPosyandu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IbuHamil>
 */
class IbuHamilFactory extends Factory
{
    protected $model = IbuHamil::class;

    public function definition(): array
    {
        return [
            'id_unit' => fn () => UnitPosyandu::create([
                'nama_pos' => 'Posyandu '.fake()->unique()->words(2, true),
                'rw_dusun' => 'RW '.fake()->numerify('##'),
                'alamat' => fake()->address(),
            ])->id,
            'nama' => fake('id_ID')->name('female'),
            'nik' => fake()->unique()->numerify('################'),
            'tanggal_lahir' => fake()->dateTimeBetween('-42 years', '-18 years')->format('Y-m-d'),
            'no_hp' => '08'.fake()->numerify('##########'),
            'alamat' => fake()->address(),
        ];
    }
}
