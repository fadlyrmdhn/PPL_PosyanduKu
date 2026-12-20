<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class StokVitaminObat extends Model
{
    use HasFactory;

    public const JENIS = ['vitamin', 'obat'];

    public const TIPE_TAMBAH = 'tambah';
    public const TIPE_KURANG = 'kurang';
    public const TIPE_PENYESUAIAN = [self::TIPE_TAMBAH, self::TIPE_KURANG];

    /** Pilihan filter peringatan => nama scope. */
    public const PERINGATAN = [
        'menipis' => 'menipis',
        'mendekati' => 'mendekatiKedaluwarsa',
        'kedaluwarsa' => 'kedaluwarsa',
    ];

    public const PER_HALAMAN = 10;

    /** Batas hari untuk penanda "mendekati kedaluwarsa". */
    public const BATAS_HARI_MENDEKATI_KEDALUWARSA = 30;

    protected $table = 'stok_vitamin_obat';

    protected $fillable = ['nama', 'jenis', 'jumlah', 'satuan', 'tanggal_kedaluwarsa', 'stok_minimum'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_minimum' => 'integer',
            'tanggal_kedaluwarsa' => 'date',
        ];
    }

    /**
     * Tanggal hari ini menurut WIB. config/app.php (milik bersama) masih UTC, sehingga pukul 00.00-07.00 WIB
     * "hari ini" versi UTC masih kemarin dan penanda kedaluwarsa meleset satu hari.
     */
    public static function hariIni(): Carbon
    {
        return now('Asia/Jakarta')->startOfDay();
    }

    /** Stok menipis: jumlah sudah di bawah atau sama dengan batas minimum. */
    public function scopeMenipis(Builder $query): Builder
    {
        return $query->whereColumn('jumlah', '<=', 'stok_minimum');
    }

    public function scopeKedaluwarsa(Builder $query): Builder
    {
        return $query->whereDate('tanggal_kedaluwarsa', '<', static::hariIni()->toDateString());
    }

    public function scopeMendekatiKedaluwarsa(Builder $query): Builder
    {
        return $query
            ->whereDate('tanggal_kedaluwarsa', '>=', static::hariIni()->toDateString())
            ->whereDate('tanggal_kedaluwarsa', '<=', static::hariIni()->addDays(self::BATAS_HARI_MENDEKATI_KEDALUWARSA)->toDateString());
    }

    /** Cari berdasarkan nama. */
    public function scopeCari(Builder $query, mixed $kata): Builder
    {
        return filled($kata) && is_string($kata) ? $query->where('nama', 'like', "%{$kata}%") : $query;
    }

    /** Saring berdasarkan jenis; nilai yang tidak dikenal diabaikan. */
    public function scopeJenis(Builder $query, mixed $jenis): Builder
    {
        return in_array($jenis, self::JENIS, true) ? $query->where('jenis', $jenis) : $query;
    }

    /** Saring berdasarkan kunci peringatan (lihat PERINGATAN); kunci tidak dikenal diabaikan. */
    public function scopePeringatan(Builder $query, ?string $kunci): Builder
    {
        return $kunci !== null ? $query->{self::PERINGATAN[$kunci]}() : $query;
    }

    /** Kunci peringatan yang valid, atau null bila nilainya tidak dikenal. */
    public static function kunciPeringatan(mixed $nilai): ?string
    {
        return is_string($nilai) && array_key_exists($nilai, self::PERINGATAN) ? $nilai : null;
    }

    /** Daftar stok untuk halaman index (Hide Delegate dari controller). */
    public static function daftar(mixed $kata, mixed $jenis, ?string $peringatan): LengthAwarePaginator
    {
        return static::query()
            ->cari($kata)
            ->jenis($jenis)
            ->peringatan($peringatan)
            ->orderBy('nama')
            ->orderBy('tanggal_kedaluwarsa')
            ->paginate(self::PER_HALAMAN);
    }

    /**
     * Jumlah item per jenis peringatan (dipakai halaman index dan widget dashboard).
     *
     * @return array<string, int>
     */
    public static function ringkasanPeringatan(): array
    {
        return [
            'menipis' => static::menipis()->count(),
            'mendekati' => static::mendekatiKedaluwarsa()->count(),
            'kedaluwarsa' => static::kedaluwarsa()->count(),
        ];
    }

    /**
     * Menambah/mengurangi stok (FR-07). Pengurangan dilakukan atomik di database sehingga stok
     * tidak bisa menjadi negatif walau ada dua permintaan bersamaan.
     *
     * @return bool false bila pengurangan ditolak karena stok tidak cukup
     */
    public function sesuaikan(string $tipe, int $jumlah): bool
    {
        if ($tipe === self::TIPE_TAMBAH) {
            $this->increment('jumlah', $jumlah);

            return true;
        }

        return static::whereKey($this->getKey())
            ->where('jumlah', '>=', $jumlah)
            ->decrement('jumlah', $jumlah) > 0;
    }

    public function pesanPenyesuaian(string $tipe, int $jumlah): string
    {
        $kata = $tipe === self::TIPE_TAMBAH ? 'ditambah' : 'dikurangi';

        return "Stok {$this->nama} {$kata} {$jumlah} {$this->satuan}.";
    }

    public function pesanStokTidakCukup(): string
    {
        return "Stok {$this->nama} tidak cukup. Sisa stok: {$this->fresh()->jumlah} {$this->satuan}.";
    }

    public function isHabis(): bool
    {
        return $this->jumlah === 0;
    }

    public function isMenipis(): bool
    {
        return ! $this->isHabis() && $this->jumlah <= $this->stok_minimum;
    }

    public function isKedaluwarsa(): bool
    {
        return $this->tanggal_kedaluwarsa->toDateString() < static::hariIni()->toDateString();
    }

    public function isMendekatiKedaluwarsa(): bool
    {
        return ! $this->isKedaluwarsa()
            && $this->tanggal_kedaluwarsa->toDateString() <= static::hariIni()->addDays(self::BATAS_HARI_MENDEKATI_KEDALUWARSA)->toDateString();
    }

    /**
     * Penanda untuk tabel: label => tingkat ('red' = bahaya, 'amber' = waspada).
     *
     * @return array<string, string>
     */
    public function peringatan(): array
    {
        $daftar = [];

        if ($this->isHabis()) {
            $daftar['Habis'] = 'red';
        } elseif ($this->isMenipis()) {
            $daftar['Menipis'] = 'amber';
        }

        if ($this->isKedaluwarsa()) {
            $daftar['Kedaluwarsa'] = 'red';
        } elseif ($this->isMendekatiKedaluwarsa()) {
            $daftar['Mendekati kedaluwarsa'] = 'amber';
        }

        return $daftar;
    }
}
