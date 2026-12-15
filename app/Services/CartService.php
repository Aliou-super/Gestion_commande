<?php

namespace App\Services;

use App\Models\Product;
use DomainException;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'cart';

    /**
     * @return array<int, int>
     */
    public function raw(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);

        if (! is_array($cart)) {
            return [];
        }

        return array_filter(
            array_map('intval', $cart),
            fn (int $quantity) => $quantity > 0
        );
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    public function add(Product $product, int $quantity): void
    {
        if (! $product->is_active) {
            throw new DomainException('Ce produit n’est plus disponible.');
        }

        if ($product->stock <= 0) {
            throw new DomainException('Ce produit est en rupture de stock.');
        }

        $cart = $this->raw();
        $target = ($cart[$product->id] ?? 0) + max(1, $quantity);

        if ($target > $product->stock) {
            throw new DomainException(sprintf(
                'Stock insuffisant pour « %s » : %d disponible(s).',
                $product->name,
                $product->stock
            ));
        }

        $cart[$product->id] = $target;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function update(Product $product, int $quantity): void
    {
        $cart = $this->raw();

        if ($quantity <= 0) {
            unset($cart[$product->id]);
            session()->put(self::SESSION_KEY, $cart);

            return;
        }

        if ($quantity > $product->stock) {
            throw new DomainException(sprintf(
                'Stock insuffisant pour « %s » : %d disponible(s).',
                $product->name,
                $product->stock
            ));
        }

        $cart[$product->id] = $quantity;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->raw();
        unset($cart[$productId]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return Collection<int, array{product: Product, quantity: int, line_total: float, available: bool}>
     */
    public function lines(): Collection
    {
        $cart = $this->raw();

        if ($cart === []) {
            return collect();
        }

        $products = Product::query()
            ->active()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        return collect($cart)
            ->map(function (int $quantity, int $productId) use ($products) {
                $product = $products->get($productId);

                if (! $product) {
                    return null;
                }

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'line_total' => round((float) $product->price * $quantity, 2),
                    'available' => $product->stock >= $quantity,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return array{subtotal: float, total: float, items: int, quantity: int}
     */
    public function totals(): array
    {
        $lines = $this->lines();

        return [
            'subtotal' => round((float) $lines->sum('line_total'), 2),
            'total' => round((float) $lines->sum('line_total'), 2),
            'items' => $lines->count(),
            'quantity' => (int) $lines->sum('quantity'),
        ];
    }

    /**
     * @return array<int, array{product_id: int, quantity: int}>
     */
    public function payload(): array
    {
        return $this->lines()
            ->map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'quantity' => $line['quantity'],
            ])
            ->all();
    }

    public function hasStockIssues(): bool
    {
        return $this->lines()->contains(fn (array $line) => ! $line['available']);
    }
}
