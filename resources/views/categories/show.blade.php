@extends('layouts.app')

@section('title', $category->name)
@section('subtitle', 'Détail de la catégorie')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('categories.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i> Retour</a>
        @admin
            <div class="page-actions">
                <a href="{{ route('categories.edit', $category) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i> Modifier</a>
                <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Supprimer cette catégorie ?">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Supprimer</button>
                </form>
            </div>
        @endadmin
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-start gap-3">
                <span class="rounded-4 d-inline-block flex-shrink-0" style="width: 54px; height: 54px; background: {{ $category->color ?: '#4f46e5' }};"></span>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold mb-0">{{ $category->name }}</h1>
                        @if ($category->is_active)
                            <span class="badge bg-success bg-opacity-10 text-success">Active</span>
                        @else
                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                        @endif
                    </div>
                    <div class="text-muted small mt-1">Slug : <code>{{ $category->slug }}</code> · {{ $category->products()->count() }} produit(s)</div>
                    <p class="text-muted mt-3 mb-0">{{ $category->description ?: 'Aucune description.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>Produits de cette catégorie</div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Produit</th><th>Référence</th><th class="text-end">Prix</th><th class="text-center">Stock</th><th></th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="{{ $product->imageUrl() }}" class="thumb" alt="">
                                    <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark">{{ $product->name }}</a>
                                </div>
                            </td>
                            <td class="mono small text-muted">{{ $product->reference }}</td>
                            <td class="text-end mono">@money($product->price)</td>
                            <td class="text-center"><span class="badge {{ $product->stock === 0 ? 'bg-danger' : ($product->isLowStock() ? 'bg-warning text-dark' : 'bg-success') }}">{{ $product->stock }}</span></td>
                            <td class="text-end"><a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><i class="bi bi-box"></i>Aucun produit dans cette catégorie.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="card-body border-top">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
