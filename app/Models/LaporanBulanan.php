<?php

namespace App\Models;

use App\Models\Concerns\HasUnitAndUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanBulanan extends Model
{
    use HasFactory, HasUnitAndUser;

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
}
