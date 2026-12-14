<?php

namespace App\Models;

use Database\Factories\IbuHamilFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IbuHamil extends Model
{
    /** @use HasFactory<IbuHamilFactory> */
    use HasFactory;

    protected $table = 'ibu_hamil';

    protected $fillable = [
        'id_unit',
        'nama',
        'nik',
        'tanggal_lahir',
        'no_hp',
        'alamat',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitPosyandu::class, 'id_unit');
    }

    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(PemeriksaanKehamilan::class, 'id_ibu_hamil');
    }

    protected function umur(): Attribute
    {
        return Attribute::get(fn (): int => $this->tanggal_lahir->age);
    }
}
