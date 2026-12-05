@extends('layouts.app')

@section('title', 'Nouveau mouvement de stock')
@section('subtitle', 'Entrée, sortie ou ajustement tracé')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Enregistrer un mouvement</h2>
            <p class="text-muted small mb-0">Le stock est recalculé et un historique complet est conservé.</p>
        </div>
        <a href="{{ route('stock.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour au journal
        </a>
    </div>

    <form method="POST" action="{{ route('stock.store') }}" id="stockForm">
        @csrf
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Détail du mouvement</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="product_id" class="form-label">Produit <span class="text-danger">*</span></label>
                            <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                                <option value="">— Sélectionner un produit —</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-stock="{{ $product->stock }}"
                                        @selected((int) old('product_id', $selectedProduct) === $product->id)>
                                        {{ $product->name }} ({{ $product->reference }}) · stock : {{ $product->stock }}
                                    </option>
                                @endforeach
                            </select>
                            @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="type" class="form-label">Type de mouvement <span class="text-danger">*</span></label>
                                <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                    @foreach ($types as $value => $label)
                                        <option value="{{ $value }}" @selected(old('type', 'in') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="quantity" class="form-label" id="quantityLabel">Quantité <span class="text-danger">*</span></label>
                                <input type="number" min="0" max="1000000" name="quantity" id="quantity"
                                       value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" required>
                                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text" id="quantityHelp">Nombre d’unités à ajouter au stock.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="reason" class="form-label">Motif <span class="text-danger">*</span></label>
                            <input type="text" name="reason" id="reason" maxlength="255"
                                   value="{{ old('reason') }}" class="form-control @error('reason') is-invalid @enderror"
                                   placeholder="Ex. réception fournisseur, casse, inventaire…" required>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label for="notes" class="form-label">Notes</label>
                            <textarea name="notes" id="notes" rows="3" maxlength="1000"
                                      class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="Détails complémentaires (bon de livraison, responsable…">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Comprendre les types</div>
                    <div class="card-body small text-muted">
                        <p class="mb-2"><span class="badge bg-success bg-opacity-10 text-success">Entrée</span> ajoute la quantité saisie au stock (réception, retour fournisseur).</p>
                        <p class="mb-2"><span class="badge bg-danger bg-opacity-10 text-danger">Sortie</span> retire la quantité saisie ; le stock ne peut pas devenir négatif.</p>
                        <p class="mb-0"><span class="badge bg-warning bg-opacity-10 text-warning">Ajustement</span> fixe le stock au niveau saisi (inventaire).</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="small-label mb-2">Stock actuel du produit</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="h4 fw-bold mb-0 mono" id="currentStock">—</span>
                            <span class="badge badge-cat" id="stockPreview">Sélectionnez un produit</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a href="{{ route('stock.index') }}" class="btn btn-light border">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Enregistrer le mouvement</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const product = document.getElementById('product_id');
            const type = document.getElementById('type');
            const quantity = document.getElementById('quantity');
            const quantityLabel = document.getElementById('quantityLabel');
            const quantityHelp = document.getElementById('quantityHelp');
            const currentStock = document.getElementById('currentStock');
            const preview = document.getElementById('stockPreview');

            const stockOf = () => parseInt(product.selectedOptions[0]?.dataset.stock ?? '0', 10);

            const refreshStock = () => {
                if (!product.value) {
                    currentStock.textContent = '—';
                    preview.textContent = 'Sélectionnez un produit';
                    preview.className = 'badge badge-cat';
                    return;
                }
                currentStock.textContent = stockOf();
            };

            const refreshType = () => {
                if (type.value === 'adjustment') {
                    quantityLabel.innerHTML = 'Nouveau niveau de stock <span class="text-danger">*</span>';
                    quantityHelp.textContent = 'Le stock sera fixé exactement à cette valeur.';
                } else if (type.value === 'out') {
                    quantityLabel.innerHTML = 'Quantité à retirer <span class="text-danger">*</span>';
                    quantityHelp.textContent = 'La quantité ne peut pas dépasser le stock disponible.';
                } else {
                    quantityLabel.innerHTML = 'Quantité à ajouter <span class="text-danger">*</span>';
                    quantityHelp.textContent = 'Nombre d’unités à ajouter au stock.';
                }
            };

            const refreshPreview = () => {
                if (!product.value) {
                    preview.textContent = 'Sélectionnez un produit';
                    preview.className = 'badge badge-cat';
                    return;
                }

                const before = stockOf();
                const qty = parseInt(quantity.value || '0', 10);
                let after = before;

                if (type.value === 'in') after = before + qty;
                if (type.value === 'out') after = before - qty;
                if (type.value === 'adjustment') after = qty;

                preview.textContent = `${before} → ${after}`;
                preview.className = `badge ${after < 0 ? 'bg-danger' : (after === 0 ? 'bg-warning text-dark' : 'bg-success')}`;
            };

            product.addEventListener('change', () => { refreshStock(); refreshPreview(); });
            type.addEventListener('change', () => { refreshType(); refreshPreview(); });
            quantity.addEventListener('input', refreshPreview);

            refreshStock();
            refreshType();
            refreshPreview();
        });
    </script>
@endpush
