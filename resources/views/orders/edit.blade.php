@extends('layouts.app')

@section('title', 'Modifier la commande')
@section('subtitle', 'Commande '.$order->reference.' · statut en attente')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Modifier la commande <span class="mono">{{ $order->reference }}</span></h2>
            <p class="text-muted small mb-0">Seule une commande en attente et non payée peut être modifiée.</p>
        </div>
        <a href="{{ route('orders.show', $order) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Retour à la commande
        </a>
    </div>

    <form method="POST" action="{{ route('orders.update', $order) }}" id="orderForm">
        @csrf
        @method('PUT')
        @include('orders._form')
    </form>
@endsection
