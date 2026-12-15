<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_the_catalogue(): void
    {
        $this->get('/catalogue')->assertRedirect('/login');
        $this->get('/panier')->assertRedirect('/login');
        $this->get('/mes-commandes')->assertRedirect('/login');
        $this->get('/mes-paiements')->assertRedirect('/login');
    }

    public function test_client_browses_catalogue_by_category_and_opens_a_product(): void
    {
        $clientUser = User::factory()->create();
        $informatique = Category::factory()->create(['name' => 'Informatique', 'is_active' => true]);
        $papeterie = Category::factory()->create(['name' => 'Papeterie', 'is_active' => true]);

        $laptop = Product::factory()->create(['name' => 'Portable Pro', 'price' => 1200, 'stock' => 5, 'is_active' => true]);
        $laptop->categories()->attach($informatique);

        $notebook = Product::factory()->create(['name' => 'Carnet A5', 'price' => 10, 'stock' => 50, 'is_active' => true]);
        $notebook->categories()->attach($papeterie);

        $this->actingAs($clientUser)->get('/catalogue')->assertOk()
            ->assertSee('Portable Pro')
            ->assertSee('Carnet A5')
            ->assertSee('Informatique');

        $this->actingAs($clientUser)
            ->get('/catalogue?category_id='.$informatique->id)
            ->assertOk()
            ->assertSee('Portable Pro')
            ->assertDontSee('Carnet A5');

        $this->actingAs($clientUser)->get("/catalogue/{$laptop->id}")->assertOk()
            ->assertSee('Portable Pro')
            ->assertSee('1 200,00');
    }

    public function test_inactive_products_are_hidden_from_the_catalogue(): void
    {
        $clientUser = User::factory()->create();
        Product::factory()->create(['name' => 'Produit archivé', 'is_active' => false, 'stock' => 5]);
        $visible = Product::factory()->create(['name' => 'Produit visible', 'is_active' => true, 'stock' => 5]);

        $this->actingAs($clientUser)->get('/catalogue')->assertOk()
            ->assertSee('Produit visible')
            ->assertDontSee('Produit archivé');

        $this->actingAs($clientUser)->get('/catalogue/'.$visible->id)->assertOk();
    }

    public function test_client_sees_only_his_own_orders_and_invoices(): void
    {
        $owner = User::factory()->create();
        $owner->ensureClient();
        $other = User::factory()->create();
        $other->ensureClient();

        $order = $this->makeOrder($owner);
        $otherOrder = $this->makeOrder($other);

        $this->actingAs($owner)->get('/mes-commandes')->assertOk()
            ->assertSee($order->reference)
            ->assertDontSee($otherOrder->reference);

        $this->actingAs($owner)->get("/mes-commandes/{$order->id}")->assertOk();
        $this->actingAs($owner)->get("/mes-commandes/{$otherOrder->id}")->assertForbidden();

        $this->actingAs($owner)->get("/orders/{$order->id}/facture")->assertOk();
        $this->actingAs($owner)->get("/orders/{$otherOrder->id}/facture")->assertForbidden();
    }

    public function test_client_orders_page_lists_his_payments(): void
    {
        $clientUser = User::factory()->create();
        $clientUser->ensureClient();

        $order = $this->makeOrder($clientUser);
        app(OrderService::class)->confirm($order, User::factory()->admin()->create());

        $this->actingAs($clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 25,
            'method' => 'card',
            'notes' => 'Acompte de test',
        ])->assertRedirect(route('my-orders.show', $order));

        $this->actingAs($clientUser)->get('/mes-paiements')->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Acompte de test');
    }

    public function test_client_updates_his_delivery_details_from_profile(): void
    {
        $clientUser = User::factory()->create(['name' => 'Marie Curie']);
        $client = $clientUser->ensureClient();

        $response = $this->actingAs($clientUser)->patch('/profile/coordonnees', [
            'phone' => '+33 6 99 88 77 66',
            'address' => '5 rue des Sciences',
            'city' => 'Paris',
        ]);

        $response->assertRedirect();

        $client->refresh();
        $this->assertSame('+33 6 99 88 77 66', $client->phone);
        $this->assertSame('5 rue des Sciences', $client->address);
        $this->assertSame('Paris', $client->city);

        $this->actingAs($clientUser)->patch('/profile', [
            'name' => 'Marie Skłodowska',
            'email' => $clientUser->email,
        ])->assertRedirect();

        $client->refresh();
        $this->assertSame('Marie', $client->first_name);
        $this->assertSame('Skłodowska', $client->last_name);
    }

    public function test_admin_cannot_update_client_delivery_details(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/profile/coordonnees', [
            'phone' => '+33 6 00 00 00 00',
        ])->assertForbidden();
    }

    public function test_registration_creates_a_linked_client_profile(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nouveau Client',
            'email' => 'nouveau@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'nouveau@example.com')->firstOrFail();
        $client = $user->client()->first();

        $this->assertNotNull($client);
        $this->assertSame('Nouveau', $client->first_name);
        $this->assertSame('Client', $client->last_name);
        $this->assertTrue((bool) $client->is_active);
    }

    private function makeOrder(User $owner): Order
    {
        $client = $owner->ensureClient();
        $product = Product::factory()->create(['price' => 40, 'stock' => 20]);

        return app(OrderService::class)->create([
            'client_id' => $client->id,
            'order_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
        ], [
            ['product_id' => $product->id, 'quantity' => 1],
        ], $owner);
    }
}
