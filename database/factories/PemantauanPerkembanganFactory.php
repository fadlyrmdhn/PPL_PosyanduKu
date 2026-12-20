<?php

namespace Database\Factories;

use App\Models\Balita;
use App\Models\PemantauanPerkembangan;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PemantauanPerkembangan>
 */
class PemantauanPerkembanganFactory extends Factory
{
    protected $model = PemantauanPerkembangan::class;

    public function definition(): array
    {
        $motorik = PemantauanPerkembangan::STATUS_SESUAI;
        $bahasa = PemantauanPerkembangan::STATUS_SESUAI;
        $sosial = PemantauanPerkembangan::STATUS_SESUAI;

        return [
            'id_balita' => function () {
                $unit = UnitPosyandu::first() ?? UnitPosyandu::create([
                    'nama_pos' => 'Posyandu Melati',
                    'rw_dusun' => 'RW 01',
                    'alamat'   => 'Jl. Melati No. 1',
                ]);

                return Balita::create([
                    'id_unit'       => $unit->id,
                    'nama'          => fake()->name(),
                    'nik'           => fake()->unique()->numerify('3273############'),
                    'tanggal_lahir' => now()->subMonths(12)->toDateString(),
                    'jenis_kelamin' => fake()->randomElement(['L', 'P']),
                ])->id;
            },
            'tanggal_kunjungan' => now()->toDateString(),
            'usia_bulan'        => 12,
            'motorik'           => $motorik,
            'bahasa'            => $bahasa,
            'sosial'            => $sosial,
            'interpretasi'      => PemantauanPerkembangan::tentukanInterpretasi($motorik, $bahasa, $sosial),
            'catatan'           => null,
            'id_user'           => fn () => User::factory()->kader()->create()->id,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PemantauanPerkembangan $pemantauan) {
            if (! $pemantauan->isDirty('interpretasi') || empty($pemantauan->interpretasi)) {
                $pemantauan->interpretasi = PemantauanPerkembangan::tentukanInterpretasi(
                    $pemantauan->motorik,
                    $pemantauan->bahasa,
                    $pemantauan->sosial,
                );
            }
        });
    }
}

