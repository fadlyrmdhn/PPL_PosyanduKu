<?php

namespace App\Models\Concerns;

use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasUnitAndUser
{
    public function unitPosyandu(): BelongsTo
    {
        return $this->belongsTo(UnitPosyandu::class, 'id_unit');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
