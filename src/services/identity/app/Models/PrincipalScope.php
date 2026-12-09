<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrincipalScope extends Model
{
    protected $fillable = ['scope'];

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }
}
