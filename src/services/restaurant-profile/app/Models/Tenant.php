<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'country_code', 'timezone', 'currency', 'locale'];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
