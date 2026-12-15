<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $clientUser;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->clientUser = User::factory()->create(['name' => 'Jean Client']);
        $this->client = Client::factory()->forUser($this->clientUser)->create();
    }

    public function test_client_can_place_a_multi_product_order_from_the_cart(): void
    {
        $laptop = Product::factory()->create(['price' => 1000, 'stock' => 10]);
        $mouse = Product::factory()->create(['price' => 50, 'stock' => 10]);

        $this->actingAs($this->clientUser)
            ->post('/panier/ajouter', ['product_id' => $laptop->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));
        $this->actingAs($this->clientUser)
            ->post('/panier/ajouter', ['product_id' => $mouse->id, 'quantity' => 3])
            ->assertRedirect(route('cart.index'));

        $response = $this->actingAs($this->clientUser)->post('/panier/commander', [
            'notes' => 'Commande de test',
        ]);

        $order = Order::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('my-orders.show', $order));
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame($this->client->id, $order->client_id);
        $this->assertSame($this->clientUser->id, $order->user_id);
        $this->assertCount(2, $order->items);
        $this->assertEqualsWithDelta(2150.00, (float) $order->subtotal, 0.001);
        $this->assertEqualsWithDelta(2150.00, (float) $order->total, 0.001);
        $this->assertSame(10, $laptop->fresh()->stock, 'Le stock ne doit pas bouger à la création.');
        $this->assertSame(10, $mouse->fresh()->stock);
        $this->assertDatabaseCount('payments', 0);
        $this->assertNull(session('cart'));
    }

    public function test_confirming_an_order_reserves_stock(): void
    {
        $product = Product::factory()->create(['price' => 100, 'stock' => 10]);
        $order = $this->makeOrder([$product->id => 3]);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => -3,
            'stock_before' => 10,
            'stock_after' => 7,
        ]);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'confirmed',
        ]);
    }

    public function test_insufficient_stock_blocks_confirmation_and_rolls_back(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        $order = $this->makeOrder([$product->id => 2]);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        $response->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseMissing('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => 'confirmed',
        ]);
    }

    public function test_cancelling_a_confirmed_order_restores_stock_and_keeps_history(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 4]);

        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");
        $this->assertSame(6, $product->fresh()->stock);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/cancel", [
            'reason' => 'Demande du client',
        ]);

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame('Demande du client', $order->fresh()->cancellation_reason);

        $return = StockMovement::query()
            ->where('order_id', $order->id)
            ->where('type', 'return')
            ->firstOrFail();
        $this->assertSame(4, $return->quantity);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_delivered_order_follows_the_full_lifecycle(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);

        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        foreach ([OrderStatus::Preparing, OrderStatus::Shipped, OrderStatus::Delivered] as $expected) {
            $this->actingAs($this->admin)->post("/orders/{$order->id}/advance");
            $this->assertSame($expected, $order->fresh()->status);
        }

        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_client_can_cancel_his_pending_order_before_validation(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);

        $response = $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/annuler", [
            'reason' => 'Changement d’avis',
        ]);

        $response->assertRedirect(route('my-orders.show', $order));
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Changement d’avis', $order->fresh()->cancellation_reason);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_client_cannot_cancel_a_confirmed_order(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);
        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        $response = $this->actingAs($this->clientUser)
            ->from(route('my-orders.show', $order))
            ->post("/mes-commandes/{$order->id}/annuler", ['reason' => 'Trop tard']);

        $response->assertRedirect(route('my-orders.show', $order));
        $response->assertSessionHas('error');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_client_cannot_cancel_someone_else_order(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);

        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->post("/mes-commandes/{$order->id}/annuler", ['reason' => 'Je tente'])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    /**
     * @param  array<int, int>  $quantities  product_id => quantity
     */
    private function makeOrder(array $quantities, ?User $owner = null): Order
    {
        $owner ??= $this->clientUser;
        $client = $owner->ensureClient();
        $items = [];

        foreach ($quantities as $productId => $quantity) {
            $items[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        return app(OrderService::class)->create([
            'client_id' => $client->id,
            'order_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
        ], $items, $owner);
    }
}
