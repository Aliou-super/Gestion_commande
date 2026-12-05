<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Ajustement manuel du stock avec traçabilité complète.
     *
     * @param  array<string, mixed>  $data
     */
    public function adjust(Product $product, array $data, User $user): StockMovement
    {
        return DB::transaction(function () use ($product, $data, $user) {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $type = StockMovementType::from($data['type']);
            $quantity = (int) $data['quantity'];

            if (! in_array($type, [StockMovementType::In, StockMovementType::Out, StockMovementType::Adjustment], true)) {
                throw new DomainException('Ce type de mouvement ne peut pas être saisi manuellement.');
            }

            if ($quantity < 0) {
                throw new DomainException('La quantité saisie doit être positive.');
            }

            $stockBefore = (int) $locked->stock;

            $delta = match ($type) {
                StockMovementType::In => $quantity,
                StockMovementType::Out => -$quantity,
                StockMovementType::Adjustment => $quantity - $stockBefore,
                default => 0,
            };

            if ($delta === 0) {
                throw new DomainException('Le mouvement ne modifie pas le stock.');
            }

            $stockAfter = $stockBefore + $delta;

            if ($stockAfter < 0) {
                throw new DomainException("Stock insuffisant : le stock disponible est de {$stockBefore}.");
            }

            $locked->update(['stock' => $stockAfter]);

            return StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $user->id,
                'order_id' => null,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Enregistre le stock initial d'un produit nouvellement créé.
     */
    public function initial(Product $product, int $quantity, User $user): ?StockMovement
    {
        if ($quantity <= 0) {
            return null;
        }

        return DB::transaction(function () use ($product, $quantity, $user) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $stockBefore = (int) $locked->stock;
            $stockAfter = $stockBefore + $quantity;

            $locked->update(['stock' => $stockAfter]);

            return StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $user->id,
                'order_id' => null,
                'type' => StockMovementType::In,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => 'Stock initial à la création du produit',
                'notes' => null,
            ]);
        });
    }
}
