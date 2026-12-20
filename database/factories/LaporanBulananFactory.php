<?php

namespace Database\Factories;

use App\Models\LaporanBulanan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LaporanBulananFactory extends Factory
{
    protected $model = LaporanBulanan::class;

    public function definition(): array
    {
        $hadir = fake()->numberBetween(10, 50);

        return [
            'id_unit' => UnitPosyandu::factory(),
            'bulan' => fake()->numberBetween(1, 12),
            'tahun' => 2026,
            'jumlah_balita_hadir' => $hadir,
            'jumlah_balita_ditimbang' => fake()->numberBetween(0, $hadir),
            'catatan' => fake()->optional()->sentence(),
            'id_user' => User::factory(),
        ];
    }
}
