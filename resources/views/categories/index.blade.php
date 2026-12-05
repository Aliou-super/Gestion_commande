@extends('layouts.app')

@section('title', 'Catégories')
@section('subtitle', 'Organisation du catalogue produits')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Catégories</h2>
            <p class="text-muted small mb-0">Un produit peut appartenir à plusieurs catégories.</p>
        </div>
        @admin
            <a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nouvelle catégorie</a>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card stat-card h-100"><div class="card-body py-3">
            <div class="stat-label">Catégories</div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-foot">{{ $stats['active'] }} actives</div>
        </div></div></div>
        <div class="col-md-4"><div class="card stat-card tone-info h-100"><div class="card-body py-3">
            <div class="stat-label">Produits classés</div><div class="stat-value">{{ $stats['products'] }}</div><div class="stat-foot">au catalogue</div>
        </div></div></div>
        <div class="col-md-4">
            <form method="GET" action="{{ route('categories.index') }}" class="filter-bar h-100 d-flex align-items-end">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Rechercher une catégorie…">
                    <button class="btn btn-primary">Filtrer</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($categories as $category)
            <div class="col-sm-6 col-xl-4">
                <div class="card card-hover h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-block rounded-circle" style="width: 12px; height: 12px; background: {{ $category->color ?: '#4f46e5' }};"></span>
                                <h3 class="h6 fw-bold mb-0">{{ $category->name }}</h3>
                            </div>
                            @if ($category->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success">Active</span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                            @endif
                        </div>
                        <p class="text-muted small mb-3">{{ Str::limit($category->description ?: 'Aucune description.', 110) }}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge badge-cat"><i class="bi bi-box me-1"></i>{{ $category->products_count }} produit(s)</span>
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('categories.show', $category) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                                @admin
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Supprimer cette catégorie ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endadmin
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="empty-state"><i class="bi bi-tags"></i>Aucune catégorie trouvée.</div></div></div>
        @endforelse
    </div>

    @if ($categories->hasPages())
        <div class="mt-3">{{ $categories->links() }}</div>
    @endif
@endsection
