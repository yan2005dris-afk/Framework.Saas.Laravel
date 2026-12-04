<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservationItem extends Model
{
    public $timestamps = false;

    protected $table = 'inventory_reservation_items';

    protected $fillable = ['reservation_id', 'stock_item_id', 'tenant_id', 'branch_id', 'sku', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(InventoryReservation::class, 'reservation_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
