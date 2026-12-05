<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_an_organization_and_are_redirected_to_its_login(): void
    {
        $response = $this->post('/register', [
            'organization' => 'Test Organization',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $tenant = Tenant::query()->where('slug', 'test-organization')->firstOrFail();

        $response->assertRedirect($tenant->url(request(), '/login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);
    }
}
