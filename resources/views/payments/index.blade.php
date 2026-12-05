@extends('layouts.app')

@section('title', 'Paiements')
@section('subtitle', 'Encaissements et remboursements')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Journal des paiements</h2>
            <p class="text-muted small mb-0">Tous les encaissements et remboursements sont immuables et conservés.</p>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-receipt me-1"></i> Voir les commandes
        </a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Encaissements</div>
                <div class="stat-value">@money($stats['payments'])</div>
                <div class="stat-foot">total des règlements</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">Remboursements</div>
                <div class="stat-value">@money($stats['refunds'])</div>
                <div class="stat-foot">avoirs et retours</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card tone-info h-100"><div class="card-body py-3">
                <div class="stat-label">Encaissement net</div>
                <div class="stat-value">@money($stats['net'])</div>
                <div class="stat-foot">encaissements − remboursements</div>
            </div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('payments.index') }}" class="filter-bar mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-lg-3">
                <label class="form-label">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Commande, client…">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    @foreach (\App\Enums\PaymentType::cases() as $typeOption)
                        <option value="{{ $typeOption->value }}" @selected($type === $typeOption->value)>{{ $typeOption->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Moyen</label>
                <select name="method" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($methods as $value => $label)
                        <option value="{{ $value }}" @selected($method === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Du</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Au</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
            </div>
            <div class="col-lg-1 d-flex gap-1">
                <button class="btn btn-primary flex-grow-1" title="Filtrer"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('payments.index') }}" class="btn btn-light border" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Moyen</th>
                        <th>Date</th>
                        <th>Auteur</th>
                        <th class="text-end">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="mono small">{{ $payment->reference }}</td>
                            <td>
                                <a href="{{ route('orders.show', $payment->order) }}" class="fw-semibold mono small">{{ $payment->order->reference }}</a>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $payment->order->client->full_name }}</div>
                                @if ($payment->order->client->company)
                                    <div class="text-muted small">{{ $payment->order->client->company }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $payment->type->badge() }} bg-opacity-10 text-{{ $payment->type->badge() }}">
                                    <i class="bi {{ $payment->type === \App\Enums\PaymentType::Payment ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }} me-1"></i>
                                    {{ $payment->type->label() }}
                                </span>
                            </td>
                            <td class="small">{{ $payment->method->label() }}</td>
                            <td class="small text-muted">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td class="small text-muted">{{ $payment->user?->name ?? 'Système' }}</td>
                            <td class="text-end mono fw-semibold {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-danger' : 'text-success' }}">
                                {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                            </td>
                        </tr>
                        @if ($payment->notes)
                            <tr>
                                <td colspan="8" class="small text-muted border-0 pt-0">
                                    <i class="bi bi-chat-left-text me-1"></i>{{ $payment->notes }}
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8"><div class="empty-state"><i class="bi bi-credit-card"></i>Aucun paiement ne correspond à votre recherche.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-body border-top">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
