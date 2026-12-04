<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IdentitySession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['principal_id', 'tenant_id', 'expires_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $session): void {
            $session->id ??= (string) Str::uuid();
        });
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(IdentityRefreshToken::class, 'session_id');
    }
}
