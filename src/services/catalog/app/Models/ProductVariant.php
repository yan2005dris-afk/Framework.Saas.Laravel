<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'branch_id', 'product_id', 'name', 'sku', 'price', 'currency', 'available'];

    protected function casts(): array
    {
        return ['price' => 'decimal:4', 'available' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
