<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductModifier extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'branch_id', 'product_id', 'name', 'price_delta', 'currency'];

    protected function casts(): array
    {
        return ['price_delta' => 'decimal:4'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
