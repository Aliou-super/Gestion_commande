@extends('layouts.app')

@section('title', 'Nouvelle commande')
@section('subtitle', 'Créer une commande multi-produits')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Nouvelle commande</h2>
            <p class="text-muted small mb-0">La commande est créée en attente ; validez-la ensuite pour réserver le stock.</p>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour aux commandes
        </a>
    </div>

    <form method="POST" action="{{ route('orders.store') }}" id="orderForm">
        @csrf
        @include('orders._form')
    </form>
@endsection
