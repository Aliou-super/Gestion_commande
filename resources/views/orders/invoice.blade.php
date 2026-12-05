@extends('layouts.app')

@section('title', 'Facture '.$order->reference)
@section('subtitle', 'Document imprimable · '.$order->client->full_name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('orders.show', $order) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour à la commande
        </a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Imprimer la facture
        </button>
    </div>

    <div class="invoice-page">
        <div class="invoice-header d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/defaults/logo.svg') }}" alt="Logo" style="width: 54px; height: 54px;">
                <div>
                    <div class="h5 fw-bold mb-0">{{ config('app.name') }}</div>
                    <div class="small text-muted">Vente de produits et suivi des commandes</div>
                    <div class="small text-muted">contact@gestion-commandes.test · +33 1 23 45 67 89</div>
                    <div class="small text-muted">12 rue du Commerce, 75000 Paris</div>
                </div>
            </div>
            <div class="text-end">
                <div class="text-uppercase small-label">Facture</div>
                <div class="h5 fw-bold mono mb-0">{{ $order->reference }}</div>
                <div class="small text-muted">Émise le {{ $order->created_at->format('d/m/Y') }}</div>
                <div class="small text-muted">Commande du {{ $order->order_date->format('d/m/Y') }}</div>
                <div class="mt-1"><x-order-status :status="$order->status" /></div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6">
                <div class="small-label mb-1">Facturé à</div>
                <div class="fw-semibold">{{ $order->client->full_name }}</div>
                @if ($order->client->company)
                    <div>{{ $order->client->company }}</div>
                @endif
                <div class="small text-muted">{{ $order->client->address ?: 'Adresse non renseignée' }}</div>
                @if ($order->client->city)
                    <div class="small text-muted">{{ $order->client->city }}</div>
                @endif
                <div class="small text-muted">{{ $order->client->email ?: '—' }}</div>
                <div class="small text-muted">{{ $order->client->phone ?: '—' }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="small-label mb-1">Informations de paiement</div>
                <div class="small">Statut : <x-payment-status :status="$order->payment_status" /></div>
                <div class="small text-muted mt-1">Net encaissé : <span class="mono">@money($order->paid_amount)</span></div>
                <div class="small text-muted">Reste dû : <span class="mono">@money($order->remaining_amount)</span></div>
                @if ($order->refunded_amount > 0)
                    <div class="small text-muted">Remboursé : <span class="mono">@money($order->refunded_amount)</span></div>
                @endif
                <div class="small text-muted mt-1">Établie par : {{ $order->user?->name ?? 'Système' }}</div>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Désignation</th>
                        <th>Référence</th>
                        <th class="text-end">P.U. HT</th>
                        <th class="text-center">Qté</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td class="mono small">{{ $item->product_reference }}</td>
                            <td class="text-end mono">@money($item->unit_price)</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end mono fw-semibold">@money($item->line_total)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end">
            <div class="col-sm-6 col-lg-5">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Sous-total</span>
                    <span class="mono">@money($order->subtotal)</span>
                </div>
                @if ((float) $order->discount > 0)
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Remise</span>
                        <span class="mono text-danger">−@money($order->discount)</span>
                    </div>
                @endif
                @if ((float) $order->tax > 0)
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Taxe / frais</span>
                        <span class="mono">@money($order->tax)</span>
                    </div>
                @endif
                <div class="divider my-2"></div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total à payer</span>
                    <span class="h5 fw-bold mono mb-0">@money($order->total)</span>
                </div>
                <div class="d-flex justify-content-between py-1 mt-2">
                    <span class="text-muted">Net encaissé</span>
                    <span class="mono text-success">@money($order->paid_amount)</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-top">
                    <span class="fw-semibold">Solde restant</span>
                    <span class="mono fw-bold {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                        @money($order->remaining_amount)
                    </span>
                </div>
            </div>
        </div>

        @if ($order->payments->isNotEmpty())
            <div class="mt-4">
                <div class="small-label mb-2">Historique des règlements</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Référence</th><th>Type</th><th>Moyen</th><th>Date</th><th class="text-end">Montant</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($order->payments as $payment)
                                <tr>
                                    <td class="mono small">{{ $payment->reference }}</td>
                                    <td class="small">{{ $payment->type->label() }}</td>
                                    <td class="small">{{ $payment->method->label() }}</td>
                                    <td class="small">{{ $payment->paid_at->format('d/m/Y') }}</td>
                                    <td class="text-end mono small {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-danger' : 'text-success' }}">
                                        {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($order->notes)
            <div class="mt-4">
                <div class="small-label mb-1">Notes</div>
                <p class="small text-muted mb-0" style="white-space: pre-line;">{{ $order->notes }}</p>
            </div>
        @endif

        <div class="divider mt-4"></div>
        <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span>TVA non applicable — régime de démonstration pédagogique.</span>
            <span>Document généré le {{ now()->format('d/m/Y à H:i') }}</span>
        </div>
    </div>
@endsection
