@extends('layouts.app')

@section('title', 'Commande '.$order->reference)
@section('subtitle', $order->client->full_name.' · '.$order->order_date->format('d/m/Y'))

@section('content')
    @php
        $steps = [
            \App\Enums\OrderStatus::Pending,
            \App\Enums\OrderStatus::Confirmed,
            \App\Enums\OrderStatus::Preparing,
            \App\Enums\OrderStatus::Shipped,
            \App\Enums\OrderStatus::Delivered,
        ];
        $currentStep = array_search($order->status, $steps, true);
        $paidRatio = (float) $order->total > 0
            ? min(100, round(((float) $order->paid_amount / (float) $order->total) * 100))
            : 0;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('orders.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour aux commandes
        </a>
        <div class="page-actions">
            <a href="{{ route('orders.invoice', $order) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-text me-1"></i> Facture
            </a>
            @admin
                @if ($canEdit)
                    <a href="{{ route('orders.edit', $order) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-pencil me-1"></i> Modifier
                    </a>
                @endif
            @endadmin
        </div>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="alert alert-danger border-0 shadow-sm d-flex gap-2">
            <i class="bi bi-x-octagon-fill fs-5"></i>
            <div>
                <div class="fw-semibold">Commande annulée le {{ $order->cancelled_at?->format('d/m/Y à H:i') }}</div>
                <div class="small mb-0">Motif : {{ $order->cancellation_reason ?: 'non précisé' }}. L’historique, les paiements et les mouvements de stock sont conservés.</div>
            </div>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h4 fw-bold mb-0 mono">{{ $order->reference }}</h1>
                        <x-order-status :status="$order->status" />
                        <x-payment-status :status="$order->payment_status" />
                    </div>
                    <div class="text-muted small">
                        Créée le {{ $order->created_at->format('d/m/Y à H:i') }} par {{ $order->user?->name ?? 'un utilisateur supprimé' }}
                        @if ($order->expected_delivery_date)
                            · Livraison prévue le {{ $order->expected_delivery_date->format('d/m/Y') }}
                        @endif
                    </div>
                </div>

                @admin
                    <div class="page-actions">
                        @if ($order->status === \App\Enums\OrderStatus::Pending)
                            <form method="POST" action="{{ route('orders.confirm', $order) }}"
                                  data-confirm="Valider la commande {{ $order->reference }} ? Le stock sera réservé.">
                                @csrf
                                <button class="btn btn-success btn-sm">
                                    <i class="bi bi-check2-circle me-1"></i> Valider & réserver le stock
                                </button>
                            </form>
                        @endif

                        @if ($nextStatus)
                            <form method="POST" action="{{ route('orders.advance', $order) }}"
                                  data-confirm="Faire passer la commande au statut « {{ $nextStatus->label() }} » ?">
                                @csrf
                                <button class="btn btn-primary btn-sm">
                                    <i class="bi {{ $nextStatus->icon() }} me-1"></i> Passer à « {{ $nextStatus->label() }} »
                                </button>
                            </form>
                        @endif

                        @if ($canCancel)
                            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                                <i class="bi bi-x-circle me-1"></i> Annuler
                            </button>
                        @endif

                        @if ($order->status === \App\Enums\OrderStatus::Pending)
                            <form method="POST" action="{{ route('orders.destroy', $order) }}"
                                  data-confirm="Supprimer définitivement cette commande en attente ?">
                                @csrf @method('DELETE')
                                <button class="btn btn-light border text-danger btn-sm" title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                @endadmin
            </div>

            @if (in_array($order->status, $steps, true))
                <div class="order-stepper mt-4">
                    @foreach ($steps as $index => $step)
                        <div class="order-step {{ $currentStep !== false && $index <= $currentStep ? 'done' : '' }} {{ $currentStep === $index ? 'current' : '' }}">
                            <span class="dot"><i class="bi {{ $step->icon() }}"></i></span>
                            <span class="label">{{ $step->label() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-2 text-primary"></i>Détail des produits</span>
                    <span class="badge badge-cat">{{ $order->items->count() }} ligne(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th class="text-end">Prix unitaire figé</th>
                                <th class="text-center">Quantité</th>
                                <th class="text-end">Total ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        @if ($item->product)
                                            <a href="{{ route('products.show', $item->product) }}" class="fw-semibold text-dark">{{ $item->product_name }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $item->product_name }}</span>
                                        @endif
                                        <div class="text-muted small mono">{{ $item->product_reference }}</div>
                                    </td>
                                    <td class="text-end mono">@money($item->unit_price)</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end mono fw-semibold">@money($item->line_total)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end text-muted">Sous-total</td>
                                <td class="text-end mono">@money($order->subtotal)</td>
                            </tr>
                            @if ((float) $order->discount > 0)
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Remise</td>
                                    <td class="text-end mono text-danger">−@money($order->discount)</td>
                                </tr>
                            @endif
                            @if ((float) $order->tax > 0)
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Taxe / frais</td>
                                    <td class="text-end mono">@money($order->tax)</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3" class="text-end fw-semibold">Total</td>
                                <td class="text-end mono fw-bold fs-6">@money($order->total)</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-credit-card me-2 text-primary"></i>Paiements et remboursements</span>
                    <span class="small text-muted">Le dû est calculé en temps réel</span>
                </div>
                @if ($order->payments->isEmpty())
                    <div class="empty-state py-4"><i class="bi bi-credit-card"></i>Aucun paiement enregistré.</div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Type</th>
                                    <th>Moyen</th>
                                    <th>Date</th>
                                    <th>Auteur</th>
                                    <th class="text-end">Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->payments as $payment)
                                    <tr>
                                        <td class="mono small">{{ $payment->reference }}</td>
                                        <td>
                                            <span class="badge bg-{{ $payment->type->badge() }} bg-opacity-10 text-{{ $payment->type->badge() }}">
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
                                            <td colspan="6" class="small text-muted border-0 pt-0">
                                                <i class="bi bi-chat-left-text me-1"></i>{{ $payment->notes }}
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Historique des statuts</div>
                        <div class="card-body">
                            @if ($order->statusHistories->isEmpty())
                                <div class="empty-state py-3"><i class="bi bi-clock-history"></i>Aucun changement enregistré.</div>
                            @else
                                <ul class="timeline mb-0">
                                    @foreach ($order->statusHistories->reverse() as $history)
                                        <li>
                                            <div class="fw-semibold small">
                                                @if ($history->from_status)
                                                    {{ \App\Enums\OrderStatus::from($history->from_status)->label() }} →
                                                @endif
                                                {{ \App\Enums\OrderStatus::from($history->to_status)->label() }}
                                            </div>
                                            <div class="timeline-time">
                                                {{ $history->created_at->format('d/m/Y à H:i') }} · {{ $history->user?->name ?? 'Système' }}
                                            </div>
                                            @if ($history->comment)
                                                <div class="text-muted small mt-1">{{ $history->comment }}</div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Mouvements de stock liés</div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr><th>Date</th><th>Produit</th><th class="text-center">Qté</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($order->stockMovements as $movement)
                                        <tr>
                                            <td class="small text-muted">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                            <td class="small">{{ $movement->product?->name ?? 'Produit supprimé' }}</td>
                                            <td class="text-center fw-semibold {{ $movement->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted small py-3">Aucun mouvement de stock.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-wallet2 me-2 text-primary"></i>Résumé financier</div>
                <div class="card-body">
                    <div class="payment-summary mb-3">
                        <div class="small-label">Total de la commande</div>
                        <div class="amount mono mb-2">@money($order->total)</div>
                        <div class="progress mb-3">
                            <div class="progress-bar" style="width: {{ $paidRatio }}%;"></div>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Net encaissé</span>
                            <span class="mono fw-semibold text-success">@money($order->paid_amount)</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Reste à payer</span>
                            <span class="mono fw-semibold {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                                @money($order->remaining_amount)
                            </span>
                        </div>
                        @if ($order->refunded_amount > 0)
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Remboursé</span>
                                <span class="mono fw-semibold text-warning">−@money($order->refunded_amount)</span>
                            </div>
                        @endif
                    </div>

                    @admin
                        @if ($canPay)
                            <form method="POST" action="{{ route('orders.payments.store', $order) }}">
                                @csrf
                                <div class="small-label mb-2">Encaisser un paiement</div>
                                <div class="mb-2">
                                    <label class="form-label">Montant <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0.01" max="{{ $order->remaining_amount }}"
                                               name="amount" value="{{ old('amount', number_format($order->remaining_amount, 2, '.', '')) }}"
                                               class="form-control mono" required>
                                        <span class="input-group-text">€</span>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Moyen de paiement <span class="text-danger">*</span></label>
                                    <select name="method" class="form-select" required>
                                        @foreach ($paymentMethods as $value => $label)
                                            <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Date</label>
                                    <input type="datetime-local" name="paid_at" class="form-control"
                                           value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Note</label>
                                    <input type="text" name="notes" maxlength="1000" class="form-control" placeholder="Référence, remarque…">
                                </div>
                                <button class="btn btn-success w-100">
                                    <i class="bi bi-check2 me-1"></i> Enregistrer le paiement
                                </button>
                            </form>
                        @endif

                        @if ($canRefund)
                            <div class="{{ $canPay ? 'divider' : '' }}"></div>
                            <form method="POST" action="{{ route('orders.refund', $order) }}"
                                  data-confirm="Confirmer le remboursement ? Il sera enregistré dans l’historique.">
                                @csrf
                                <div class="small-label mb-2">Rembourser le client</div>
                                <div class="mb-2">
                                    <label class="form-label">Montant <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0.01" max="{{ $order->paid_amount }}"
                                               name="amount" value="{{ old('amount', number_format($order->paid_amount, 2, '.', '')) }}"
                                               class="form-control mono" required>
                                        <span class="input-group-text">€</span>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Moyen <span class="text-danger">*</span></label>
                                    <select name="method" class="form-select" required>
                                        @foreach ($paymentMethods as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Motif</label>
                                    <input type="text" name="notes" maxlength="1000" class="form-control" placeholder="Retour, geste commercial…">
                                </div>
                                <button class="btn btn-outline-warning w-100 text-dark">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Enregistrer le remboursement
                                </button>
                            </form>
                        @endif

                        @unless ($canPay || $canRefund)
                            <div class="text-muted small">
                                <i class="bi bi-info-circle me-1"></i>
                                Aucune opération de paiement n’est disponible pour ce statut.
                            </div>
                        @endunless
                    @endadmin
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>Client</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="{{ $order->client->imageUrl() }}" alt="" class="avatar avatar-md">
                        <div>
                            <a href="{{ route('clients.show', $order->client) }}" class="fw-semibold d-block text-dark">{{ $order->client->full_name }}</a>
                            <span class="text-muted small">{{ $order->client->company ?: 'Particulier' }}</span>
                        </div>
                    </div>
                    <div class="small mb-2"><i class="bi bi-telephone me-2 text-muted"></i>{{ $order->client->phone ?: '—' }}</div>
                    <div class="small mb-2"><i class="bi bi-envelope me-2 text-muted"></i>{{ $order->client->email ?: '—' }}</div>
                    <div class="small"><i class="bi bi-geo-alt me-2 text-muted"></i>{{ $order->client->address ?: '—' }}{{ $order->client->city ? ', '.$order->client->city : '' }}</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-journal-text me-2 text-primary"></i>Notes</div>
                <div class="card-body">
                    <p class="small text-muted mb-0" style="white-space: pre-line;">{{ $order->notes ?: 'Aucune note pour cette commande.' }}</p>
                </div>
            </div>
        </div>
    </div>

    @admin
        @if ($canCancel)
            <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0">
                        <form method="POST" action="{{ route('orders.cancel', $order) }}">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-x-circle me-2 text-danger"></i>Annuler la commande</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted">
                                    L’annulation conserve l’historique et les paiements. Le stock réservé sera restitué
                                    avec un mouvement de retour.
                                </p>
                                <div class="mb-3">
                                    <label class="form-label">Motif de l’annulation <span class="text-danger">*</span></label>
                                    <textarea name="reason" rows="3" maxlength="1000" class="form-control" required
                                              placeholder="Ex. rupture de stock, demande du client…"></textarea>
                                </div>
                                @if ((float) $order->paid_amount > 0)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="refund_paid" value="1" id="refundPaid" checked>
                                        <label class="form-check-label" for="refundPaid">
                                            Rembourser les <strong>@money($order->paid_amount)</strong> déjà encaissés
                                        </label>
                                    </div>
                                    <div>
                                        <label class="form-label">Moyen de remboursement</label>
                                        <select name="refund_method" class="form-select">
                                            @foreach ($paymentMethods as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Fermer</button>
                                <button type="submit" class="btn btn-danger">
                                    <i class="bi bi-x-circle me-1"></i> Confirmer l’annulation
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endadmin
@endsection
