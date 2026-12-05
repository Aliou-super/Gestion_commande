<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_record_a_stock_entry(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 7,
            'reason' => 'Réception fournisseur',
        ]);

        $response->assertRedirect(route('stock.index', ['product_id' => $product->id]));
        $this->assertSame(12, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 7,
            'stock_before' => 5,
            'stock_after' => 12,
        ]);
    }

    public function test_admin_can_record_a_stock_exit(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 4,
            'reason' => 'Casse',
        ]);

        $this->assertSame(6, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'quantity' => -4,
            'stock_before' => 10,
            'stock_after' => 6,
        ]);
    }

    public function test_stock_exit_cannot_make_stock_negative(): void
    {
        $product = Product::factory()->create(['stock' => 3]);

        $response = $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 10,
            'reason' => 'Erreur de saisie',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, StockMovement::query()->count());
    }

    public function test_adjustment_sets_the_exact_stock_level(): void
    {
        $product = Product::factory()->create(['stock' => 20]);

        $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => 18,
            'reason' => 'Inventaire',
        ]);

        $this->assertSame(18, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'type' => 'adjustment',
            'quantity' => -2,
            'stock_before' => 20,
            'stock_after' => 18,
        ]);
    }

    public function test_stock_history_can_be_filtered_by_product(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $other = Product::factory()->create(['stock' => 10]);

        $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 2,
            'reason' => 'Réapprovisionnement',
        ]);

        $this->actingAs($this->admin)->post('/stock-movements', [
            'product_id' => $other->id,
            'type' => 'in',
            'quantity' => 3,
            'reason' => 'Réapprovisionnement',
        ]);

        $response = $this->actingAs($this->admin)->get("/stock-movements?product_id={$product->id}");

        $response->assertOk();
        $response->assertSee($product->name);

        $movements = $response->viewData('movements');
        $this->assertCount(1, $movements);
        $this->assertSame($product->id, $movements->first()->product_id);
    }
}
