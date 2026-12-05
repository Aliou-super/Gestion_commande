<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_category(): void
    {
        $response = $this->actingAs($this->admin)->post('/categories', [
            'name' => 'Nouvelle catégorie',
            'description' => 'Description de test',
            'color' => '#4f46e5',
            'is_active' => 1,
        ]);

        $category = Category::query()->firstOrFail();

        $response->assertRedirect(route('categories.show', $category));
        $this->assertSame('Nouvelle catégorie', $category->name);
        $this->assertSame('nouvelle-categorie', $category->slug);
    }

    public function test_admin_can_update_a_category(): void
    {
        $category = Category::factory()->create(['name' => 'Ancienne catégorie']);

        $response = $this->actingAs($this->admin)->put("/categories/{$category->id}", [
            'name' => 'Catégorie modifiée',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('categories.show', $category));
        $this->assertSame('Catégorie modifiée', $category->fresh()->name);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create();
        $product->categories()->attach($category);

        $response = $this->actingAs($this->admin)->delete("/categories/{$category->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_a_product_with_initial_stock(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->post('/products', [
            'name' => 'Produit de test',
            'price' => 99.90,
            'cost_price' => 60,
            'stock_alert' => 5,
            'initial_stock' => 12,
            'description' => 'Un produit de test',
            'categories' => [$category->id],
            'is_active' => 1,
        ]);

        $product = Product::query()->firstOrFail();

        $response->assertRedirect(route('products.show', $product));
        $this->assertSame(12, $product->stock);
        $this->assertSame('Produit de test', $product->name);
        $this->assertTrue($product->categories->contains($category));
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 12,
            'stock_before' => 0,
            'stock_after' => 12,
        ]);
    }

    public function test_admin_can_update_a_product(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['price' => 10]);

        $response = $this->actingAs($this->admin)->put("/products/{$product->id}", [
            'name' => 'Produit renommé',
            'price' => 25.50,
            'cost_price' => 15,
            'stock_alert' => 3,
            'categories' => [$category->id],
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertSame('Produit renommé', $product->fresh()->name);
        $this->assertEqualsWithDelta(25.50, (float) $product->fresh()->price, 0.001);
    }

    public function test_product_used_in_orders_is_archived_not_deleted(): void
    {
        $product = Product::factory()->create();
        $client = Client::factory()->create();
        $order = \App\Models\Order::factory()->create(['client_id' => $client->id]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_reference' => $product->reference,
            'unit_price' => $product->price,
            'quantity' => 1,
            'discount' => 0,
            'line_total' => $product->price,
        ]);

        $response = $this->actingAs($this->admin)->delete("/products/{$product->id}");

        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted($product);
    }

    public function test_admin_can_create_a_client(): void
    {
        $response = $this->actingAs($this->admin)->post('/clients', [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '+33 6 11 22 33 44',
            'email' => 'jean.dupont@example.com',
            'city' => 'Paris',
            'is_active' => 1,
        ]);

        $client = Client::query()->firstOrFail();

        $response->assertRedirect(route('clients.show', $client));
        $this->assertSame('Jean Dupont', $client->full_name);
        $this->assertSame('CLI-0001', $client->code);
    }

    public function test_admin_can_update_a_client(): void
    {
        $client = Client::factory()->create(['first_name' => 'Jean']);

        $response = $this->actingAs($this->admin)->put("/clients/{$client->id}", [
            'first_name' => 'Paul',
            'last_name' => $client->last_name,
            'phone' => $client->phone,
            'email' => $client->email,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('clients.show', $client));
        $this->assertSame('Paul', $client->fresh()->first_name);
    }

    public function test_client_without_orders_can_be_deleted(): void
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($this->admin)->delete("/clients/{$client->id}");

        $response->assertRedirect(route('clients.index'));
        $this->assertSoftDeleted($client);
    }
}
