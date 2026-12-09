<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductModifier;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_variant_and_modifier_persist_decimal_money_and_uuid_references(): void
    {
        $tenantId = '12f0d2ce-8d01-48c0-8ad5-34d3e97bb6df';
        $branchId = '99548c08-d7bd-4627-81db-1ca133fd482e';
        $category = ProductCategory::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => 'Mains',
        ]);
        $product = Product::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'category_id' => $category->id,
            'name' => 'Burger',
            'available' => true,
        ]);
        $variant = ProductVariant::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'name' => 'Double',
            'sku' => 'BURGER-DOUBLE',
            'price' => '8.2500',
            'currency' => 'USD',
            'available' => true,
        ]);
        $modifier = ProductModifier::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'name' => 'Extra cheese',
            'price_delta' => '0.7500',
            'currency' => 'USD',
        ]);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/i', $variant->id);
        $this->assertSame('8.2500', $variant->price);
        $this->assertSame('0.7500', $modifier->price_delta);
        $this->assertSame('Burger', $variant->product->name);
    }

    public function test_sku_is_unique_within_tenant_but_can_be_reused_by_another_tenant(): void
    {
        $branchId = '99548c08-d7bd-4627-81db-1ca133fd482e';
        $first = Product::query()->create([
            'tenant_id' => '12f0d2ce-8d01-48c0-8ad5-34d3e97bb6df',
            'branch_id' => $branchId,
            'name' => 'Burger',
        ]);
        $second = Product::query()->create([
            'tenant_id' => '0d8b5d30-80be-452f-838f-1b858314ea35',
            'branch_id' => 'ea04ce81-6722-441e-bc9e-a4e886a13c36',
            'name' => 'Burger',
        ]);

        foreach ([$first, $second] as $product) {
            ProductVariant::query()->create([
                'tenant_id' => $product->tenant_id,
                'branch_id' => $product->branch_id,
                'product_id' => $product->id,
                'name' => 'Default',
                'sku' => 'BURGER-DEFAULT',
                'price' => '7.0000',
                'currency' => 'USD',
            ]);
        }

        $this->assertSame(2, ProductVariant::query()->count());
        $this->expectException(QueryException::class);
        ProductVariant::query()->create([
            'tenant_id' => $first->tenant_id,
            'branch_id' => $first->branch_id,
            'product_id' => $first->id,
            'name' => 'Duplicate SKU',
            'sku' => 'BURGER-DEFAULT',
            'price' => '9.0000',
            'currency' => 'USD',
        ]);
    }
}
