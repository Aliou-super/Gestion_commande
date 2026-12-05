@extends('layouts.app')

@section('title', $client->full_name)
@section('subtitle', 'Fiche client · '.$client->code)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('clients.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i> Retour</a>
        @admin
            <div class="page-actions">
                <a href="{{ route('orders.create', ['client_id' => $client->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i> Nouvelle commande</a>
                <a href="{{ route('clients.edit', $client) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i> Modifier</a>
                <form method="POST" action="{{ route('clients.destroy', $client) }}" data-confirm="Supprimer ce client ? Il sera archivé.">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Supprimer</button>
                </form>
            </div>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ $client->imageUrl() }}" alt="" class="avatar avatar-lg">
                        <div>
                            <h1 class="h5 fw-bold mb-1">{{ $client->full_name }}</h1>
                            <div class="text-muted small">{{ $client->company ?: 'Particulier' }}</div>
                            <div class="mt-1">
                                @if ($client->is_active)
                                    <span class="badge bg-success bg-opacity-10 text-success">Actif</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactif</span>
                                @endif
                                <span class="badge badge-cat">{{ $client->code }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="divider"></div>
                    <div class="small mb-2"><i class="bi bi-telephone me-2 text-muted"></i>{{ $client->phone }}</div>
                    <div class="small mb-2"><i class="bi bi-envelope me-2 text-muted"></i>{{ $client->email ?: '—' }}</div>
                    <div class="small mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i>{{ $client->address ?: '—' }}{{ $client->city ? ', '.$client->city : '' }}</div>
                    <div class="small"><i class="bi bi-calendar3 me-2 text-muted"></i>Client depuis le {{ $client->created_at->format('d/m/Y') }}</div>
                    @if ($client->notes)
                        <div class="divider"></div>
                        <div class="small-label mb-1">Notes</div>
                        <p class="small text-muted mb-0">{{ $client->notes }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="row g-3">
                <div class="col-md-4"><div class="card stat-card h-100"><div class="card-body">
                    <div class="stat-label">Commandes</div><div class="stat-value">{{ $stats['orders_count'] }}</div><div class="stat-foot">au total</div>
                </div></div></div>
                <div class="col-md-4"><div class="card stat-card tone-success h-100"><div class="card-body">
                    <div class="stat-label">Total encaissé</div><div class="stat-value">@money($stats['total_spent'])</div><div class="stat-foot">net</div>
                </div></div></div>
                <div class="col-md-4"><div class="card stat-card tone-warning h-100"><div class="card-body">
                    <div class="stat-label">Reste à payer</div><div class="stat-value">@money($stats['outstanding'])</div><div class="stat-foot">commandes actives</div>
                </div></div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="bi bi-receipt me-2 text-primary"></i>Historique des commandes</div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Référence</th><th>Date</th><th>Statut</th><th>Paiement</th><th class="text-end">Total</th><th class="text-end">Reste</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold mono">{{ $order->reference }}</a></td>
                            <td class="small text-muted">{{ $order->order_date->format('d/m/Y') }}</td>
                            <td><x-order-status :status="$order->status" /></td>
                            <td><x-payment-status :status="$order->payment_status" /></td>
                            <td class="text-end mono fw-semibold">@money($order->total)</td>
                            <td class="text-end mono {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">@money($order->remaining_amount)</td>
                            <td class="text-end"><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-receipt"></i>Ce client n’a encore aucune commande.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-body border-top">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
