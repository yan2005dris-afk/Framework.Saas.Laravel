<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Principal extends Model
{
    public const STAFF_SCOPES = ['owner', 'cashier', 'kitchen'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['tenant_id', 'actor_type', 'name', 'email', 'credential_hash', 'email_verified_at'];

    protected $hidden = ['credential_hash'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $principal): void {
            $principal->id ??= (string) Str::uuid();
            $principal->email = strtolower(trim($principal->email));
        });

        static::updating(function (self $principal): void {
            if ($principal->isDirty('email')) {
                $principal->email = strtolower(trim($principal->email));
            }
        });
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(PrincipalScope::class);
    }

    public function assignScopes(array $scopes): void
    {
        $allowed = $this->actor_type === 'staff' ? self::STAFF_SCOPES : ['customer'];
        $scopes = array_values(array_unique($scopes));

        if (! in_array($this->actor_type, ['staff', 'customer'], true)
            || $scopes === []
            || array_diff($scopes, $allowed) !== []) {
            throw new InvalidArgumentException('Scopes do not match the principal actor type.');
        }

        DB::transaction(function () use ($scopes): void {
            $this->scopes()->delete();
            $this->scopes()->createMany(array_map(static fn (string $scope): array => ['scope' => $scope], $scopes));
        });
    }

    public function allowsScope(string $scope): bool
    {
        $allowed = match ($this->actor_type) {
            'staff' => self::STAFF_SCOPES,
            'customer' => ['customer'],
            default => [],
        };

        return in_array($scope, $allowed, true)
            && $this->scopes()->where('scope', $scope)->exists();
    }
}
