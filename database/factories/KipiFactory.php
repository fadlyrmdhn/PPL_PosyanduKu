<?php

namespace Database\Factories;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Kipi;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kipi>
 */
class KipiFactory extends Factory
{
    protected $model = Kipi::class;

    public function definition(): array
    {
        return [
            'id_user' => fn () => User::factory()->role('kader')->create()->id,
            'id_balita' => function () {
                $unit = UnitPosyandu::first() ?? UnitPosyandu::create([
                    'nama_pos' => 'Posyandu Test',
                    'rw_dusun' => 'RW 01',
                    'alamat' => 'Jl. Melati No. 1',
                ]);

                return Balita::create([
                    'id_unit' => $unit->id,
                    'nama' => fake()->name(),
                    'nik' => fake()->unique()->numerify('################'),
                    'tanggal_lahir' => now()->subMonths(6)->toDateString(),
                    'jenis_kelamin' => fake()->randomElement(['L', 'P']),
                ])->id;
            },
            'id_imunisasi' => function (array $attrs) {
                $vaksin = Vaksin::first() ?? Vaksin::create([
                    'nama_vaksin' => 'BCG ' . fake()->unique()->word(),
                    'usia_pemberian_bulan' => 1,
                    'dosis_ke' => 1,
                ]);

                return Imunisasi::create([
                    'id_balita' => $attrs['id_balita'],
                    'id_vaksin' => $vaksin->id,
                    'tanggal_pemberian' => now()->subDays(3)->toDateString(),
                    'dosis_ke' => 1,
                    'id_user' => $attrs['id_user'],
                ])->id;
            },
            'jenis_reaksi' => fake()->randomElement(['Demam ringan', 'Bengkak di area suntik', 'Ruam kulit', 'Rewel']),
            'tingkat_keparahan' => fake()->randomElement(Kipi::TINGKAT_KEPARAHAN),
            'tanggal_kejadian' => now()->subDay()->toDateString(),
            'tindak_lanjut' => fake()->sentence(),
        ];
    }
}
