<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();

        $clients = Client::query()
            ->withCount('orders')
            ->search($search)
            ->when($request->string('active')->value() === '0', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('clients.index', [
            'clients' => $clients,
            'search' => $search,
            'stats' => [
                'total' => Client::query()->count(),
                'active' => Client::query()->where('is_active', true)->count(),
                'with_orders' => Client::query()->has('orders')->count(),
            ],
        ]);
    }

    public function show(Client $client): View
    {
        $orders = $client->orders()
            ->with(['items', 'user'])
            ->latest()
            ->paginate(10);

        return view('clients.show', [
            'client' => $client,
            'orders' => $orders,
            'stats' => [
                'orders_count' => $client->orders()->count(),
                'total_spent' => $client->orders()->whereNotIn('status', ['cancelled', 'refunded'])->sum('paid_amount'),
                'outstanding' => $client->orders()->whereNotIn('status', ['cancelled', 'refunded'])->sum('total')
                    - $client->orders()->whereNotIn('status', ['cancelled', 'refunded'])->sum('paid_amount'),
            ],
        ]);
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->orders()->exists()) {
            return back()->with('error', 'Ce client possède des commandes et ne peut pas être supprimé. Son historique doit être conservé.');
        }

        $client->update(['user_id' => null, 'is_active' => false]);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Client supprimé. Son compte utilisateur, s’il existe, reste actif.');
    }
}
