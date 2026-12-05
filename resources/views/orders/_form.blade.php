@php
    $editing = isset($order);
    $itemsOld = old('items', $editing
        ? $order->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->all()
        : [['product_id' => '', 'quantity' => 1]]);

    if (count($itemsOld) === 0) {
        $itemsOld = [['product_id' => '', 'quantity' => 1]];
    }
@endphp

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>Client et dates</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="client_id" class="form-label">Client <span class="text-danger">*</span></label>
                        <select name="client_id" id="client_id" class="form-select @error('client_id') is-invalid @enderror" required>
                            <option value="">— Sélectionner un client —</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}"
                                    @selected((int) old('client_id', $editing ? $order->client_id : ($selectedClientId ?? 0)) === $client->id)>
                                    {{ $client->full_name }}{{ $client->company ? ' · '.$client->company : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('client_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">
                            Client absent ?
                            @admin
                                <a href="{{ route('clients.create') }}">Créer une fiche client</a>
                            @else
                                contactez un administrateur.
                            @endadmin
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="order_date" class="form-label">Date de commande <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" id="order_date"
                               class="form-control @error('order_date') is-invalid @enderror"
                               value="{{ old('order_date', $editing ? $order->order_date->toDateString() : now()->toDateString()) }}" required>
                        @error('order_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label for="expected_delivery_date" class="form-label">Livraison prévue</label>
                        <input type="date" name="expected_delivery_date" id="expected_delivery_date"
                               class="form-control @error('expected_delivery_date') is-invalid @enderror"
                               value="{{ old('expected_delivery_date', $editing && $order->expected_delivery_date ? $order->expected_delivery_date->toDateString() : '') }}">
                        @error('expected_delivery_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-box-seam me-2 text-primary"></i>Produits commandés <span class="text-danger">*</span></span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addItemRow">
                    <i class="bi bi-plus-lg me-1"></i> Ajouter une ligne
                </button>
            </div>
            <div class="table-responsive">
                <table class="table order-items-table align-middle mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="min-width: 280px;">Produit</th>
                            <th style="width: 110px;" class="text-center">Quantité</th>
                            <th style="width: 130px;" class="text-end">Prix unitaire</th>
                            <th style="width: 140px;" class="text-end">Total ligne</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        @foreach ($itemsOld as $index => $item)
                            @php
                                $selectedId = (int) ($item['product_id'] ?? 0);
                                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                            @endphp
                            <tr class="order-item-row">
                                <td>
                                    <select name="items[{{ $index }}][product_id]" class="form-select item-product" required>
                                        <option value="">— Sélectionner un produit —</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}"
                                                    data-price="{{ $product->price }}"
                                                    data-stock="{{ $product->stock }}"
                                                    data-reference="{{ $product->reference }}"
                                                    @selected($selectedId === $product->id)>
                                                {{ $product->name }} ({{ $product->reference }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="small text-muted item-stock mt-1"></div>
                                </td>
                                <td>
                                    <input type="number" name="items[{{ $index }}][quantity]" value="{{ $quantity }}"
                                           min="1" max="100000" class="form-control text-center item-qty" required>
                                </td>
                                <td class="text-end mono item-price">—</td>
                                <td class="text-end mono fw-semibold item-total">—</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-light border text-danger remove-row" title="Retirer">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="notes" class="form-label">Notes internes</label>
                        <textarea name="notes" id="notes" rows="3" maxlength="2000"
                                  class="form-control @error('notes') is-invalid @enderror"
                                  placeholder="Instructions de livraison, remarques…">{{ old('notes', $editing ? $order->notes : '') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text mt-2">
                            <i class="bi bi-info-circle me-1"></i>Le stock n’est réservé qu’à la validation de la commande.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="payment-summary">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Sous-total</span>
                                <span class="mono fw-semibold" id="summarySubtotal">0,00 €</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small mb-2">
                                <label for="discount" class="text-muted mb-0">Remise (€)</label>
                                <input type="number" step="0.01" min="0" name="discount" id="discount"
                                       value="{{ old('discount', $editing ? $order->discount : 0) }}"
                                       class="form-control form-control-sm text-end mono @error('discount') is-invalid @enderror"
                                       style="max-width: 130px;">
                            </div>
                            <div class="d-flex justify-content-between align-items-center small mb-2">
                                <label for="tax" class="text-muted mb-0">Taxe / frais (€)</label>
                                <input type="number" step="0.01" min="0" name="tax" id="tax"
                                       value="{{ old('tax', $editing ? $order->tax : 0) }}"
                                       class="form-control form-control-sm text-end mono @error('tax') is-invalid @enderror"
                                       style="max-width: 130px;">
                            </div>
                            <div class="divider my-2"></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small-label mb-0">Total à payer</span>
                                <span class="amount mono" id="summaryTotal">0,00 €</span>
                            </div>
                            @error('discount')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @error('tax')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-lightbulb me-2 text-primary"></i>Aide à la saisie</div>
            <div class="card-body small text-muted">
                <ul class="ps-3 mb-0">
                    <li class="mb-2">Sélectionnez un produit puis ajustez la quantité. Le prix est figé au moment de l’enregistrement.</li>
                    <li class="mb-2">Un même produit ne peut apparaître qu’une seule fois : additionnez la quantité.</li>
                    <li class="mb-2">La remise et la taxe sont des montants fixes en euros.</li>
                    <li>La validation de la commande réserve le stock ; en cas d’insuffisance, toute l’opération est annulée.</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2">
                    <span class="stat-icon" style="width: 40px; height: 40px;"><i class="bi bi-shield-check"></i></span>
                    <div>
                        <div class="fw-semibold small">Commande en brouillon</div>
                        <div class="text-muted small">Statut : en attente</div>
                    </div>
                </div>
                <div class="divider"></div>
                <p class="small text-muted mb-0">
                    À la création, la commande n’impacte pas le stock. Vous pourrez la modifier tant qu’elle reste
                    en attente et qu’aucun paiement n’a été enregistré.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
    <a href="{{ $editing ? route('orders.show', $order) : route('orders.index') }}" class="btn btn-light border">Annuler</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer les modifications' : 'Créer la commande' }}
    </button>
</div>

<template id="itemRowTemplate">
    <tr class="order-item-row">
        <td>
            <select class="form-select item-product" required>
                <option value="">— Sélectionner un produit —</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}"
                            data-price="{{ $product->price }}"
                            data-stock="{{ $product->stock }}"
                            data-reference="{{ $product->reference }}">
                        {{ $product->name }} ({{ $product->reference }})
                    </option>
                @endforeach
            </select>
            <div class="small text-muted item-stock mt-1"></div>
        </td>
        <td>
            <input type="number" value="1" min="1" max="100000" class="form-control text-center item-qty" required>
        </td>
        <td class="text-end mono item-price">—</td>
        <td class="text-end mono fw-semibold item-total">—</td>
        <td class="text-end">
            <button type="button" class="btn btn-sm btn-light border text-danger remove-row" title="Retirer">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const body = document.getElementById('itemsBody');
            const template = document.getElementById('itemRowTemplate');
            const addButton = document.getElementById('addItemRow');
            const discountInput = document.getElementById('discount');
            const taxInput = document.getElementById('tax');

            if (!body || !template) return;

            const money = (value) => Number(value || 0).toLocaleString('fr-FR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }) + ' €';

            const reindex = () => {
                [...body.querySelectorAll('.order-item-row')].forEach((row, index) => {
                    row.querySelector('.item-product').name = `items[${index}][product_id]`;
                    row.querySelector('.item-qty').name = `items[${index}][quantity]`;
                });
            };

            const refreshRow = (row) => {
                const select = row.querySelector('.item-product');
                const option = select.selectedOptions[0];
                const price = option ? parseFloat(option.dataset.price || 0) : 0;
                const stock = option ? parseInt(option.dataset.stock || 0, 10) : null;
                const quantity = Math.max(0, parseInt(row.querySelector('.item-qty').value || 0, 10));
                const stockBox = row.querySelector('.item-stock');

                row.querySelector('.item-price').textContent = option && option.value ? money(price) : '—';
                row.querySelector('.item-total').textContent = option && option.value ? money(price * quantity) : '—';

                if (!option || !option.value) {
                    stockBox.textContent = '';
                } else if (stock <= 0) {
                    stockBox.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Rupture de stock</span>';
                } else {
                    stockBox.innerHTML = `<i class="bi bi-box me-1"></i>${stock} en stock`;
                }
            };

            const refreshTotals = () => {
                let subtotal = 0;
                body.querySelectorAll('.order-item-row').forEach((row) => {
                    const select = row.querySelector('.item-product');
                    const option = select.selectedOptions[0];
                    if (!option || !option.value) return;
                    const price = parseFloat(option.dataset.price || 0);
                    const quantity = Math.max(0, parseInt(row.querySelector('.item-qty').value || 0, 10));
                    subtotal += price * quantity;
                });

                const discount = Math.max(0, parseFloat(discountInput.value || 0));
                const tax = Math.max(0, parseFloat(taxInput.value || 0));
                const total = Math.max(0, subtotal - discount + tax);

                document.getElementById('summarySubtotal').textContent = money(subtotal);
                document.getElementById('summaryTotal').textContent = money(total);
            };

            const checkDuplicate = (row) => {
                const select = row.querySelector('.item-product');
                if (!select.value) return true;

                let duplicated = false;
                body.querySelectorAll('.item-product').forEach((other) => {
                    if (other !== select && other.value === select.value) {
                        duplicated = true;
                    }
                });

                if (duplicated) {
                    window.alert('Ce produit est déjà présent dans la commande. Modifiez plutôt sa quantité.');
                    select.value = '';
                    refreshRow(row);
                    refreshTotals();
                    return false;
                }

                return true;
            };

            const bindRow = (row) => {
                row.querySelector('.item-product').addEventListener('change', () => {
                    if (checkDuplicate(row)) {
                        refreshRow(row);
                        refreshTotals();
                    }
                });
                row.querySelector('.item-qty').addEventListener('input', () => {
                    refreshRow(row);
                    refreshTotals();
                });
                row.querySelector('.remove-row').addEventListener('click', () => {
                    if (body.querySelectorAll('.order-item-row').length === 1) {
                        window.alert('La commande doit contenir au moins une ligne.');
                        return;
                    }
                    row.remove();
                    reindex();
                    refreshTotals();
                });
            };

            body.querySelectorAll('.order-item-row').forEach((row) => {
                bindRow(row);
                refreshRow(row);
            });

            addButton?.addEventListener('click', () => {
                const clone = template.content.firstElementChild.cloneNode(true);
                body.appendChild(clone);
                bindRow(clone);
                reindex();
                refreshRow(clone);
                refreshTotals();
                clone.querySelector('.item-product').focus();
            });

            discountInput?.addEventListener('input', refreshTotals);
            taxInput?.addEventListener('input', refreshTotals);

            reindex();
            refreshTotals();
        });
    </script>
@endpush
