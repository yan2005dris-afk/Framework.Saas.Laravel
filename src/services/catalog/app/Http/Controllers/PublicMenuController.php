<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProfileBranchResolver;
use Illuminate\Http\JsonResponse;

class PublicMenuController
{
    public function __invoke(string $tenantSlug, string $branchSlug, ProfileBranchResolver $profile): JsonResponse
    {
        $context = $profile->resolve($tenantSlug, $branchSlug);
        $availableVariant = static fn ($query) => $query
            ->where('available', true)
            ->where('currency', $context['currency']);

        $products = Product::query()
            ->where('tenant_id', $context['tenant_id'])
            ->where('branch_id', $context['branch_id'])
            ->where('available', true)
            ->whereHas('variants', $availableVariant)
            ->with([
                'variants' => $availableVariant,
                'modifiers' => static fn ($query) => $query->where('currency', $context['currency']),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'tenant_id' => $context['tenant_id'],
            'branch_id' => $context['branch_id'],
            'currency' => $context['currency'],
            'products' => $products->map(static fn (Product $product): array => [
                'product_id' => $product->id,
                'name' => $product->name,
                'variants' => $product->variants->map(static fn ($variant): array => [
                    'variant_id' => $variant->id,
                    'name' => $variant->name,
                    'sku' => $variant->sku,
                    'price' => ['amount' => (string) $variant->price, 'currency' => $variant->currency],
                    'available' => true,
                ])->values(),
                'modifiers' => $product->modifiers->map(static fn ($modifier): array => [
                    'modifier_id' => $modifier->id,
                    'name' => $modifier->name,
                    'price_delta' => ['amount' => (string) $modifier->price_delta, 'currency' => $modifier->currency],
                ])->values(),
                'available' => true,
            ])->values(),
        ]);
    }
}
