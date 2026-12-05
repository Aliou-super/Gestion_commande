<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_user_can_read_index_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/orders')->assertOk();
        $this->actingAs($user)->get('/products')->assertOk();
        $this->actingAs($user)->get('/categories')->assertOk();
        $this->actingAs($user)->get('/clients')->assertOk();
        $this->actingAs($user)->get('/payments')->assertOk();
        $this->actingAs($user)->get('/stock-movements')->assertOk();
    }

    public function test_simple_user_cannot_access_administration_forms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/products/create')->assertForbidden();
        $this->actingAs($user)->get('/categories/create')->assertForbidden();
        $this->actingAs($user)->get('/clients/create')->assertForbidden();
        $this->actingAs($user)->get('/orders/create')->assertForbidden();
        $this->actingAs($user)->get('/stock-movements/create')->assertForbidden();
    }

    public function test_simple_user_cannot_write_data(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/categories', ['name' => 'Test'])->assertForbidden();
        $this->actingAs($user)->post('/products', [])->assertForbidden();
        $this->actingAs($user)->post('/clients', [])->assertForbidden();
        $this->actingAs($user)->post('/orders', [])->assertForbidden();
    }

    public function test_admin_can_access_administration_forms(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/products/create')->assertOk();
        $this->actingAs($admin)->get('/categories/create')->assertOk();
        $this->actingAs($admin)->get('/clients/create')->assertOk();
        $this->actingAs($admin)->get('/orders/create')->assertOk();
        $this->actingAs($admin)->get('/stock-movements/create')->assertOk();
    }
}
