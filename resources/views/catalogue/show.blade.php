@extends('layouts.app')

@section('title', $product->name)
@section('subtitle', 'Fiche produit · '.$product->reference)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('catalogue.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour au catalogue
        </a>
        <a href="{{ route('cart.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-basket me-1"></i> Mon panier
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card overflow-hidden">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="product-detail-media">
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="mb-2">
                        @foreach ($product->categories as $category)
                            <a href="{{ route('catalogue.index', ['category_id' => $category->id]) }}" class="badge badge-cat">{{ $category->name }}</a>
                        @endforeach
                    </div>

                    <h1 class="h4 fw-bold mb-1">{{ $product->name }}</h1>
                    <div class="text-muted small mono mb-3">{{ $product->reference }}</div>

                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <span class="product-price fs-3">@money($product->price)</span>
                        @if ($product->stock <= 0)
                            <span class="badge bg-danger bg-opacity-10 text-danger"><i class="bi bi-x-circle me-1"></i>Rupture de stock</span>
                        @elseif ($product->isLowStock())
                            <span class="badge bg-warning bg-opacity-10 text-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ $product->stock }} restant(s)</span>
                        @else
                            <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-check2-circle me-1"></i>{{ $product->stock }} en stock</span>
                        @endif
                    </div>

                    <p class="text-muted" style="white-space: pre-line;">{{ $product->description ?: 'Aucune description complémentaire pour ce produit.' }}</p>

                    <div class="divider"></div>

                    @if ($product->stock > 0)
                        <form method="POST" action="{{ route('cart.add') }}" class="d-flex flex-wrap align-items-end gap-2 mt-auto">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div>
                                <label for="quantity" class="form-label">Quantité</label>
                                <input type="number" name="quantity" id="quantity" value="{{ old('quantity', 1) }}"
                                       min="1" max="{{ $product->stock }}" class="form-control quantity-input mono" required>
                            </div>
                            <button class="btn btn-primary">
                                <i class="bi bi-bag-plus me-1"></i> Ajouter à ma commande
                            </button>
                        </form>
                        <div class="form-text mt-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Le stock est vérifié à la validation de la commande. Vous pourrez payer une fois la commande confirmée.
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Ce produit est momentanément indisponible. Revenez plus tard ou choisissez un autre article.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <h2 class="h5 fw-bold mb-3">Vous aimerez aussi</h2>
        <div class="row g-3">
            @foreach ($related as $item)
                <div class="col-md-6 col-xl-4">
                    <div class="card card-hover product-card">
                        <div class="product-media">
                            <a href="{{ route('catalogue.show', $item) }}">
                                <img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}">
                            </a>
                        </div>
                        <div class="product-body">
                            <a href="{{ route('catalogue.show', $item) }}" class="product-name">{{ $item->name }}</a>
                            <div class="text-muted small mono mb-2">{{ $item->reference }}</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="product-price">@money($item->price)</span>
                                <a href="{{ route('catalogue.show', $item) }}" class="btn btn-light border btn-sm">Détails</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
