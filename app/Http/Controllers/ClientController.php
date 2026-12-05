<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

    public function create(): View
    {
        return view('clients.create', [
            'suggestedCode' => $this->generateCode(),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['code'] = filled($data['code'] ?? null) ? $data['code'] : $this->generateCode();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = ImageUploader::store($request->file('image'), 'images/clients');
        }

        $client = Client::create($data);

        return redirect()->route('clients.show', $client)->with('success', 'Client créé avec succès.');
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

    public function edit(Client $client): View
    {
        return view('clients.edit', ['client' => $client]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();
        $oldImage = $client->image;
        $data['code'] = filled($data['code'] ?? null) ? $data['code'] : $client->code;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = ImageUploader::store($request->file('image'), 'images/clients');
        }

        $client->update($data);

        if (isset($data['image'])) {
            ImageUploader::delete($oldImage);
        }

        return redirect()->route('clients.show', $client)->with('success', 'Client mis à jour avec succès.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->orders()->exists()) {
            return back()->with('error', 'Ce client possède des commandes et ne peut pas être supprimé. Désactivez-le plutôt.');
        }

        $client->update(['is_active' => false]);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Client supprimé avec succès.');
    }

    private function generateCode(): string
    {
        do {
            $code = 'CLI-'.str_pad((string) (Client::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
        } while (Client::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
