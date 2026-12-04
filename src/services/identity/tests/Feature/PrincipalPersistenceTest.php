<?php

namespace Tests\Feature;

use App\Models\Principal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class PrincipalPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_email_is_unique_within_tenant_but_not_across_tenants(): void
    {
        $firstTenant = (string) Str::uuid();
        $this->customer($firstTenant, 'Buyer@example.test');

        $this->expectException(QueryException::class);
        $this->customer($firstTenant, 'buyer@example.test');
    }

    public function test_same_customer_email_can_be_used_by_another_tenant(): void
    {
        $first = $this->customer((string) Str::uuid(), 'buyer@example.test');
        $second = $this->customer((string) Str::uuid(), 'buyer@example.test');

        $this->assertSame('buyer@example.test', $second->email);
        $this->assertNotSame($first->tenant_id, $second->tenant_id);
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_staff_scopes_match_the_principal_context_contract(): void
    {
        $principal = Principal::query()->create([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => 'staff',
            'email' => 'owner@example.test',
            'credential_hash' => Hash::make('not-a-production-credential'),
        ]);
        $principal->assignScopes(['owner', 'cashier']);

        $this->assertEqualsCanonicalizing(['owner', 'cashier'], $principal->scopes()->pluck('scope')->all());
        $this->assertArrayNotHasKey('credential_hash', $principal->toArray());
    }

    public function test_staff_cannot_use_a_scope_allowed_for_their_actor_type_but_not_assigned(): void
    {
        $principal = Principal::query()->create([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => 'staff',
            'email' => 'cashier@example.test',
            'credential_hash' => Hash::make('not-a-production-credential'),
        ]);
        $principal->assignScopes(['cashier']);

        $this->assertTrue($principal->allowsScope('cashier'));
        $this->assertFalse($principal->allowsScope('owner'));
        $this->assertFalse($principal->allowsScope('customer'));
    }

    public function test_customer_cannot_receive_staff_scopes(): void
    {
        $principal = $this->customer((string) Str::uuid(), 'buyer@example.test');

        $this->expectException(InvalidArgumentException::class);
        $principal->assignScopes(['cashier']);
    }

    public function test_staff_cannot_receive_customer_scope(): void
    {
        $principal = Principal::query()->create([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => 'staff',
            'email' => 'staff@example.test',
            'credential_hash' => Hash::make('not-a-production-credential'),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $principal->assignScopes(['customer']);
    }

    private function customer(string $tenantId, string $email): Principal
    {
        return Principal::query()->create([
            'tenant_id' => $tenantId,
            'actor_type' => 'customer',
            'email' => $email,
            'credential_hash' => Hash::make('not-a-production-credential'),
        ]);
    }
}
