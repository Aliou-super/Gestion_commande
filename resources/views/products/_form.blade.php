@php
    $editing = isset($product);
    $selectedCategories = old('categories', $editing ? $product->categories->pluck('id')->all() : []);
@endphp

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>Informations du produit</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="name" class="form-label">Nom du produit <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('name', $product->name ?? '') }}" required maxlength="255" placeholder="Ex. Ordinateur portable Pro 14">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label for="reference" class="form-label">Référence</label>
                        <input type="text" class="form-control @error('reference') is-invalid @enderror" id="reference" name="reference"
                               value="{{ old('reference', $product->reference ?? '') }}" maxlength="255" placeholder="Auto si vide">
                        @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Laissez vide pour générer automatiquement.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="price" class="form-label">Prix de vente <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror"
                                   id="price" name="price" value="{{ old('price', $product->price ?? '') }}" required>
                            <span class="input-group-text">€</span>
                        </div>
                        @error('price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="cost_price" class="form-label">Prix d’achat</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" class="form-control @error('cost_price') is-invalid @enderror"
                                   id="cost_price" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? '') }}">
                            <span class="input-group-text">€</span>
                        </div>
                        @error('cost_price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="stock_alert" class="form-label">Seuil d’alerte</label>
                        <input type="number" min="0" class="form-control @error('stock_alert') is-invalid @enderror"
                               id="stock_alert" name="stock_alert" value="{{ old('stock_alert', $product->stock_alert ?? 5) }}">
                        @error('stock_alert')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @unless ($editing)
                        <div class="col-md-4">
                            <label for="initial_stock" class="form-label">Stock initial</label>
                            <input type="number" min="0" class="form-control @error('initial_stock') is-invalid @enderror"
                                   id="initial_stock" name="initial_stock" value="{{ old('initial_stock', 0) }}">
                            @error('initial_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Crée un mouvement d’entrée « stock initial ».</div>
                        </div>
                    @else
                        <div class="col-md-4">
                            <label class="form-label">Stock actuel</label>
                            <div class="form-control bg-light d-flex justify-content-between align-items-center">
                                <span class="fw-semibold">{{ $product->stock }} unité(s)</span>
                                <a href="{{ route('stock.create', ['product_id' => $product->id]) }}" class="small fw-semibold">Ajuster</a>
                            </div>
                            <div class="form-text">Le stock se modifie uniquement via les mouvements.</div>
                        </div>
                    @endunless

                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                  rows="4" maxlength="5000" placeholder="Caractéristiques, matière, dimensions…">{{ old('description', $product->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-tags me-2 text-primary"></i>Catégories <span class="text-danger">*</span></div>
            <div class="card-body">
                @error('categories')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                @error('categories.*')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                @forelse ($categories as $category)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $category->id }}"
                               id="category-{{ $category->id }}" {{ in_array($category->id, $selectedCategories) ? 'checked' : '' }}>
                        <label class="form-check-label" for="category-{{ $category->id }}">
                            {{ $category->name }}
                            @unless ($category->is_active)
                                <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1">inactive</span>
                            @endunless
                        </label>
                    </div>
                @empty
                    <div class="text-muted small">Aucune catégorie. <a href="{{ route('categories.create') }}">En créer une</a>.</div>
                @endforelse
                <div class="form-text">Un produit peut appartenir à plusieurs catégories.</div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-image me-2 text-primary"></i>Image</div>
            <div class="card-body">
                <img src="{{ $editing ? $product->imageUrl() : asset('images/defaults/product-default.jpg') }}"
                     alt="Aperçu" class="img-fluid rounded mb-3 border" style="max-height: 160px; object-fit: cover; width: 100%;">
                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image"
                       accept="image/jpeg,image/png,image/webp">
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG ou WebP — 4 Mo max. Image par défaut appliquée si vide.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Produit actif et vendable</label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
    <a href="{{ $editing ? route('products.show', $product) : route('products.index') }}" class="btn btn-light border">Annuler</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer les modifications' : 'Créer le produit' }}
    </button>
</div>
