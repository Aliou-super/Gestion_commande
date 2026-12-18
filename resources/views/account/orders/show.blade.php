@extends('layouts.app')

@section('title', 'Commande '.$order->reference)
@section('subtitle', 'Suivi de votre commande · '.$order->order_date->format('d/m/Y'))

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
        <a href="{{ route('my-orders.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Mes commandes
        </a>
        <div class="page-actions">
            <a href="{{ route('orders.invoice', $order) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-text me-1"></i> Facture
            </a>
            @if ($canCancel)
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                    <i class="bi bi-x-circle me-1"></i> Annuler la commande
                </button>
            @endif
        </div>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="alert alert-danger border-0 shadow-sm d-flex gap-2">
            <i class="bi bi-x-octagon-fill fs-5"></i>
            <div>
                <div class="fw-semibold">Commande annulée le {{ $order->cancelled_at?->format('d/m/Y à H:i') }}</div>
                <div class="small mb-0">Motif : {{ $order->cancellation_reason ?: 'non précisé' }}.</div>
            </div>
        </div>
    @endif

    @if ($order->status === \App\Enums\OrderStatus::Pending)
        <div class="alert alert-warning border-0 shadow-sm d-flex gap-2">
            <i class="bi bi-hourglass-split fs-5"></i>
            <div>
                <div class="fw-semibold">En attente de validation</div>
                <div class="small mb-0">Le fournisseur doit confirmer votre commande. Vous pourrez ensuite régler le montant dû.</div>
            </div>
        </div>
    @elseif ($canPay)
        <div class="alert alert-info border-0 shadow-sm d-flex gap-2">
            <i class="bi bi-credit-card fs-5"></i>
            <div>
                <div class="fw-semibold">Paiement en attente</div>
                <div class="small mb-0">Il vous reste <strong>@money($order->remaining_amount)</strong> à régler. Vous pouvez payer tout ou partie ci-dessous.</div>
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
                        Commandée le {{ $order->created_at->format('d/m/Y à H:i') }}
                        @if ($order->expected_delivery_date)
                            · Livraison prévue le {{ $order->expected_delivery_date->format('d/m/Y') }}
                        @endif
                    </div>
                </div>
                <div class="text-end">
                    <div class="small-label">Total de la commande</div>
                    <div class="fs-4 fw-bold mono">@money($order->total)</div>
                </div>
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
                                <th class="text-end">Prix unitaire</th>
                                <th class="text-center">Quantité</th>
                                <th class="text-end">Total ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            @if ($item->product)
                                                <img src="{{ $item->product->imageUrl() }}" alt="" class="thumb">
                                            @endif
                                            <div>
                                                @if ($item->product)
                                                    <a href="{{ route('catalogue.show', $item->product) }}" class="fw-semibold text-dark">{{ $item->product_name }}</a>
                                                @else
                                                    <span class="fw-semibold">{{ $item->product_name }}</span>
                                                @endif
                                                <div class="text-muted small mono">{{ $item->product_reference }}</div>
                                            </div>
                                        </div>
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
                    <span><i class="bi bi-credit-card me-2 text-primary"></i>Mes paiements</span>
                    <span class="small text-muted">Le dû est recalculé à chaque paiement</span>
                </div>
                @if ($order->payments->isEmpty())
                    <div class="empty-state py-4"><i class="bi bi-credit-card"></i>Aucun paiement enregistré pour le moment.</div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Type</th>
                                    <th>Moyen</th>
                                    <th>Date</th>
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
                                        <td class="text-end mono fw-semibold {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-danger' : 'text-success' }}">
                                            {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                                        </td>
                                    </tr>
                                    @if ($payment->notes)
                                        <tr>
                                            <td colspan="5" class="small text-muted border-0 pt-0">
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

            <div class="card">
                <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Suivi de la commande</div>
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
                                    <div class="timeline-time">{{ $history->created_at->format('d/m/Y à H:i') }}</div>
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
                            <span class="text-muted">Déjà payé</span>
                            <span class="mono fw-semibold text-success">@money($order->paid_amount)</span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Reste à payer</span>
                            <span class="mono fw-semibold {{ $order->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                                @money($order->remaining_amount)
                            </span>
                        </div>
                        @if ($order->refunded_amount > 0)
                            <div class="d-flex justify-content-between small mt-1">
                                <span class="text-muted">Remboursé</span>
                                <span class="mono fw-semibold text-warning">−@money($order->refunded_amount)</span>
                            </div>
                        @endif
                    </div>

                    @if ($canPay)
                        <form method="POST" action="{{ route('my-orders.pay', $order) }}">
                            @csrf
                            <div class="small-label mb-2">Payer cette commande</div>
                            <div class="mb-2">
                                <label class="form-label" for="amount">Montant <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="1" min="0.01" max="{{ $order->remaining_amount }}"
                                           name="amount" id="amount"
                                           value="{{ old('amount', number_format((float) $order->remaining_amount, 0, '.', '')) }}"
                                           class="form-control mono @error('amount') is-invalid @enderror" required>
                                    <span class="input-group-text">€</span>
                                </div>
                                @error('amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-2">
                                <label class="form-label" for="method">Moyen de paiement <span class="text-danger">*</span></label>
                                <select name="method" id="method" class="form-select @error('method') is-invalid @enderror" required>
                                    @foreach ($paymentMethods as $value => $label)
                                        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="notes">Note (facultatif)</label>
                                <input type="text" name="notes" id="notes" maxlength="1000" class="form-control"
                                       value="{{ old('notes') }}" placeholder="Référence, remarque…">
                            </div>
                            <button class="btn btn-success w-100">
                                <i class="bi bi-shield-check me-1"></i> Payer maintenant
                            </button>
                        </form>
                        <div class="form-text mt-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Paiement simulé : aucune transaction bancaire réelle n’est effectuée.
                        </div>
                    @else
                        <div class="text-muted small">
                            <i class="bi bi-info-circle me-1"></i>
                            @if ($order->remaining_amount <= 0)
                                Cette commande est entièrement réglée. Merci !
                            @elseif ($order->status === \App\Enums\OrderStatus::Pending)
                                Le paiement sera disponible dès que le fournisseur aura validé la commande.
                            @else
                                Aucun paiement n’est disponible pour ce statut.
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-truck me-2 text-primary"></i>Livraison</div>
                <div class="card-body">
                    <div class="fw-semibold">{{ $order->client->full_name }}</div>
                    <div class="small text-muted mb-2">{{ $order->client->company ?: 'Particulier' }}</div>
                    <div class="small mb-2"><i class="bi bi-telephone me-2 text-muted"></i>{{ $order->client->phone ?: '—' }}</div>
                    <div class="small mb-2"><i class="bi bi-envelope me-2 text-muted"></i>{{ $order->client->email ?: '—' }}</div>
                    <div class="small"><i class="bi bi-geo-alt me-2 text-muted"></i>{{ $order->client->address ?: '—' }}{{ $order->client->city ? ', '.$order->client->city : '' }}</div>
                    <div class="divider"></div>
                    <a href="{{ route('profile.edit') }}" class="small fw-semibold">
                        <i class="bi bi-pencil me-1"></i>Mettre à jour mes coordonnées
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-journal-text me-2 text-primary"></i>Note</div>
                <div class="card-body">
                    <p class="small text-muted mb-0" style="white-space: pre-line;">{{ $order->notes ?: 'Aucune note pour cette commande.' }}</p>
                </div>
            </div>
        </div>
    </div>

    @if ($canCancel)
        <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0">
                    <form method="POST" action="{{ route('my-orders.cancel', $order) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-x-circle me-2 text-danger"></i>Annuler la commande</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted">Cette commande n’a pas encore été validée. Votre annulation est définitive.</p>
                            <div class="mb-3">
                                <label class="form-label" for="reason">Motif de l’annulation <span class="text-danger">*</span></label>
                                <textarea name="reason" id="reason" rows="3" maxlength="1000" class="form-control" required
                                          placeholder="Ex. erreur de saisie, changement d’avis…"></textarea>
                            </div>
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
@endsection
