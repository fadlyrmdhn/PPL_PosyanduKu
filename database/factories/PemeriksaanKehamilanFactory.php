<?php

namespace Database\Factories;

use App\Models\IbuHamil;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PemeriksaanKehamilan>
 */
class PemeriksaanKehamilanFactory extends Factory
{
    protected $model = PemeriksaanKehamilan::class;

    public function definition(): array
    {
        $sistolik = fake()->numberBetween(100, 130);
        $diastolik = fake()->numberBetween(60, 85);

        return [
            'id_ibu_hamil' => IbuHamil::factory(),
            'tanggal_periksa' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'usia_kandungan' => fake()->numberBetween(1, 42),
            'berat_badan' => fake()->randomFloat(2, 42, 85),
            'tekanan_darah' => "{$sistolik}/{$diastolik}",
            'keluhan' => fake()->optional()->sentence(),
            'id_user' => User::factory()->kader(),
        ];
    }
}
