@extends('layouts.app')

@section('title', 'Mouvements de stock')
@section('subtitle', 'Traçabilité des entrées, sorties et ajustements')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Journal du stock</h2>
            <p class="text-muted small mb-0">Chaque mouvement conserve le stock avant et après opération.</p>
        </div>
        @admin
            <a href="{{ route('stock.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nouveau mouvement
            </a>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body py-3">
                <div class="stat-label">Mouvements</div>
                <div class="stat-value">{{ number_format($stats['movements'], 0, ',', ' ') }}</div>
                <div class="stat-foot">enregistrés au total</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Entrées cumulées</div>
                <div class="stat-value">{{ number_format($stats['entries'], 0, ',', ' ') }}</div>
                <div class="stat-foot">unités reçues</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-danger h-100"><div class="card-body py-3">
                <div class="stat-label">Sorties cumulées</div>
                <div class="stat-value">{{ number_format($stats['exits'], 0, ',', ' ') }}</div>
                <div class="stat-foot">unités sorties</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">Alertes stock</div>
                <div class="stat-value">{{ $stats['alerts'] }}</div>
                <div class="stat-foot"><a href="{{ route('products.index', ['stock' => 'low']) }}">produits à réapprovisionner</a></div>
            </div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('stock.index') }}" class="filter-bar mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-lg-3">
                <label class="form-label">Produit</label>
                <select name="product_id" class="form-select">
                    <option value="">Tous les produits</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($productId === $product->id)>{{ $product->name }} ({{ $product->reference }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Du</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Au</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
            </div>
            <div class="col-lg-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a href="{{ route('stock.index') }}" class="btn btn-light border" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Type</th>
                        <th class="text-center">Quantité</th>
                        <th class="text-center">Stock avant → après</th>
                        <th>Motif</th>
                        <th>Commande</th>
                        <th>Auteur</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="small text-muted">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($movement->product)
                                    <a href="{{ route('products.show', $movement->product) }}" class="fw-semibold small text-dark">{{ $movement->product->name }}</a>
                                    <div class="text-muted small mono">{{ $movement->product->reference }}</div>
                                @else
                                    <span class="text-muted small">Produit supprimé</span>
                                @endif
                            </td>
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
                            <td class="small">
                                @if ($movement->order)
                                    <a href="{{ route('orders.show', $movement->order) }}" class="mono">{{ $movement->order->reference }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $movement->user?->name ?? 'Système' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"><div class="empty-state"><i class="bi bi-arrow-left-right"></i>Aucun mouvement de stock trouvé.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="card-body border-top">{{ $movements->links() }}</div>
        @endif
    </div>
@endsection
