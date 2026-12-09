<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'phone', 'tenant_id'])]
class Customer extends Model
{
    use BelongsToTenant;

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
