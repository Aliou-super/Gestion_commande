@extends('layouts.app')

@section('title', 'Mes commandes')
@section('subtitle', 'Suivez vos achats, leurs statuts et vos paiements')

@section('content')
    <div class="hero-mini mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2>Mes commandes</h2>
                <p>Retrouvez ici toutes vos commandes, de la validation à la livraison.</p>
            </div>
            <a href="{{ route('catalogue.index') }}" class="btn btn-light btn-sm">
                <i class="bi bi-bag-plus me-1"></i> Nouvelle commande
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body py-3">
                <div class="stat-label">Commandes</div>
                <div class="stat-value">{{ $stats['total'] }}</div>
                <div class="stat-foot">{{ $stats['pending'] }} en attente · {{ $stats['active'] }} en cours</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Total payé</div>
                <div class="stat-value">@money($stats['paid'])</div>
                <div class="stat-foot">{{ $stats['delivered'] }} commande(s) livrée(s)</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">Reste à payer</div>
                <div class="stat-value">@money($stats['outstanding'])</div>
                <div class="stat-foot">sur les commandes en cours</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-info h-100"><div class="card-body py-3">
                <div class="stat-label">Mes paiements</div>
                <div class="stat-value"><a href="{{ route('my-payments.index') }}" class="text-dark">Voir</a></div>
                <div class="stat-foot">historique des encaissements</div>
            </div></div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('my-orders.index') }}" class="category-chip {{ ! $status ? 'active' : '' }}">Toutes</a>
        @foreach ($statuses as $case)
            <a href="{{ route('my-orders.index', ['status' => $case->value]) }}"
               class="category-chip {{ $status === $case->value ? 'active' : '' }}">
                {{ $case->label() }}
            </a>
        @endforeach
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Commande</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Paiement</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Payé</th>
                        <th class="text-end">Reste</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('my-orders.show', $order) }}" class="fw-semibold mono">{{ $order->reference }}</a>
                                <div class="text-muted small">{{ $order->items->sum('quantity') }} article(s)</div>
                            </td>
                            <td class="text-muted small">{{ $order->order_date->format('d/m/Y') }}</td>
                            <td><x-order-status :status="$order->status" /></td>
                            <td><x-payment-status :status="$order->payment_status" /></td>
                            <td class="text-end fw-semibold mono">@money($order->total)</td>
                            <td class="text-end mono text-success">@money($order->paid_amount)</td>
                            <td class="text-end mono {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                @money($order->remaining_amount)
                            </td>
                            <td class="text-end">
                                <a href="{{ route('my-orders.show', $order) }}" class="btn btn-sm btn-light border">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-bag"></i>
                                    Aucune commande pour le moment.
                                    <div class="mt-3">
                                        <a href="{{ route('catalogue.index') }}" class="btn btn-primary">Découvrir le catalogue</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-body border-top">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
