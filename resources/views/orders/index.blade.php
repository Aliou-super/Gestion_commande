@extends('layouts.app')

@section('title', 'Commandes')
@section('subtitle', 'Suivi commercial, statuts et encaissements')

@section('content')
    @php
        $totalOrders = array_sum($statusCounts);
        $pendingCount = $statusCounts[\App\Enums\OrderStatus::Pending->value] ?? 0;
        $inProgressCount = ($statusCounts[\App\Enums\OrderStatus::Confirmed->value] ?? 0)
            + ($statusCounts[\App\Enums\OrderStatus::Preparing->value] ?? 0)
            + ($statusCounts[\App\Enums\OrderStatus::Shipped->value] ?? 0);
        $deliveredCount = $statusCounts[\App\Enums\OrderStatus::Delivered->value] ?? 0;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Toutes les commandes</h2>
            <p class="text-muted small mb-0">Filtrez par statut, paiement, client ou période.</p>
        </div>
        @admin
            <a href="{{ route('orders.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nouvelle commande
            </a>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100"><div class="card-body py-3">
                <div class="stat-label">Commandes</div>
                <div class="stat-value">{{ number_format($totalOrders, 0, ',', ' ') }}</div>
                <div class="stat-foot">toutes périodes</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">En attente</div>
                <div class="stat-value">{{ $pendingCount }}</div>
                <div class="stat-foot"><a href="{{ route('orders.index', ['status' => 'pending']) }}">à valider</a></div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-info h-100"><div class="card-body py-3">
                <div class="stat-label">En cours</div>
                <div class="stat-value">{{ $inProgressCount }}</div>
                <div class="stat-foot">confirmées, préparées, expédiées</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Livrées</div>
                <div class="stat-value">{{ $deliveredCount }}</div>
                <div class="stat-foot">historique conservé</div>
            </div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('orders.index') }}" class="filter-bar mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-lg-3">
                <label class="form-label">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Référence, client…">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($statuses as $orderStatus)
                        <option value="{{ $orderStatus->value }}" @selected($status === $orderStatus->value)>{{ $orderStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Paiement</label>
                <select name="payment_status" class="form-select">
                    <option value="">Tous</option>
                    @foreach (\App\Enums\PaymentStatus::cases() as $paymentStatusOption)
                        <option value="{{ $paymentStatusOption->value }}" @selected($paymentStatus === $paymentStatusOption->value)>
                            {{ $paymentStatusOption->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Client</label>
                <select name="client_id" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected($clientId === $client->id)>{{ $client->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-lg-1">
                <label class="form-label">Du</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
            </div>
            <div class="col-3 col-lg-1">
                <label class="form-label">Au</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
            </div>
            <div class="col-lg-1 d-flex gap-1">
                <button class="btn btn-primary flex-grow-1" title="Filtrer"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('orders.index') }}" class="btn btn-light border" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Paiement</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Payé</th>
                        <th class="text-end">Reste</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('orders.show', $order) }}" class="fw-semibold mono d-block">{{ $order->reference }}</a>
                                <span class="text-muted small">{{ $order->user?->name ?? 'Système' }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold small">{{ $order->client->full_name }}</div>
                                @if ($order->client->company)
                                    <div class="text-muted small">{{ $order->client->company }}</div>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $order->order_date->format('d/m/Y') }}</td>
                            <td><x-order-status :status="$order->status" /></td>
                            <td><x-payment-status :status="$order->payment_status" /></td>
                            <td class="text-end mono fw-semibold">@money($order->total)</td>
                            <td class="text-end mono text-success">@money($order->paid_amount)</td>
                            <td class="text-end mono {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                @money($order->remaining_amount)
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border" title="Voir"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-light border" title="Facture"><i class="bi bi-file-earmark-text"></i></a>
                                    @admin
                                        @if ($order->status === \App\Enums\OrderStatus::Pending)
                                            <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-light border" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        @endif
                                    @endadmin
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="empty-state"><i class="bi bi-receipt"></i>Aucune commande ne correspond à votre recherche.</div>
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
