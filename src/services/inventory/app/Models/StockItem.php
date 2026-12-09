<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    protected $table = 'inventory_stock_items';

    protected $fillable = [
        'tenant_id', 'branch_id', 'sku', 'on_hand_quantity', 'reserved_quantity',
    ];

    protected function casts(): array
    {
        return [
            'on_hand_quantity' => 'integer',
            'reserved_quantity' => 'integer',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(InventoryReservationItem::class);
    }
}
