<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $table = 'inventory_stock_movements';

    protected $fillable = [
        'stock_item_id', 'tenant_id', 'branch_id', 'sku', 'movement_type', 'delta',
        'command_id', 'actor_id', 'reason', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'delta' => 'integer',
            'recorded_at' => 'immutable_datetime',
        ];
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
