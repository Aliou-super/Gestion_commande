<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Client;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $clientUser;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->clientUser = User::factory()->create(['name' => 'Client Payeur']);
        $this->client = Client::factory()->forUser($this->clientUser)->create();
    }

    public function test_client_can_pay_partially_then_fully(): void
    {
        $order = $this->confirmedOrder(total: 200);

        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 80,
            'method' => 'cash',
        ])->assertRedirect(route('my-orders.show', $order));

        $order->refresh();
        $this->assertEqualsWithDelta(80.00, (float) $order->paid_amount, 0.001);
        $this->assertSame(PaymentStatus::Partial, $order->payment_status);

        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 120,
            'method' => 'card',
        ]);

        $order->refresh();
        $this->assertEqualsWithDelta(200.00, (float) $order->paid_amount, 0.001);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(0.0, $order->remaining_amount);
        $this->assertSame(2, Payment::query()->where('order_id', $order->id)->count());
    }

    public function test_payment_cannot_exceed_remaining_amount(): void
    {
        $order = $this->confirmedOrder(total: 100);

        $response = $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 150,
            'method' => 'cash',
        ]);

        $response->assertSessionHas('error');
        $this->assertEqualsWithDelta(0.00, (float) $order->fresh()->paid_amount, 0.001);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_is_refused_on_pending_order(): void
    {
        $order = $this->pendingOrder(total: 100);

        $response = $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 20,
            'method' => 'cash',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_client_cannot_pay_someone_else_order(): void
    {
        $order = $this->confirmedOrder(total: 100);

        $intruder = User::factory()->create();

        $this->actingAs($intruder)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 20,
            'method' => 'cash',
        ])->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cancelling_a_paid_order_requires_refund_then_refunds(): void
    {
        $order = $this->confirmedOrder(total: 100);

        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 40,
            'method' => 'cash',
        ]);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/cancel", [
            'reason' => 'Annulation demandée',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/cancel", [
            'reason' => 'Annulation demandée',
            'refund_paid' => 1,
            'refund_method' => 'card',
        ]);

        $response->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertEqualsWithDelta(0.00, (float) $order->paid_amount, 0.001);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);

        $refund = Payment::query()
            ->where('order_id', $order->id)
            ->where('type', PaymentType::Refund)
            ->firstOrFail();
        $this->assertEqualsWithDelta(40.00, (float) $refund->amount, 0.001);
    }

    public function test_full_refund_of_a_delivered_order_marks_it_refunded(): void
    {
        $order = $this->confirmedOrder(total: 150);
        $this->deliverOrder($order);

        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 150,
            'method' => 'transfer',
        ]);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/refund", [
            'amount' => 150,
            'method' => 'transfer',
            'notes' => 'Retour client',
        ]);

        $response->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertEqualsWithDelta(0.00, (float) $order->paid_amount, 0.001);
        $this->assertEqualsWithDelta(150.00, $order->refunded_amount, 0.001);
    }

    public function test_refund_cannot_exceed_net_paid_amount(): void
    {
        $order = $this->confirmedOrder(total: 100);
        $this->deliverOrder($order);

        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 60,
            'method' => 'cash',
        ]);

        $response = $this->actingAs($this->admin)->post("/orders/{$order->id}/refund", [
            'amount' => 80,
            'method' => 'cash',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(0, Payment::query()->where('type', PaymentType::Refund)->count());
    }

    public function test_client_cannot_record_a_refund(): void
    {
        $order = $this->confirmedOrder(total: 100);
        $this->actingAs($this->clientUser)->post("/mes-commandes/{$order->id}/paiement", [
            'amount' => 100,
            'method' => 'cash',
        ]);

        $this->actingAs($this->clientUser)->post("/orders/{$order->id}/refund", [
            'amount' => 100,
            'method' => 'cash',
        ])->assertForbidden();

        $this->assertSame(0, Payment::query()->where('type', PaymentType::Refund)->count());
    }

    private function pendingOrder(float $total): Order
    {
        $product = Product::factory()->create(['price' => $total, 'stock' => 10]);

        return app(OrderService::class)->create([
            'client_id' => $this->client->id,
            'order_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
        ], [
            ['product_id' => $product->id, 'quantity' => 1],
        ], $this->clientUser);
    }

    private function confirmedOrder(float $total): Order
    {
        $order = $this->pendingOrder($total);
        $this->actingAs($this->admin)->post("/orders/{$order->id}/confirm")->assertRedirect();

        return $order->fresh();
    }

    private function deliverOrder(Order $order): void
    {
        foreach ([1, 2, 3] as $step) {
            $this->actingAs($this->admin)->post("/orders/{$order->id}/advance")->assertRedirect();
        }

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }
}
