<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryReservation extends Model
{
    protected $table = 'inventory_reservations';

    protected $fillable = [
        'tenant_id', 'branch_id', 'command_id', 'command_hash', 'order_id', 'status', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryReservationItem::class, 'reservation_id');
    }
}
