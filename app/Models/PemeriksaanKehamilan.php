<?php

namespace App\Models;

use Database\Factories\PemeriksaanKehamilanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemeriksaanKehamilan extends Model
{
    /** @use HasFactory<PemeriksaanKehamilanFactory> */
    use HasFactory;

    protected $table = 'pemeriksaan_kehamilan';

    protected $fillable = [
        'id_ibu_hamil',
        'tanggal_periksa',
        'usia_kandungan',
        'berat_badan',
        'tekanan_darah',
        'keluhan',
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_periksa' => 'date',
            'berat_badan' => 'decimal:2',
        ];
    }

    public function ibuHamil(): BelongsTo
    {
        return $this->belongsTo(IbuHamil::class, 'id_ibu_hamil');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
