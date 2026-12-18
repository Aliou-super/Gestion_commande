@extends('layouts.app')

@section('title', $product->name)
@section('subtitle', 'Fiche produit · '.$product->reference)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('products.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour au catalogue
        </a>
        @admin
            <div class="page-actions">
                <a href="{{ route('stock.create', ['product_id' => $product->id]) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-arrow-left-right me-1"></i> Mouvement de stock
                </a>
                <a href="{{ route('products.edit', $product) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Modifier
                </a>
                <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Supprimer ce produit ? Il sera archivé et son historique conservé.">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Supprimer</button>
                </form>
            </div>
        @endadmin
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="card-img-top" style="height: 260px; object-fit: cover;">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        @forelse ($product->categories as $category)
                            <a href="{{ route('categories.show', $category) }}" class="badge badge-cat">{{ $category->name }}</a>
                        @empty
                            <span class="text-muted small">Aucune catégorie</span>
                        @endforelse
                    </div>
                    <h1 class="h5 fw-bold mb-1">{{ $product->name }}</h1>
                    <div class="text-muted small mono mb-3">{{ $product->reference }}</div>
                    @if ($product->is_active)
                        <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-check2-circle me-1"></i>Produit actif</span>
                    @else
                        <span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-pause-circle me-1"></i>Produit inactif</span>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Description</div>
                <div class="card-body">
                    <p class="mb-0 text-muted" style="white-space: pre-line;">{{ $product->description ?: 'Aucune description renseignée.' }}</p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="row g-3 mb-3">
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card tone-success h-100"><div class="card-body">
                        <div class="stat-label">Prix de vente</div>
                        <div class="stat-value">@money($product->price)</div>
                        <div class="stat-foot">Achat : {{ $product->cost_price !== null ? number_format((float) $product->cost_price, 0, ',', ' ').' €' : '—' }}</div>
                    </div></div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card {{ $product->isLowStock() ? 'tone-warning' : '' }} h-100"><div class="card-body">
                        <div class="stat-label">Stock disponible</div>
                        <div class="stat-value">{{ $product->stock }}</div>
                        <div class="stat-foot">Seuil d’alerte : {{ $product->stock_alert }}</div>
                    </div></div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card tone-info h-100"><div class="card-body">
                        <div class="stat-label">Quantité vendue</div>
                        <div class="stat-value">{{ number_format($soldQuantity, 0, ',', ' ') }}</div>
                        <div class="stat-foot">{{ $product->orderItems->count() }} ligne(s) de commande</div>
                    </div></div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card h-100"><div class="card-body">
                        <div class="stat-label">Chiffre d’affaires</div>
                        <div class="stat-value">@money($soldRevenue)</div>
                        <div class="stat-foot">Marge unitaire : @money($product->margin())</div>
                    </div></div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-arrow-left-right me-2 text-primary"></i>Derniers mouvements de stock</span>
                    <a href="{{ route('stock.index', ['product_id' => $product->id]) }}" class="small fw-semibold">Tout l’historique</a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Date</th><th>Type</th><th class="text-center">Quantité</th><th class="text-center">Avant → Après</th><th>Motif</th><th>Auteur</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($product->stockMovements->take(10) as $movement)
                                <tr>
                                    <td class="text-muted small">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="badge bg-{{ $movement->type->badge() }} bg-opacity-10 text-{{ $movement->type->badge() }}">
                                            <i class="bi {{ $movement->type->icon() }} me-1"></i>{{ $movement->type->label() }}
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold {{ $movement->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
                                    </td>
                                    <td class="text-center mono small">{{ $movement->stock_before }} → {{ $movement->stock_after }}</td>
                                    <td class="small">{{ $movement->reason }}</td>
                                    <td class="small text-muted">{{ $movement->user?->name ?? 'Système' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-arrow-left-right"></i>Aucun mouvement enregistré.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-receipt me-2 text-primary"></i>Commandes contenant ce produit</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Commande</th><th>Client</th><th class="text-center">Qté</th><th class="text-end">Prix figé</th><th class="text-end">Total ligne</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($product->orderItems->take(10) as $item)
                                <tr>
                                    <td><a href="{{ route('orders.show', $item->order) }}" class="fw-semibold mono">{{ $item->order->reference }}</a></td>
                                    <td class="small">{{ $item->order->client->full_name }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end mono">@money($item->unit_price)</td>
                                    <td class="text-end fw-semibold mono">@money($item->line_total)</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-receipt"></i>Ce produit n’a pas encore été commandé.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
