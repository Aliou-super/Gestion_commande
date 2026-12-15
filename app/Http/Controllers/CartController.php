<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cart): View
    {
        return view('cart.index', [
            'lines' => $cart->lines(),
            'totals' => $cart->totals(),
            'hasStockIssues' => $cart->hasStockIssues(),
        ]);
    }

    public function add(Request $request, CartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $product = Product::query()->active()->find($validated['product_id']);

        if (! $product) {
            return back()->with('error', 'Ce produit n’est plus disponible.');
        }

        try {
            $cart->add($product, (int) $validated['quantity']);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('cart.index')
            ->with('success', '« '.$product->name.' » a été ajouté à votre commande.');
    }

    public function update(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        try {
            $cart->update($product, (int) $validated['quantity']);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Panier mis à jour.');
    }

    public function remove(Product $product, CartService $cart): RedirectResponse
    {
        $cart->remove($product->id);

        return redirect()->route('cart.index')->with('success', 'Produit retiré du panier.');
    }

    public function checkout(Request $request, CartService $cart, OrderService $orderService): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403, 'Les commandes sont réservées aux comptes clients.');

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Votre panier est vide.');
        }

        if ($cart->hasStockIssues()) {
            return redirect()->route('cart.index')
                ->with('error', 'Certains produits ne sont plus disponibles en quantité suffisante. Ajustez votre panier.');
        }

        $client = $request->user()->ensureClient();

        try {
            $order = $orderService->create([
                'client_id' => $client->id,
                'order_date' => now()->toDateString(),
                'expected_delivery_date' => now()->addDays(5)->toDateString(),
                'notes' => $validated['notes'] ?? null,
            ], $cart->payload(), $request->user());
        } catch (DomainException $exception) {
            return redirect()->route('cart.index')->with('error', $exception->getMessage());
        }

        $cart->clear();

        return redirect()->route('my-orders.show', $order)
            ->with('success', "Commande {$order->reference} envoyée. Elle sera validée par le fournisseur avant paiement.");
    }
}
