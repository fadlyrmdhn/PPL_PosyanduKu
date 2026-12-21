<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kipi extends Model
{
    use HasFactory;

    public const TINGKAT_KEPARAHAN = ['ringan', 'sedang', 'berat'];

    public const LABEL_KEPARAHAN = [
        'ringan' => 'Ringan',
        'sedang' => 'Sedang',
        'berat' => 'Berat',
    ];

    public const WARNA_KEPARAHAN = [
        'ringan' => 'pk-badge teal',
        'sedang' => 'pk-badge warm',
        'berat' => 'pk-badge bg-danger-subtle text-danger-emphasis',
    ];

    protected $table = 'kipi';

    protected $fillable = [
        'id_balita',
        'id_imunisasi',
        'jenis_reaksi',
        'tingkat_keparahan',
        'tanggal_kejadian',
        'tindak_lanjut',
        'id_user',
    ];

    protected function casts(): array
    {
        return ['tanggal_kejadian' => 'date'];
    }

    public function balita(): BelongsTo
    {
        return $this->belongsTo(Balita::class, 'id_balita');
    }

    public function imunisasi(): BelongsTo
    {
        return $this->belongsTo(Imunisasi::class, 'id_imunisasi');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function labelKeparahan(): string
    {
        return self::LABEL_KEPARAHAN[$this->tingkat_keparahan] ?? ucfirst((string) $this->tingkat_keparahan);
    }

    public function badgeClass(): string
    {
        return self::WARNA_KEPARAHAN[$this->tingkat_keparahan] ?? 'pk-badge';
    }

    public function isBerat(): bool
    {
        return $this->tingkat_keparahan === 'berat';
    }

    /**
     * Tentukan apakah kasus KIPI memerlukan pemantauan/rujukan medis lanjutan.
     */
    public function butuhRujukan(): bool
    {
        if ($this->isBerat()) {
            return true;
        }

        $tindakLanjut = strtolower((string) $this->tindak_lanjut);
        foreach (['rujuk', 'puskesmas', 'dokter', 'igd', 'rumah sakit'] as $kataKunci) {
            if (str_contains($tindakLanjut, $kataKunci)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hitung selisih hari antara pemberian imunisasi dan kejadian KIPI.
     */
    public function selisihHariSetelahImunisasi(): ?int
    {
        if (! $this->imunisasi?->tanggal_pemberian || ! $this->tanggal_kejadian) {
            return null;
        }

        return (int) $this->imunisasi->tanggal_pemberian->diffInDays($this->tanggal_kejadian);
    }

    /**
     * Susun ringkasan klinis satu baris untuk tampilan detail maupun laporan.
     */
    public function ringkasanSingkat(): string
    {
        $vaksin = $this->imunisasi?->vaksin?->nama_vaksin ?? 'Vaksin tidak diketahui';
        $selisih = $this->selisihHariSetelahImunisasi();
        $jeda = $selisih !== null ? " ({$selisih} hari pasca imunisasi)" : '';

        return sprintf('%s — %s [%s]%s', $vaksin, $this->jenis_reaksi, $this->labelKeparahan(), $jeda);
    }

    /**
     * Validasi aturan domain KIPI terhadap catatan imunisasi dan balita terkait.
     *
     * @return array<string, string> Daftar error terindeks nama field
     */
    public static function cekKesesuaianImunisasi(?Imunisasi $imunisasi, int|string|null $idBalita, ?string $tanggalKejadian): array
    {
        $errors = [];

        if (! $imunisasi) {
            return $errors;
        }

        if ($idBalita && (int) $imunisasi->id_balita !== (int) $idBalita) {
            $errors['id_imunisasi'] = 'Imunisasi yang dipilih bukan milik balita tersebut.';
        }

        if ($tanggalKejadian) {
            $tglKejadian = Carbon::parse($tanggalKejadian)->startOfDay();
            $tglImunisasi = $imunisasi->tanggal_pemberian->copy()->startOfDay();

            if ($tglKejadian->lt($tglImunisasi)) {
                $errors['tanggal_kejadian'] = 'Tanggal kejadian tidak boleh sebelum tanggal pemberian imunisasi.';
            } elseif ($tglKejadian->gt(Carbon::today())) {
                $errors['tanggal_kejadian'] = 'Tanggal kejadian tidak boleh di masa depan.';
            }
        }

        return $errors;
    }

    public function scopeCariBalita(Builder $query, string $kataKunci): Builder
    {
        $kataKunci = trim($kataKunci);
        if ($kataKunci === '') {
            return $query;
        }

        return $query->whereHas('balita', fn (Builder $q) => $q->where('nama', 'like', "%{$kataKunci}%"));
    }

    public function scopeKeparahan(Builder $query, ?string $keparahan): Builder
    {
        if (! $keparahan || ! in_array($keparahan, self::TINGKAT_KEPARAHAN, true)) {
            return $query;
        }

        return $query->where('tingkat_keparahan', $keparahan);
    }

    public function scopeVaksin(Builder $query, ?int $idVaksin): Builder
    {
        if (! $idVaksin) {
            return $query;
        }

        return $query->whereHas('imunisasi', fn (Builder $q) => $q->where('id_vaksin', $idVaksin));
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        if ($dari) {
            $query->whereDate('tanggal_kejadian', '>=', Carbon::parse($dari)->toDateString());
        }

        if ($sampai) {
            $query->whereDate('tanggal_kejadian', '<=', Carbon::parse($sampai)->toDateString());
        }

        return $query;
    }

    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('tanggal_kejadian')->orderByDesc('id');
    }

    /**
     * Terapkan seluruh filter daftar KIPI secara terpusat.
     */
    public static function filterDaftar(array $filters): Builder
    {
        return static::with(['balita', 'imunisasi.vaksin', 'pencatat'])
            ->cariBalita((string) ($filters['q'] ?? ''))
            ->keparahan($filters['keparahan'] ?? null)
            ->vaksin(isset($filters['vaksin']) ? (int) $filters['vaksin'] : null)
            ->periode($filters['dari'] ?? null, $filters['sampai'] ?? null)
            ->terbaru();
    }

    /**
     * Ringkasan jumlah kasus KIPI per tingkat keparahan.
     */
    public static function ringkasan(): array
    {
        $perKeparahan = static::query()
            ->selectRaw('tingkat_keparahan, COUNT(*) as total')
            ->groupBy('tingkat_keparahan')
            ->pluck('total', 'tingkat_keparahan');

        $ringan = (int) ($perKeparahan['ringan'] ?? 0);
        $sedang = (int) ($perKeparahan['sedang'] ?? 0);
        $berat = (int) ($perKeparahan['berat'] ?? 0);

        return [
            'total' => $ringan + $sedang + $berat,
            'ringan' => $ringan,
            'sedang' => $sedang,
            'berat' => $berat,
        ];
    }

    /**
     * Susun rekapitulasi kasus KIPI per jenis vaksin beserta daftar kasus berat.
     */
    public static function susunRekap(?string $dari = null, ?string $sampai = null): array
    {
        $daftarKipi = static::with(['balita', 'imunisasi.vaksin', 'pencatat'])
            ->periode($dari, $sampai)
            ->terbaru()
            ->get();

        $rekapPerVaksin = $daftarKipi
            ->groupBy(fn (self $item) => $item->imunisasi?->vaksin?->nama_vaksin ?? 'Tidak Diketahui')
            ->map(function ($grup, string $namaVaksin) {
                return [
                    'nama_vaksin' => $namaVaksin,
                    'ringan' => $grup->where('tingkat_keparahan', 'ringan')->count(),
                    'sedang' => $grup->where('tingkat_keparahan', 'sedang')->count(),
                    'berat' => $grup->where('tingkat_keparahan', 'berat')->count(),
                    'total' => $grup->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $kasusBerat = $daftarKipi->where('tingkat_keparahan', 'berat')->values();

        return [
            'rekapPerVaksin' => $rekapPerVaksin,
            'kasusBerat' => $kasusBerat,
            'ringkasan' => [
                'total' => $daftarKipi->count(),
                'ringan' => $daftarKipi->where('tingkat_keparahan', 'ringan')->count(),
                'sedang' => $daftarKipi->where('tingkat_keparahan', 'sedang')->count(),
                'berat' => $kasusBerat->count(),
            ],
        ];
    }
}
