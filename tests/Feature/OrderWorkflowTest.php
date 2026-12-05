<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->client = Client::factory()->create();
    }

    public function test_admin_can_create_a_multi_product_order(): void
    {
        $laptop = Product::factory()->create(['price' => 1000, 'stock' => 10]);
        $mouse = Product::factory()->create(['price' => 50, 'stock' => 10]);

        $response = $this->actingAs($this->admin)->post('/orders', [
            'client_id' => $this->client->id,
            'order_date' => now()->toDateString(),
            'discount' => 100,
            'tax' => 20,
            'notes' => 'Commande de test',
            'items' => [
                ['product_id' => $laptop->id, 'quantity' => 2],
                ['product_id' => $mouse->id, 'quantity' => 3],
            ],
        ]);

        $order = Order::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertCount(2, $order->items);
        $this->assertEqualsWithDelta(2150.00, (float) $order->subtotal, 0.001);
        $this->assertEqualsWithDelta(2070.00, (float) $order->total, 0.001);
        $this->assertSame(10, $laptop->fresh()->stock, 'Le stock ne doit pas bouger à la création.');
        $this->assertDatabaseCount('payments', 0);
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

    public function test_order_cannot_be_updated_once_confirmed(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);
        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        $response = $this->actingAs($this->admin)->get("/orders/{$order->id}/edit");

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHas('error');
    }

    public function test_pending_order_can_be_updated(): void
    {
        $product = Product::factory()->create(['price' => 100, 'stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);

        $response = $this->actingAs($this->admin)->put("/orders/{$order->id}", [
            'client_id' => $this->client->id,
            'order_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertRedirect(route('orders.show', $order));
        $this->assertEqualsWithDelta(300.00, (float) $order->fresh()->total, 0.001);
        $this->assertSame(3, $order->fresh()->items->first()->quantity);
    }

    public function test_pending_order_can_be_deleted(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);

        $response = $this->actingAs($this->admin)->delete("/orders/{$order->id}");

        $response->assertRedirect(route('orders.index'));
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_order_cannot_be_deleted_once_confirmed(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->makeOrder([$product->id => 1]);
        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm");

        $response = $this->actingAs($this->admin)->delete("/orders/{$order->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    /**
     * @param  array<int, int>  $quantities  product_id => quantity
     */
    private function makeOrder(array $quantities): Order
    {
        $items = [];

        foreach ($quantities as $productId => $quantity) {
            $items[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        $this->actingAs($this->admin)->post('/orders', [
            'client_id' => $this->client->id,
            'order_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
            'items' => $items,
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }
}
