<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LaporanBulanan extends Model
{
    use HasFactory;
    protected $table = 'laporan_bulanan';

    protected $fillable = [
        'id_unit',
        'bulan',
        'tahun',
        'jumlah_balita_hadir',
        'jumlah_balita_ditimbang',
        'catatan',
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'jumlah_balita_hadir' => 'integer',
            'jumlah_balita_ditimbang' => 'integer',
        ];
    }

    public function unitPosyandu(): BelongsTo
    {
        return $this->belongsTo(UnitPosyandu::class, 'id_unit', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class,'id_user');
    }
}
