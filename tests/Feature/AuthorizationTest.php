<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_read_his_own_space(): void
    {
        $user = User::factory()->create();
        $user->ensureClient();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Mon espace');
        $this->actingAs($user)->get('/catalogue')->assertOk();
        $this->actingAs($user)->get('/panier')->assertOk();
        $this->actingAs($user)->get('/mes-commandes')->assertOk();
        $this->actingAs($user)->get('/mes-paiements')->assertOk();
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_client_cannot_access_admin_pages(): void
    {
        $user = User::factory()->create();

        foreach (['/orders', '/products', '/categories', '/clients', '/payments', '/stock-movements'] as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    }

    public function test_client_cannot_access_administration_forms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/products/create')->assertForbidden();
        $this->actingAs($user)->get('/categories/create')->assertForbidden();
        $this->actingAs($user)->get('/stock-movements/create')->assertForbidden();
    }

    public function test_client_cannot_write_administration_data(): void
    {
        $user = User::factory()->create();
        $client = \App\Models\Client::factory()->create();

        $this->actingAs($user)->post('/categories', ['name' => 'Test'])->assertForbidden();
        $this->actingAs($user)->post('/products', [])->assertForbidden();
        $this->actingAs($user)->post('/stock-movements', [])->assertForbidden();
        $this->actingAs($user)->delete("/clients/{$client->id}")->assertForbidden();
    }

    public function test_client_cannot_create_or_modify_clients(): void
    {
        $user = User::factory()->create();

        // Aucune route de création / modification de client n’est exposée.
        $this->actingAs($user)->post('/clients', [])->assertStatus(405);
        $this->actingAs($user)->put('/clients/1', [])->assertStatus(405);
    }

    public function test_admin_can_access_administration_pages_and_forms(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/orders')->assertOk();
        $this->actingAs($admin)->get('/products')->assertOk();
        $this->actingAs($admin)->get('/categories')->assertOk();
        $this->actingAs($admin)->get('/clients')->assertOk();
        $this->actingAs($admin)->get('/payments')->assertOk();
        $this->actingAs($admin)->get('/stock-movements')->assertOk();

        $this->actingAs($admin)->get('/products/create')->assertOk();
        $this->actingAs($admin)->get('/categories/create')->assertOk();
        $this->actingAs($admin)->get('/stock-movements/create')->assertOk();
    }

    public function test_admin_can_still_read_the_client_catalogue(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/catalogue')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('activité commerciale');
    }
}
