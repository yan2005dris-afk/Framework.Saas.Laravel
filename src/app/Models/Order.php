<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['contact_id', 'status', 'total', 'inventory_reserved'])]
class Order extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'inventory_reserved' => 'boolean'];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
