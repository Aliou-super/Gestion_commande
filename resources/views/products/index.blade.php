@extends('layouts.app')

@section('title', 'Produits')
@section('subtitle', 'Catalogue, prix et niveaux de stock')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Catalogue produits</h2>
            <p class="text-muted small mb-0">Consultez les fiches, les catégories et les alertes de stock.</p>
        </div>
        @admin
            <a href="{{ route('products.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nouveau produit
            </a>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body py-3">
                <div class="stat-label">Produits</div>
                <div class="stat-value">{{ $stats['total'] }}</div>
                <div class="stat-foot">{{ $stats['active'] }} actifs</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">Stock faible</div>
                <div class="stat-value">{{ $stats['low'] }}</div>
                <div class="stat-foot">≤ seuil d’alerte</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-danger h-100"><div class="card-body py-3">
                <div class="stat-label">Ruptures</div>
                <div class="stat-value">{{ $stats['out'] }}</div>
                <div class="stat-foot">stock à zéro</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Catégories actives</div>
                <div class="stat-value">{{ $categories->where('is_active', true)->count() }}</div>
                <div class="stat-foot"><a href="{{ route('categories.index') }}">Gérer les catégories</a></div>
            </div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('products.index') }}" class="filter-bar mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Nom, référence…">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Catégorie</label>
                <select name="category_id" class="form-select">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock</label>
                <select name="stock" class="form-select">
                    <option value="">Tous les niveaux</option>
                    <option value="low" @selected($stockFilter === 'low')>Stock faible</option>
                    <option value="out" @selected($stockFilter === 'out')>Rupture de stock</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a href="{{ route('products.index') }}" class="btn btn-light border" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Catégories</th>
                        <th class="text-end">Prix</th>
                        <th class="text-center">Stock</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="{{ $product->imageUrl() }}" class="thumb" alt="{{ $product->name }}">
                                    <div>
                                        <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark">{{ $product->name }}</a>
                                        <div class="text-muted small mono">{{ $product->reference }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @forelse ($product->categories as $category)
                                    <span class="badge badge-cat">{{ $category->name }}</span>
                                @empty
                                    <span class="text-muted small">—</span>
                                @endforelse
                            </td>
                            <td class="text-end fw-semibold mono">@money($product->price)</td>
                            <td class="text-center">
                                <span class="badge {{ $product->stock === 0 ? 'bg-danger' : ($product->isLowStock() ? 'bg-warning text-dark' : 'bg-success') }}">
                                    {{ $product->stock }}
                                </span>
                            </td>
                            <td>
                                @if ($product->is_active)
                                    <span class="badge bg-success bg-opacity-10 text-success">Actif</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-light border" title="Voir"><i class="bi bi-eye"></i></a>
                                    @admin
                                        <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-light border" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Supprimer ce produit ? Il sera archivé et son historique conservé.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light border text-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endadmin
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state"><i class="bi bi-box"></i>Aucun produit ne correspond à votre recherche.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="card-body border-top">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
