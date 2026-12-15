@extends('layouts.app')

@section('title', 'Mon espace')
@section('subtitle', 'Vos commandes, vos paiements et nos produits')

@section('content')
    <div class="hero-mini mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2>Bonjour {{ auth()->user()->name }} 👋</h2>
                <p>Retrouvez vos commandes et découvrez les produits du catalogue.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('catalogue.index') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-shop me-1"></i> Parcourir le catalogue
                </a>
                <a href="{{ route('cart.index') }}" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-basket me-1"></i> Mon panier
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="stat-icon"><i class="bi bi-bag-check"></i></div>
                    <span class="badge bg-warning bg-opacity-10 text-warning">{{ $stats['pending_orders'] }} en attente</span>
                </div>
                <div class="stat-value">{{ $stats['orders_count'] }}</div>
                <div class="stat-label">Mes commandes</div>
                <div class="stat-foot mt-2"><i class="bi bi-activity me-1"></i>{{ $stats['active_orders'] }} en cours</div>
            </div></div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-success h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <span class="badge bg-success bg-opacity-10 text-success">Net</span>
                </div>
                <div class="stat-value">@money($stats['paid_total'])</div>
                <div class="stat-label">Total payé</div>
                <div class="stat-foot mt-2"><a href="{{ route('my-payments.index') }}">Voir mes paiements <i class="bi bi-arrow-right"></i></a></div>
            </div></div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-warning h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                    <span class="badge bg-danger bg-opacity-10 text-danger">À régler</span>
                </div>
                <div class="stat-value">@money($stats['outstanding'])</div>
                <div class="stat-label">Reste à payer</div>
                <div class="stat-foot mt-2">sur vos commandes en cours</div>
            </div></div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-info h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="stat-icon"><i class="bi bi-house-check"></i></div>
                    <span class="badge bg-info bg-opacity-10 text-info">Livrées</span>
                </div>
                <div class="stat-value">{{ $stats['delivered_orders'] }}</div>
                <div class="stat-label">Commandes reçues</div>
                <div class="stat-foot mt-2">historique conservé</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bag-check me-2 text-primary"></i>Mes dernières commandes</span>
                    <a href="{{ route('my-orders.index') }}" class="small fw-semibold">Voir tout <i class="bi bi-arrow-right"></i></a>
                </div>
                @if ($recentOrders->isEmpty())
                    <div class="empty-state">
                        <i class="bi bi-bag"></i>
                        Vous n’avez pas encore commandé.
                        <div class="mt-3"><a href="{{ route('catalogue.index') }}" class="btn btn-primary">Découvrir le catalogue</a></div>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr><th>Référence</th><th>Date</th><th>Statut</th><th class="text-end">Total</th><th class="text-end">Reste</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td>
                                            <a href="{{ route('my-orders.show', $order) }}" class="fw-semibold mono">{{ $order->reference }}</a>
                                            <div class="text-muted small">{{ $order->items->sum('quantity') }} article(s)</div>
                                        </td>
                                        <td class="small text-muted">{{ $order->order_date->format('d/m/Y') }}</td>
                                        <td><x-order-status :status="$order->status" /></td>
                                        <td class="text-end mono fw-semibold">@money($order->total)</td>
                                        <td class="text-end mono {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">@money($order->remaining_amount)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-credit-card me-2 text-primary"></i>Derniers paiements</span>
                    <a href="{{ route('my-payments.index') }}" class="small fw-semibold">Voir tout <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body">
                    @if ($latestPayments->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-credit-card"></i>Aucun paiement enregistré.</div>
                    @else
                        <ul class="timeline mb-0">
                            @foreach ($latestPayments as $payment)
                                <li>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold small">{{ $payment->type->label() }} · {{ $payment->method->label() }}</div>
                                            <div class="timeline-time">
                                                {{ $payment->paid_at->format('d/m/Y à H:i') }}
                                                @if ($payment->order)
                                                    · <a href="{{ route('my-orders.show', $payment->order) }}" class="mono">{{ $payment->order->reference }}</a>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="mono fw-semibold {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-warning' : 'text-success' }}">
                                            {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Suggestions pour vous</h2>
            <p class="text-muted small mb-0">Les derniers produits disponibles au catalogue.</p>
        </div>
        <a href="{{ route('catalogue.index') }}" class="btn btn-light border btn-sm">
            Tout le catalogue <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-3">
        @forelse ($catalogue as $product)
            <div class="col-md-6 col-xl-4">
                <div class="card card-hover product-card">
                    <div class="product-media">
                        <a href="{{ route('catalogue.show', $product) }}">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                        </a>
                        @if ($product->isLowStock())
                            <span class="stock-flag text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Plus que {{ $product->stock }}</span>
                        @else
                            <span class="stock-flag text-success"><i class="bi bi-check2-circle me-1"></i>En stock</span>
                        @endif
                    </div>
                    <div class="product-body">
                        <div class="mb-1">
                            @forelse ($product->categories->take(1) as $category)
                                <span class="badge badge-cat">{{ $category->name }}</span>
                            @empty
                                <span class="badge badge-cat">Sans catégorie</span>
                            @endforelse
                        </div>
                        <a href="{{ route('catalogue.show', $product) }}" class="product-name">{{ $product->name }}</a>
                        <div class="d-flex align-items-center justify-content-between mt-2">
                            <span class="product-price">@money($product->price)</span>
                            <a href="{{ route('catalogue.show', $product) }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-bag-plus me-1"></i> Commander
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="empty-state"><i class="bi bi-box"></i>Aucun produit disponible pour le moment.</div></div>
            </div>
        @endforelse
    </div>
@endsection
