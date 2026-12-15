@extends('layouts.app')

@section('title', 'Mes paiements')
@section('subtitle', 'Historique de vos encaissements et remboursements')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Mes paiements</h2>
            <p class="text-muted small mb-0">Toutes les opérations liées à vos commandes.</p>
        </div>
        <a href="{{ route('my-orders.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-bag-check me-1"></i> Mes commandes
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card stat-card tone-success h-100"><div class="card-body py-3">
                <div class="stat-label">Total encaissé</div>
                <div class="stat-value">@money($stats['payments'])</div>
                <div class="stat-foot">paiements validés</div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card stat-card tone-warning h-100"><div class="card-body py-3">
                <div class="stat-label">Total remboursé</div>
                <div class="stat-value">@money($stats['refunds'])</div>
                <div class="stat-foot">retours et gestes commerciaux</div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card stat-card tone-info h-100"><div class="card-body py-3">
                <div class="stat-label">Net réglé</div>
                <div class="stat-value">@money($stats['net'])</div>
                <div class="stat-foot">encaissements − remboursements</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-credit-card me-2 text-primary"></i>Opérations</span>
            <span class="badge badge-cat">{{ $payments->total() }} opération(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Commande</th>
                        <th>Type</th>
                        <th>Moyen</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th class="text-end">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="mono small">{{ $payment->reference }}</td>
                            <td>
                                @if ($payment->order)
                                    <a href="{{ route('my-orders.show', $payment->order) }}" class="fw-semibold mono">{{ $payment->order->reference }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $payment->type->badge() }} bg-opacity-10 text-{{ $payment->type->badge() }}">
                                    {{ $payment->type->label() }}
                                </span>
                            </td>
                            <td class="small">{{ $payment->method->label() }}</td>
                            <td><span class="badge bg-{{ $payment->status->badge() }} bg-opacity-10 text-{{ $payment->status->badge() }}">{{ $payment->status->label() }}</span></td>
                            <td class="small text-muted">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end mono fw-semibold {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-warning' : 'text-success' }}">
                                {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                            </td>
                        </tr>
                        @if ($payment->notes)
                            <tr>
                                <td colspan="7" class="small text-muted border-0 pt-0">
                                    <i class="bi bi-chat-left-text me-1"></i>{{ $payment->notes }}
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="bi bi-credit-card"></i>
                                    Vous n’avez encore effectué aucun paiement.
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
        @if ($payments->hasPages())
            <div class="card-body border-top">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
