<?php

namespace Database\Factories;

use App\Models\ArtikelEdukasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtikelEdukasi>
 */
class ArtikelEdukasiFactory extends Factory
{
    protected $model = ArtikelEdukasi::class;

    public function definition(): array
    {
        return [
            'id_user' => null,
            'judul' => fake()->sentence(5),
            'kategori' => fake()->randomElement(array_keys(ArtikelEdukasi::KATEGORI)),
            'ringkasan' => fake()->sentence(10),
            'isi' => fake()->paragraphs(3, true),
            'status' => ArtikelEdukasi::STATUS_DIPUBLIKASIKAN,
            'tanggal_publikasi' => ArtikelEdukasi::sekarang(),
            'jumlah_dibaca' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ArtikelEdukasi::STATUS_DRAFT, 'tanggal_publikasi' => null]);
    }

    public function kategori(string $kategori): static
    {
        return $this->state(fn () => ['kategori' => $kategori]);
    }
}
