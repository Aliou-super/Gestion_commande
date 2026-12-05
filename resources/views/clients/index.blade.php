@extends('layouts.app')

@section('title', 'Clients')
@section('subtitle', 'Fichier clients et historique commercial')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Fichier clients</h2>
            <p class="text-muted small mb-0">Un client peut passer plusieurs commandes.</p>
        </div>
        @admin
            <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nouveau client</a>
        @endadmin
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card stat-card h-100"><div class="card-body py-3">
            <div class="stat-label">Clients</div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-foot">au fichier</div>
        </div></div></div>
        <div class="col-md-3"><div class="card stat-card tone-success h-100"><div class="card-body py-3">
            <div class="stat-label">Actifs</div><div class="stat-value">{{ $stats['active'] }}</div><div class="stat-foot">peuvent commander</div>
        </div></div></div>
        <div class="col-md-3"><div class="card stat-card tone-info h-100"><div class="card-body py-3">
            <div class="stat-label">Avec commandes</div><div class="stat-value">{{ $stats['with_orders'] }}</div><div class="stat-foot">clients historiques</div>
        </div></div></div>
        <div class="col-md-3">
            <form method="GET" action="{{ route('clients.index') }}" class="filter-bar h-100 d-flex align-items-end">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Nom, e-mail, téléphone…">
                    <button class="btn btn-primary">Filtrer</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Client</th><th>Contact</th><th>Ville</th><th class="text-center">Commandes</th><th>Statut</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="{{ $client->imageUrl() }}" class="avatar avatar-sm" alt="">
                                    <div>
                                        <a href="{{ route('clients.show', $client) }}" class="fw-semibold text-dark">{{ $client->full_name }}</a>
                                        <div class="text-muted small">{{ $client->company ?: $client->code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small"><i class="bi bi-telephone me-1 text-muted"></i>{{ $client->phone }}</div>
                                @if ($client->email)
                                    <div class="small text-muted"><i class="bi bi-envelope me-1"></i>{{ $client->email }}</div>
                                @endif
                            </td>
                            <td class="small">{{ $client->city ?: '—' }}</td>
                            <td class="text-center"><span class="badge badge-soft">{{ $client->orders_count }}</span></td>
                            <td>
                                @if ($client->is_active)
                                    <span class="badge bg-success bg-opacity-10 text-success">Actif</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('clients.show', $client) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                                    @admin
                                        <a href="{{ route('clients.edit', $client) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('clients.destroy', $client) }}" data-confirm="Supprimer ce client ? Il sera archivé.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endadmin
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>Aucun client trouvé.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($clients->hasPages())
            <div class="card-body border-top">{{ $clients->links() }}</div>
        @endif
    </div>
@endsection
