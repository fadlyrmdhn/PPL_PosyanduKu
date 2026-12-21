<?php

namespace App\Support;

/**
 * Memecah isi artikel menjadi bagian-bagian terstruktur (Replace Method with Method Object).
 *   - baris "## Judul"   => ['tipe' => 'judul', 'teks' => ...]
 *   - baris "- butir"    => ['tipe' => 'daftar', 'butir' => [...]]
 *   - teks lainnya       => ['tipe' => 'paragraf', 'teks' => ...]
 * Baris kosong memisahkan paragraf. Hasilnya berupa data biasa, jadi aman dicetak dengan escape.
 */
class PemecahIsiArtikel
{
    /** @var array<int, array<string, mixed>> */
    private array $hasil = [];

    /** @var array<int, string> */
    private array $paragraf = [];

    /** @var array<int, string> */
    private array $butir = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pecah(string $isi): array
    {
        $this->hasil = $this->paragraf = $this->butir = [];

        foreach (preg_split('/\R/', trim($isi)) as $baris) {
            $this->proses(trim($baris));
        }

        $this->tutupParagraf();
        $this->tutupDaftar();

        return $this->hasil;
    }

    private function proses(string $baris): void
    {
        if ($baris === '') {
            $this->tutupSemua();
        } elseif (str_starts_with($baris, '## ')) {
            $this->tambahJudul($baris);
        } elseif (preg_match('/^[-*]\s+(.+)$/', $baris, $cocok)) {
            $this->tambahButir($cocok[1]);
        } else {
            $this->tambahTeks($baris);
        }
    }

    private function tambahJudul(string $baris): void
    {
        $this->tutupSemua();
        $this->hasil[] = ['tipe' => 'judul', 'teks' => trim(substr($baris, 3))];
    }

    private function tambahButir(string $butir): void
    {
        $this->tutupParagraf();
        $this->butir[] = $butir;
    }

    private function tambahTeks(string $baris): void
    {
        $this->tutupDaftar();
        $this->paragraf[] = $baris;
    }

    private function tutupSemua(): void
    {
        $this->tutupParagraf();
        $this->tutupDaftar();
    }

    private function tutupParagraf(): void
    {
        if ($this->paragraf) {
            $this->hasil[] = ['tipe' => 'paragraf', 'teks' => implode("\n", $this->paragraf)];
            $this->paragraf = [];
        }
    }

    private function tutupDaftar(): void
    {
        if ($this->butir) {
            $this->hasil[] = ['tipe' => 'daftar', 'butir' => $this->butir];
            $this->butir = [];
        }
    }
}
