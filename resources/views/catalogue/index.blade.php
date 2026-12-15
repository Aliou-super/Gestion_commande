@extends('layouts.app')

@section('title', 'Catalogue')
@section('subtitle', 'Parcourez les produits et composez votre commande')

@section('content')
    <div class="catalogue-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-light text-dark mb-2"><i class="bi bi-shop me-1"></i>Boutique en ligne</span>
                <h2>Des produits pour équiper votre quotidien</h2>
                <p>Commandez en quelques clics, suivez la validation et payez vos commandes depuis votre espace.</p>
            </div>
            <a href="{{ route('cart.index') }}" class="btn btn-light">
                <i class="bi bi-basket me-1"></i> Voir mon panier
            </a>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <a href="{{ route('catalogue.index', request()->only('search', 'sort')) }}"
           class="category-chip {{ ! $categoryId ? 'active' : '' }}">
            <i class="bi bi-grid"></i> Tous les produits
        </a>
        @foreach ($categories as $category)
            <a href="{{ route('catalogue.index', array_filter(array_merge(request()->only('search', 'sort'), ['category_id' => $category->id]))) }}"
               class="category-chip {{ $categoryId === $category->id ? 'active' : '' }}">
                {{ $category->name }}
                <span class="count">{{ $category->products_count }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('catalogue.index') }}" class="row g-2 align-items-center mb-4">
        @if ($categoryId)
            <input type="hidden" name="category_id" value="{{ $categoryId }}">
        @endif
        <div class="col-lg-6">
            <div class="shop-search">
                <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Rechercher un produit, une référence…">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Rechercher</button>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <select name="sort" class="form-select" onchange="this.form.submit()">
                <option value="">Plus récents</option>
                <option value="price_asc" @selected($sort === 'price_asc')>Prix croissant</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Prix décroissant</option>
                <option value="name" @selected($sort === 'name')>Nom (A → Z)</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3 text-lg-end">
            <a href="{{ route('catalogue.index') }}" class="btn btn-light border">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser
            </a>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0">Nos produits</h2>
        <span class="text-muted small">{{ $products->total() }} produit(s) disponible(s)</span>
    </div>

    <div class="row g-3">
        @forelse ($products as $product)
            <div class="col-md-6 col-xl-4">
                <div class="card card-hover product-card">
                    <div class="product-media">
                        <a href="{{ route('catalogue.show', $product) }}">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                        </a>
                        @if ($product->stock <= 0)
                            <span class="stock-flag text-danger"><i class="bi bi-x-circle me-1"></i>Rupture</span>
                        @elseif ($product->isLowStock())
                            <span class="stock-flag text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Plus que {{ $product->stock }}</span>
                        @else
                            <span class="stock-flag text-success"><i class="bi bi-check2-circle me-1"></i>En stock</span>
                        @endif
                    </div>
                    <div class="product-body">
                        <div class="mb-1">
                            @forelse ($product->categories->take(2) as $category)
                                <span class="badge badge-cat">{{ $category->name }}</span>
                            @empty
                                <span class="badge badge-cat">Sans catégorie</span>
                            @endforelse
                        </div>
                        <a href="{{ route('catalogue.show', $product) }}" class="product-name">{{ $product->name }}</a>
                        <div class="text-muted small mono mb-2">{{ $product->reference }}</div>
                        <div class="d-flex align-items-center justify-content-between mt-auto">
                            <span class="product-price">@money($product->price)</span>
                            <span class="text-muted small">{{ $product->stock }} en stock</span>
                        </div>
                        <div class="product-foot">
                            <a href="{{ route('catalogue.show', $product) }}" class="btn btn-light border btn-sm">
                                <i class="bi bi-eye me-1"></i> Détails
                            </a>
                            @if ($product->stock > 0)
                                <form method="POST" action="{{ route('cart.add') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="btn btn-primary btn-sm">
                                        <i class="bi bi-bag-plus me-1"></i> Ajouter
                                    </button>
                                </form>
                            @else
                                <button class="btn btn-light border btn-sm" disabled>Indisponible</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="empty-state">
                        <i class="bi bi-box"></i>
                        Aucun produit ne correspond à votre recherche.
                        <div class="mt-2"><a href="{{ route('catalogue.index') }}">Voir tout le catalogue</a></div>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($products->hasPages())
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
@endsection
