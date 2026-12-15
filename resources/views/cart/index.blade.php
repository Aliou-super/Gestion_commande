@extends('layouts.app')

@section('title', 'Mon panier')
@section('subtitle', 'Vérifiez votre sélection avant de commander')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Mon panier</h2>
            <p class="text-muted small mb-0">{{ $totals['items'] }} produit(s) · {{ $totals['quantity'] }} article(s)</p>
        </div>
        <a href="{{ route('catalogue.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Continuer mes achats
        </a>
    </div>

    @if ($lines->isEmpty())
        <div class="card">
            <div class="empty-state">
                <i class="bi bi-basket"></i>
                Votre panier est vide.
                <div class="mt-3">
                    <a href="{{ route('catalogue.index') }}" class="btn btn-primary">
                        <i class="bi bi-shop me-1"></i> Découvrir le catalogue
                    </a>
                </div>
            </div>
        </div>
    @else
        @if ($hasStockIssues)
            <div class="alert alert-warning border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Certaines quantités dépassent le stock disponible. Ajustez votre panier avant de commander.
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th class="text-end">Prix unitaire</th>
                                    <th class="text-center">Quantité</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $line)
                                    @php($product = $line['product'])
                                    <tr>
                                        <td>
                                            <div class="product-cell">
                                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="thumb">
                                                <div>
                                                    <a href="{{ route('catalogue.show', $product) }}" class="fw-semibold text-dark">{{ $product->name }}</a>
                                                    <div class="text-muted small mono">{{ $product->reference }}</div>
                                                    @if (! $line['available'])
                                                        <div class="small text-danger mt-1">
                                                            <i class="bi bi-exclamation-circle me-1"></i>Stock insuffisant ({{ $product->stock }} disponible(s))
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end mono">@money($product->price)</td>
                                        <td class="text-center">
                                            <form method="POST" action="{{ route('cart.update', $product) }}" class="d-inline-flex align-items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" name="quantity" value="{{ $line['quantity'] }}"
                                                       min="0" max="{{ max($product->stock, $line['quantity']) }}"
                                                       class="form-control form-control-sm quantity-input mono" required>
                                                <button class="btn btn-sm btn-light border" title="Mettre à jour">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-end fw-semibold mono">@money($line['line_total'])</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('cart.remove', $product) }}"
                                                  data-confirm="Retirer ce produit de votre panier ?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-light border text-danger" title="Retirer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><i class="bi bi-receipt me-2 text-primary"></i>Récapitulatif</div>
                    <div class="card-body">
                        <div class="payment-summary mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Sous-total</span>
                                <span class="mono">@money($totals['subtotal'])</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Livraison</span>
                                <span class="text-success">Offerte</span>
                            </div>
                            <div class="divider my-2"></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold">Total</span>
                                <span class="amount mono">@money($totals['total'])</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('cart.checkout') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="notes" class="form-label">Note pour la commande</label>
                                <textarea name="notes" id="notes" rows="2" maxlength="2000" class="form-control"
                                          placeholder="Instruction de livraison, remarque…">{{ old('notes') }}</textarea>
                            </div>
                            <button class="btn btn-primary w-100" @disabled($hasStockIssues)>
                                <i class="bi bi-bag-check me-1"></i> Commander
                            </button>
                        </form>

                        <div class="form-text mt-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Votre commande sera validée par le fournisseur, puis vous pourrez la payer depuis « Mes commandes ».
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
