<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Tampilan isi sebuah artikel edukasi: ringkasan, waktu baca, dan pemecahan menjadi bagian.
 * Dipisahkan dari model ArtikelEdukasi (Extract Class) agar model fokus pada data dan status.
 */
class IsiArtikel
{
    /** Perkiraan kecepatan membaca (kata per menit) untuk menghitung waktu baca. */
    public const KATA_PER_MENIT = 200;

    public function __construct(
        private readonly string $isi,
        private readonly ?string $ringkasan = null,
    ) {}

    /** Ringkasan yang ditulis pengelola, atau potongan awal isi bila ringkasan kosong. */
    public function ringkasanTampil(int $batas = 140): string
    {
        if (filled($this->ringkasan)) {
            return Str::limit($this->ringkasan, $batas);
        }

        $polos = preg_replace('/^\s*(##\s+|[-*]\s+)/m', '', $this->isi);

        return Str::limit(trim(preg_replace('/\s+/', ' ', $polos)), $batas);
    }

    /** Perkiraan waktu baca dalam menit (minimal 1). */
    public function waktuBaca(): int
    {
        $jumlahKata = str_word_count(strip_tags($this->isi), 0, '0123456789');

        return max(1, (int) ceil($jumlahKata / self::KATA_PER_MENIT));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bagian(): array
    {
        return (new PemecahIsiArtikel)->pecah($this->isi);
    }
}
