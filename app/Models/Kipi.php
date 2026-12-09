<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kipi extends Model
{
    use HasFactory;

    public const TINGKAT_KEPARAHAN = ['ringan', 'sedang', 'berat'];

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
}
