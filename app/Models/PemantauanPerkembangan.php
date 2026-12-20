<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PemantauanPerkembanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemantauanPerkembangan extends Model
{
    /** @use HasFactory<PemantauanPerkembanganFactory> */
    use HasFactory;

    public const STATUS_SESUAI = 'sesuai';
    public const STATUS_MERAGUKAN = 'meragukan';
    public const STATUS_PERLU_RUJUKAN = 'perlu_rujukan';

    public const STATUS_ASPEK = [
        self::STATUS_SESUAI,
        self::STATUS_MERAGUKAN,
        self::STATUS_PERLU_RUJUKAN,
    ];

    public const LABEL_ASPEK = [
        self::STATUS_SESUAI        => 'Sesuai',
        self::STATUS_MERAGUKAN     => 'Meragukan',
        self::STATUS_PERLU_RUJUKAN => 'Perlu Rujukan',
    ];

    public const INTERPRETASI_SESUAI   = 'Sesuai usia';
    public const INTERPRETASI_DIPANTAU = 'Perlu dipantau';
    public const INTERPRETASI_RUJUKAN  = 'Perlu rujukan';

    protected $table = 'pemantauan_perkembangan';

    protected $fillable = [
        'id_balita',
        'tanggal_kunjungan',
        'usia_bulan',
        'motorik',
        'bahasa',
        'sosial',
        'interpretasi',
        'catatan',
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kunjungan' => 'date',
            'usia_bulan'        => 'integer',
        ];
    }

    public function balita(): BelongsTo
    {
        return $this->belongsTo(Balita::class, 'id_balita');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Hitung usia balita dalam bulan pada tanggal kunjungan.
     */
    public static function hitungUsiaBulan(Balita $balita, Carbon|string $tanggalKunjungan): int
    {
        return (int) $balita->tanggal_lahir->diffInMonths(Carbon::parse($tanggalKunjungan));
    }

    /**
     * Tentukan interpretasi otomatis dari tiga aspek perkembangan (motorik, bahasa, sosial).
     */
    public static function tentukanInterpretasi(string $motorik, string $bahasa, string $sosial): string
    {
        $aspek = [$motorik, $bahasa, $sosial];

        if (in_array(self::STATUS_PERLU_RUJUKAN, $aspek, true)) {
            return self::INTERPRETASI_RUJUKAN;
        }

        if (in_array(self::STATUS_MERAGUKAN, $aspek, true)) {
            return self::INTERPRETASI_DIPANTAU;
        }

        return self::INTERPRETASI_SESUAI;
    }

    public static function labelAspek(string $status): string
    {
        return self::LABEL_ASPEK[$status] ?? $status;
    }

    public static function badgeAspek(string $status): string
    {
        return match ($status) {
            self::STATUS_SESUAI        => 'badge-sg-normal',
            self::STATUS_MERAGUKAN     => 'badge-sg-kurang',
            self::STATUS_PERLU_RUJUKAN => 'badge-sg-buruk',
            default                    => 'teal',
        };
    }

    public static function badgeInterpretasi(string $interpretasi): string
    {
        return match ($interpretasi) {
            self::INTERPRETASI_SESUAI   => 'badge-sg-normal',
            self::INTERPRETASI_DIPANTAU => 'badge-sg-kurang',
            self::INTERPRETASI_RUJUKAN  => 'badge-sg-buruk',
            default                     => 'teal',
        };
    }
}

