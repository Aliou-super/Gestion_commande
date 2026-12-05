@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('subtitle', 'Vue d’ensemble de l’activité commerciale')

@section('content')
    <div class="hero-mini mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2>Bonjour {{ auth()->user()->name }} 👋</h2>
                <p>Voici l’état de votre activité commerciale au {{ now()->format('d/m/Y') }}.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @admin
                    <a href="{{ route('orders.create') }}" class="btn btn-light btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Nouvelle commande
                    </a>
                    <a href="{{ route('stock.create') }}" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-down me-1"></i> Mouvement de stock
                    </a>
                @endadmin
                <a href="{{ route('orders.index') }}" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-list-ul me-1"></i> Toutes les commandes
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <span class="badge bg-success bg-opacity-10 text-success">Net</span>
                    </div>
                    <div class="stat-value">@money($stats['revenue'])</div>
                    <div class="stat-label">Chiffre d’affaires encaissé</div>
                    <div class="stat-foot mt-2"><i class="bi bi-calendar-day me-1"></i>Aujourd’hui : @money($stats['today_revenue'])</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="stat-icon"><i class="bi bi-receipt"></i></div>
                        <span class="badge bg-warning bg-opacity-10 text-warning">{{ $stats['pending_orders'] }} en attente</span>
                    </div>
                    <div class="stat-value">{{ number_format($stats['orders_count'], 0, ',', ' ') }}</div>
                    <div class="stat-label">Commandes enregistrées</div>
                    <div class="stat-foot mt-2"><i class="bi bi-activity me-1"></i>{{ $stats['active_orders'] }} commandes actives</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-info h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="stat-icon"><i class="bi bi-people"></i></div>
                        <span class="badge bg-info bg-opacity-10 text-info">{{ $stats['delivered_orders'] }} livrées</span>
                    </div>
                    <div class="stat-value">{{ number_format($stats['clients_count'], 0, ',', ' ') }}</div>
                    <div class="stat-label">Clients au fichier</div>
                    <div class="stat-foot mt-2"><i class="bi bi-box-seam me-1"></i>{{ $stats['products_count'] }} produits au catalogue</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card tone-warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <span class="badge bg-danger bg-opacity-10 text-danger">{{ $stats['low_stock_count'] + $stats['out_of_stock_count'] }} alertes</span>
                    </div>
                    <div class="stat-value">@money($stats['outstanding'])</div>
                    <div class="stat-label">Reste à encaisser</div>
                    <div class="stat-foot mt-2"><i class="bi bi-exclamation-triangle me-1"></i>{{ $stats['out_of_stock_count'] }} produit(s) en rupture</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Évolution des ventes</span>
                    <span class="text-muted small">6 derniers mois</span>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" height="118"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Répartition des commandes</div>
                <div class="card-body">
                    <canvas id="statusChart" height="190"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history me-2 text-primary"></i>Dernières commandes</span>
                    <a href="{{ route('orders.index') }}" class="small fw-semibold">Voir tout <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Payé</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('orders.show', $order) }}" class="fw-semibold mono">{{ $order->reference }}</a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small">{{ $order->client->full_name }}</div>
                                        @if ($order->client->company)
                                            <div class="text-muted small">{{ $order->client->company }}</div>
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ $order->order_date->format('d/m/Y') }}</td>
                                    <td><x-order-status :status="$order->status" /></td>
                                    <td class="text-end fw-semibold mono">@money($order->total)</td>
                                    <td class="text-end mono {{ (float) $order->paid_amount >= (float) $order->total ? 'text-success' : 'text-muted' }}">
                                        @money($order->paid_amount)
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i>Aucune commande enregistrée.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Stock à surveiller</span>
                    <a href="{{ route('products.index', ['stock' => 'low']) }}" class="small fw-semibold">Voir tout</a>
                </div>
                <div class="card-body">
                    @forelse ($lowStock as $product)
                        <div class="d-flex align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <img src="{{ $product->imageUrl() }}" class="thumb" alt="{{ $product->name }}">
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('products.show', $product) }}" class="fw-semibold small d-block text-truncate">{{ $product->name }}</a>
                                <span class="text-muted small">{{ $product->reference }}</span>
                            </div>
                            <span class="badge {{ $product->stock === 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                {{ $product->stock }} en stock
                            </span>
                        </div>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-check2-circle"></i>Aucune alerte de stock.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-trophy me-2 text-primary"></i>Meilleures ventes</div>
                <div class="card-body">
                    @forelse ($topProducts as $index => $product)
                        <div class="d-flex align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <span class="badge {{ $index === 0 ? 'bg-warning text-dark' : 'bg-light text-muted' }} rounded-pill">{{ $index + 1 }}</span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small">{{ $product->product_name }}</div>
                                <div class="text-muted small">{{ number_format($product->quantity, 0, ',', ' ') }} unité(s) vendue(s)</div>
                            </div>
                            <span class="small fw-semibold mono">@money($product->revenue)</span>
                        </div>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-bar-chart"></i>Pas encore de ventes.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-person-heart me-2 text-primary"></i>Meilleurs clients</div>
                <div class="card-body">
                    @forelse ($topClients as $client)
                        <div class="d-flex align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <div class="avatar avatar-sm bg-primary bg-opacity-10 text-primary d-grid place-items-center fw-bold">
                                {{ strtoupper(substr($client->first_name, 0, 1).substr($client->last_name, 0, 1)) }}
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small">{{ $client->first_name }} {{ $client->last_name }}</div>
                                <div class="text-muted small">{{ $client->orders_count }} commande(s)</div>
                            </div>
                            <span class="small fw-semibold mono">@money($client->revenue)</span>
                        </div>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-people"></i>Aucun client.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-credit-card me-2 text-primary"></i>Derniers paiements</span>
                    <a href="{{ route('payments.index') }}" class="small fw-semibold">Voir tout</a>
                </div>
                <div class="card-body">
                    @forelse ($latestPayments as $payment)
                        <div class="d-flex align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <span class="badge bg-{{ $payment->type->badge() }} bg-opacity-10 text-{{ $payment->type->badge() }}">
                                <i class="bi {{ $payment->type === \App\Enums\PaymentType::Payment ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i>
                            </span>
                            <div class="flex-grow-1">
                                <a href="{{ route('orders.show', $payment->order) }}" class="fw-semibold small d-block mono">{{ $payment->order->reference }}</a>
                                <div class="text-muted small">{{ $payment->order->client->full_name }} · {{ $payment->method->label() }}</div>
                            </div>
                            <span class="small fw-semibold mono {{ $payment->type === \App\Enums\PaymentType::Refund ? 'text-danger' : 'text-success' }}">
                                {{ $payment->type === \App\Enums\PaymentType::Refund ? '−' : '+' }}@money($payment->amount)
                            </span>
                        </div>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-credit-card"></i>Aucun paiement.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const monthly = @json($monthly);
            const breakdown = @json($statusBreakdown);
            const statusLabelsMap = @json(collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]));

            const salesCanvas = document.getElementById('salesChart');
            if (salesCanvas && window.Chart) {
                new Chart(salesCanvas, {
                    data: {
                        labels: monthly.labels,
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Chiffre d’affaires net (€)',
                                data: monthly.revenue,
                                backgroundColor: 'rgba(79, 70, 229, .82)',
                                borderRadius: 7,
                                maxBarThickness: 38,
                                yAxisID: 'y',
                            },
                            {
                                type: 'line',
                                label: 'Nombre de commandes',
                                data: monthly.orders,
                                borderColor: '#0ea5e9',
                                backgroundColor: '#0ea5e9',
                                tension: .35,
                                pointRadius: 3,
                                yAxisID: 'y1',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => ctx.dataset.yAxisID === 'y'
                                        ? `${ctx.dataset.label} : ${Number(ctx.raw).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} €`
                                        : `${ctx.dataset.label} : ${ctx.raw}`,
                                },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, .18)' },
                                ticks: { callback: (v) => Number(v).toLocaleString('fr-FR') + ' €', font: { size: 10 } },
                            },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                grid: { display: false },
                                ticks: { precision: 0, font: { size: 10 } },
                            },
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        },
                    },
                });
            }

            const statusCanvas = document.getElementById('statusChart');
            if (statusCanvas && window.Chart) {
                const keys = Object.keys(breakdown);
                const colors = ['#f59e0b', '#38bdf8', '#6366f1', '#1e293b', '#10b981', '#ef4444', '#94a3b8'];

                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: keys.map((key) => statusLabelsMap[key] ?? key),
                        datasets: [{
                            data: keys.map((key) => breakdown[key]),
                            backgroundColor: colors,
                            borderWidth: 2,
                            borderColor: '#fff',
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        cutout: '64%',
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 10 } } },
                        },
                    },
                });
            }
        });
    </script>
@endpush
