<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    private const TENANT_ID = '12f0d2ce-8d01-48c0-8ad5-34d3e97bb6df';
    private const BRANCH_ID = '99548c08-d7bd-4627-81db-1ca133fd482e';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.profile.url' => 'http://profile.test']);
    }

    public function test_menu_resolves_slugs_and_returns_only_the_resolved_tenant_and_branch(): void
    {
        Http::fake(['profile.test/*' => Http::response($this->profileContext())]);
        $visible = $this->product(self::TENANT_ID, self::BRANCH_ID, 'Visible burger');
        $this->variant($visible, 'VISIBLE-1');
        $foreignTenant = $this->product('0d8b5d30-80be-452f-838f-1b858314ea35', self::BRANCH_ID, 'Other tenant');
        $this->variant($foreignTenant, 'FOREIGN-1');
        $foreignBranch = $this->product(self::TENANT_ID, 'ea04ce81-6722-441e-bc9e-a4e886a13c36', 'Other branch');
        $this->variant($foreignBranch, 'BRANCH-1');

        $response = $this->getJson('/api/v1/tenants/acme/branches/downtown/menu');

        $response->assertOk()->assertExactJson([
            'tenant_id' => self::TENANT_ID,
            'branch_id' => self::BRANCH_ID,
            'currency' => 'USD',
            'products' => [[
                'product_id' => $visible->id,
                'name' => 'Visible burger',
                'variants' => [[
                    'variant_id' => $visible->variants()->first()->id,
                    'name' => 'Regular',
                    'sku' => 'VISIBLE-1',
                    'price' => ['amount' => '8.2500', 'currency' => 'USD'],
                    'available' => true,
                ]],
                'modifiers' => [],
                'available' => true,
            ]],
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'http://profile.test/api/v1/tenants/acme/branches/downtown');
    }

    public function test_menu_omits_unavailable_products_and_variants(): void
    {
        Http::fake(['profile.test/*' => Http::response($this->profileContext())]);
        $product = $this->product(self::TENANT_ID, self::BRANCH_ID, 'Available item');
        $this->variant($product, 'AVAILABLE-1');
        $this->variant($product, 'UNAVAILABLE-1', false);
        $hidden = $this->product(self::TENANT_ID, self::BRANCH_ID, 'Hidden item', false);
        $this->variant($hidden, 'HIDDEN-1');
        $empty = $this->product(self::TENANT_ID, self::BRANCH_ID, 'No available variants');
        $this->variant($empty, 'NO-STOCK-1', false);

        $response = $this->getJson('/api/v1/tenants/acme/branches/downtown/menu');

        $response->assertOk()->assertJsonCount(1, 'products')->assertJsonCount(1, 'products.0.variants');
        $this->assertSame('AVAILABLE-1', $response->json('products.0.variants.0.sku'));
    }

    public function test_menu_keeps_money_as_decimal_strings_and_uses_profile_currency(): void
    {
        Http::fake(['profile.test/*' => Http::response($this->profileContext('EUR'))]);
        $product = $this->product(self::TENANT_ID, self::BRANCH_ID, 'Coffee');
        $this->variant($product, 'COFFEE-1', true, '2.5000', 'EUR');
        ProductModifier::query()->create([
            'tenant_id' => self::TENANT_ID,
            'branch_id' => self::BRANCH_ID,
            'product_id' => $product->id,
            'name' => 'Oat milk',
            'price_delta' => '0.3500',
            'currency' => 'EUR',
        ]);

        $response = $this->getJson('/api/v1/tenants/acme/branches/downtown/menu');

        $response->assertOk()
            ->assertJsonPath('currency', 'EUR')
            ->assertJsonPath('products.0.variants.0.price.amount', '2.5000')
            ->assertJsonPath('products.0.variants.0.price.currency', 'EUR')
            ->assertJsonPath('products.0.modifiers.0.price_delta.amount', '0.3500')
            ->assertJsonPath('products.0.modifiers.0.price_delta.currency', 'EUR');
        $this->assertIsString($response->json('products.0.variants.0.price.amount'));
        $this->assertIsString($response->json('products.0.modifiers.0.price_delta.amount'));
    }

    public function test_profile_not_found_maps_to_404(): void
    {
        Http::fake(['profile.test/*' => Http::response([], 404)]);
        $this->getJson('/api/v1/tenants/missing/branches/missing/menu')->assertNotFound();
    }

    public function test_unavailable_or_timed_out_profile_maps_to_503(): void
    {
        Http::fake(['profile.test/*' => Http::response([], 503)]);
        $this->getJson('/api/v1/tenants/acme/branches/downtown/menu')->assertServiceUnavailable();
    }

    public function test_timed_out_profile_maps_to_503(): void
    {
        Http::fake(['profile.test/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout')]);
        $this->getJson('/api/v1/tenants/acme/branches/downtown/menu')->assertServiceUnavailable();
    }

    private function product(string $tenantId, string $branchId, string $name, bool $available = true): Product
    {
        return Product::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => $name,
            'available' => $available,
        ]);
    }

    private function variant(Product $product, string $sku, bool $available = true, string $price = '8.2500', string $currency = 'USD'): ProductVariant
    {
        return ProductVariant::query()->create([
            'tenant_id' => $product->tenant_id,
            'branch_id' => $product->branch_id,
            'product_id' => $product->id,
            'name' => 'Regular',
            'sku' => $sku,
            'price' => $price,
            'currency' => $currency,
            'available' => $available,
        ]);
    }

    private function profileContext(string $currency = 'USD'): array
    {
        return [
            'tenant' => ['id' => self::TENANT_ID, 'name' => 'Acme', 'slug' => 'acme'],
            'branch' => ['id' => self::BRANCH_ID, 'name' => 'Downtown', 'slug' => 'downtown'],
            'country' => 'US', 'timezone' => 'America/New_York', 'currency' => $currency, 'locale' => 'en-US',
        ];
    }
}
