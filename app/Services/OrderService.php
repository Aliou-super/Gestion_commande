<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ReferenceGenerator;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly PaymentService $paymentService) {}

    /**
     * Crée une commande en brouillon (aucun impact sur le stock).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function create(array $data, array $items, User $user): Order
    {
        return DB::transaction(function () use ($data, $items, $user) {
            $prepared = $this->prepareItems($items);
            $totals = $this->calculateTotals($prepared, $data);

            $order = Order::create([
                'reference' => ReferenceGenerator::make('CMD', Order::class),
                'client_id' => $data['client_id'],
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_status' => 'unpaid',
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'paid_amount' => 0,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->replaceItems($order, $prepared);
            $this->recordHistory($order, null, OrderStatus::Pending, $user, 'Création de la commande.');

            return $order->load('items', 'client');
        });
    }

    /**
     * Modifie une commande uniquement tant qu'elle est en attente et non payée.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function update(Order $order, array $data, array $items, User $user): Order
    {
        return DB::transaction(function () use ($order, $data, $items, $user) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new DomainException('Seule une commande en attente peut être modifiée.');
            }

            if ($locked->payments()->exists() || (float) $locked->paid_amount > 0) {
                throw new DomainException('Une commande ayant déjà reçu un paiement ne peut plus être modifiée.');
            }

            $prepared = $this->prepareItems($items);
            $totals = $this->calculateTotals($prepared, $data);

            $locked->items()->delete();
            $this->replaceItems($locked, $prepared);

            $locked->update([
                'client_id' => $data['client_id'],
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'order_date' => $data['order_date'] ?? $locked->order_date,
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordHistory($locked, OrderStatus::Pending, OrderStatus::Pending, $user, 'Contenu de la commande modifié.');

            return $locked->load('items', 'client');
        });
    }

    /**
     * Valide la commande et réserve le stock dans une transaction unique.
     * Si un produit est insuffisant, toute l'opération est annulée.
     */
    public function confirm(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new DomainException('Seule une commande en attente peut être validée.');
            }

            $items = $locked->items()->get();

            if ($items->isEmpty()) {
                throw new DomainException('Impossible de valider une commande sans produit.');
            }

            foreach ($items as $item) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();

                if (! $product || ! $product->is_active) {
                    throw new DomainException("Le produit « {$item->product_name} » n'est plus disponible.");
                }

                if ($product->stock < $item->quantity) {
                    throw new DomainException(sprintf(
                        'Stock insuffisant pour « %s » : disponible %d, demandé %d.',
                        $item->product_name,
                        $product->stock,
                        $item->quantity
                    ));
                }

                $stockBefore = $product->stock;
                $stockAfter = $stockBefore - $item->quantity;

                $product->update(['stock' => $stockAfter]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'order_id' => $locked->id,
                    'type' => StockMovementType::Out,
                    'quantity' => -$item->quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'reason' => 'Validation de la commande '.$locked->reference,
                    'notes' => null,
                ]);
            }

            $locked->update([
                'status' => OrderStatus::Confirmed,
                'stock_reserved_at' => now(),
            ]);

            $this->recordHistory($locked, OrderStatus::Pending, OrderStatus::Confirmed, $user, 'Stock réservé et commande validée.');

            return $locked->load('items', 'client');
        });
    }

    /**
     * Fait avancer la commande dans le circuit logistique.
     */
    public function advance(Order $order, User $user, ?string $comment = null): Order
    {
        return DB::transaction(function () use ($order, $user, $comment) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $target = match ($locked->status) {
                OrderStatus::Confirmed => OrderStatus::Preparing,
                OrderStatus::Preparing => OrderStatus::Shipped,
                OrderStatus::Shipped => OrderStatus::Delivered,
                default => throw new DomainException('Aucune étape suivante n’est disponible pour ce statut.'),
            };

            if (! $locked->status->canTransitionTo($target)) {
                throw new DomainException('Transition de statut non autorisée.');
            }

            $from = $locked->status;
            $attributes = ['status' => $target];

            if ($target === OrderStatus::Delivered) {
                $attributes['delivered_at'] = now();
            }

            $locked->update($attributes);
            $this->recordHistory($locked, $from, $target, $user, $comment);

            return $locked->load('items', 'client');
        });
    }

    /**
     * Annule une commande, restitue le stock réservé et rembourse si demandé.
     * L'historique et les paiements sont conservés.
     *
     * @param  array<string, mixed>  $options
     */
    public function cancel(Order $order, User $user, string $reason, bool $refundPaid = false, ?string $refundMethod = null): Order
    {
        return DB::transaction(function () use ($order, $user, $reason, $refundPaid, $refundMethod) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeCancelled()) {
                throw new DomainException('Cette commande ne peut plus être annulée. Utilisez un remboursement si nécessaire.');
            }

            $paid = (float) $locked->paid_amount;

            if ($paid > 0 && ! $refundPaid) {
                throw new DomainException(
                    'Cette commande a déjà reçu '.number_format($paid, 2, ',', ' ').' €. Cochez le remboursement pour l’annuler.'
                );
            }

            $wasReserved = $locked->stock_reserved_at !== null && $locked->status->consumesStock();

            if ($wasReserved) {
                foreach ($locked->items()->get() as $item) {
                    $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();

                    if (! $product) {
                        continue;
                    }

                    $stockBefore = $product->stock;
                    $stockAfter = $stockBefore + $item->quantity;

                    $product->update(['stock' => $stockAfter]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $user->id,
                        'order_id' => $locked->id,
                        'type' => StockMovementType::Return,
                        'quantity' => $item->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'reason' => 'Annulation de la commande '.$locked->reference,
                        'notes' => $reason,
                    ]);
                }
            }

            $from = $locked->status;

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            if ($refundPaid && $paid > 0) {
                $this->paymentService->refund($locked->fresh(), [
                    'amount' => $paid,
                    'method' => $refundMethod ?: 'cash',
                    'paid_at' => now(),
                    'notes' => 'Remboursement automatique lié à l’annulation.',
                ], $user);
            }

            $this->recordHistory($locked, $from, OrderStatus::Cancelled, $user, $reason);

            return $locked->load('items', 'client', 'payments');
        });
    }

    /**
     * Supprime une commande uniquement si elle est en attente, sans paiement et sans stock réservé.
     */
    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new DomainException('Seule une commande en attente peut être supprimée. Utilisez l’annulation.');
            }

            if ($locked->payments()->exists() || (float) $locked->paid_amount > 0) {
                throw new DomainException('Impossible de supprimer une commande ayant des paiements.');
            }

            $locked->delete();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{product: Product, quantity: int, line_total: float}>
     */
    private function prepareItems(array $items): array
    {
        if (count($items) === 0) {
            throw new DomainException('La commande doit contenir au moins un produit.');
        }

        $grouped = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                throw new DomainException('Chaque ligne doit référencer un produit et une quantité positive.');
            }

            $grouped[$productId] = ($grouped[$productId] ?? 0) + $quantity;
        }

        $products = Product::query()->whereIn('id', array_keys($grouped))->get()->keyBy('id');
        $prepared = [];

        foreach ($grouped as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product) {
                throw new DomainException('Un produit sélectionné est introuvable.');
            }

            if (! $product->is_active) {
                throw new DomainException("Le produit « {$product->name} » n'est pas actif.");
            }

            $prepared[] = [
                'product' => $product,
                'quantity' => $quantity,
                'line_total' => round((float) $product->price * $quantity, 2),
            ];
        }

        return $prepared;
    }

    /**
     * @param  array<int, array{product: Product, quantity: int, line_total: float}>  $prepared
     * @param  array<string, mixed>  $data
     * @return array{subtotal: float, discount: float, tax: float, total: float}
     */
    private function calculateTotals(array $prepared, array $data): array
    {
        $subtotal = round(array_sum(array_column($prepared, 'line_total')), 2);
        $discount = round((float) ($data['discount'] ?? 0), 2);
        $tax = round((float) ($data['tax'] ?? 0), 2);

        if ($discount < 0 || $tax < 0) {
            throw new DomainException('La remise et la taxe doivent être positives.');
        }

        if ($discount > $subtotal) {
            throw new DomainException('La remise ne peut pas dépasser le sous-total.');
        }

        $total = round($subtotal - $discount + $tax, 2);

        if ($total < 0) {
            throw new DomainException('Le total de la commande ne peut pas être négatif.');
        }

        return compact('subtotal', 'discount', 'tax', 'total');
    }

    /**
     * @param  array<int, array{product: Product, quantity: int, line_total: float}>  $prepared
     */
    private function replaceItems(Order $order, array $prepared): void
    {
        foreach ($prepared as $row) {
            $product = $row['product'];

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_reference' => $product->reference,
                'unit_price' => $product->price,
                'quantity' => $row['quantity'],
                'discount' => 0,
                'line_total' => $row['line_total'],
            ]);
        }
    }

    private function recordHistory(Order $order, ?OrderStatus $from, OrderStatus $to, User $user, ?string $comment = null): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'comment' => $comment,
        ]);
    }
}
