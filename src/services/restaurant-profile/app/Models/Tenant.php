<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'country_code', 'timezone', 'currency', 'locale'];

    protected static function booted(): void
    {
        static::creating(function (self $tenant): void {
            $tenant->public_id ??= (string) Str::uuid();
        });
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
