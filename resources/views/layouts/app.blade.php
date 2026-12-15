<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="app-body">
@php
    $currentUser = auth()->user();
    $cartCount = $currentUser->isAdmin() ? 0 : app(\App\Services\CartService::class)->count();
@endphp
<div class="app-shell">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="app-sidebar" id="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <img src="{{ asset('images/defaults/logo.svg') }}" alt="Logo">
            <span>
                <span class="brand-name d-block">Gestion</span>
                <span class="brand-sub">Commandes</span>
            </span>
        </a>

        @if ($currentUser->isAdmin())
            <div class="side-label">Pilotage</div>
            <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Tableau de bord
            </a>

            <div class="side-label">Commercial</div>
            <a href="{{ route('orders.index') }}" class="side-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Commandes
            </a>
            <a href="{{ route('payments.index') }}" class="side-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i> Paiements
            </a>
            <a href="{{ route('clients.index') }}" class="side-link {{ request()->routeIs('clients.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Clients
            </a>

            <div class="side-label">Catalogue & stock</div>
            <a href="{{ route('products.index') }}" class="side-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Produits
            </a>
            <a href="{{ route('categories.index') }}" class="side-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Catégories
            </a>
            <a href="{{ route('stock.index') }}" class="side-link {{ request()->routeIs('stock.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i> Mouvements de stock
            </a>

            <a href="{{ route('products.create') }}" class="side-cta">
                <i class="bi bi-plus-lg me-1"></i> Nouveau produit
            </a>
        @else
            <div class="side-label">Mon espace</div>
            <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Tableau de bord
            </a>
            <a href="{{ route('catalogue.index') }}" class="side-link {{ request()->routeIs('catalogue.*') ? 'active' : '' }}">
                <i class="bi bi-shop"></i> Catalogue
            </a>
            <a href="{{ route('cart.index') }}" class="side-link {{ request()->routeIs('cart.*') ? 'active' : '' }}">
                <i class="bi bi-basket"></i> Mon panier
                @if ($cartCount > 0)
                    <span class="side-badge">{{ $cartCount }}</span>
                @endif
            </a>
            <a href="{{ route('my-orders.index') }}" class="side-link {{ request()->routeIs('my-orders.*') ? 'active' : '' }}">
                <i class="bi bi-bag-check"></i> Mes commandes
            </a>
            <a href="{{ route('my-payments.index') }}" class="side-link {{ request()->routeIs('my-payments.*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i> Mes paiements
            </a>

            <a href="{{ route('catalogue.index') }}" class="side-cta">
                <i class="bi bi-bag-plus me-1"></i> Passer une commande
            </a>
        @endif

        <div class="side-label">Compte</div>
        <a href="{{ route('profile.edit') }}" class="side-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i> Mon profil
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="side-link w-100 border-0 bg-transparent text-start">
                <i class="bi bi-box-arrow-left"></i> Déconnexion
            </button>
        </form>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn btn-light btn-sm d-lg-none" id="sidebarToggle" type="button" aria-label="Menu">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="me-auto">
                <h1 class="page-title">@yield('title', 'Tableau de bord')</h1>
                <p class="page-subtitle">@yield('subtitle', 'Pilotez vos ventes, vos stocks et vos encaissements.')</p>
            </div>

            <span class="topbar-date d-none d-xl-inline">
                <i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('l d F Y') }}
            </span>

            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 border" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{ $currentUser->avatarUrl() }}" alt="Avatar" class="avatar avatar-sm">
                    <span class="text-start d-none d-md-block">
                        <span class="user-menu-name d-block">{{ $currentUser->name }}</span>
                        <span class="user-menu-role">{{ $currentUser->role->label() }}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li class="px-3 py-2">
                        <div class="fw-semibold">{{ $currentUser->name }}</div>
                        <div class="text-muted small">{{ $currentUser->email }}</div>
                        <span class="badge bg-{{ $currentUser->role->badge() }} mt-1">{{ $currentUser->role->label() }}</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-left me-2"></i>Déconnexion</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="app-content">
            @include('partials.flashes')
            @yield('content')
        </main>

        <footer class="app-footer d-flex flex-wrap justify-content-between gap-2">
            <span>{{ config('app.name') }} · Laravel {{ Illuminate\Foundation\Application::VERSION }} · Bootstrap 5</span>
            <span>Application de démonstration — exercice pratique n°04</span>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
