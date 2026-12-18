<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Connexion') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest-body">
<div class="guest-shell">
    <section class="guest-panel">
        <div class="guest-form">
            <a href="{{ route('home') }}" class="guest-logo">
                <img src="{{ asset('images/defaults/logo.svg') }}" alt="Logo">
                <span>
                    <span class="brand-name text-dark d-block">Gestion</span>
                    <span class="brand-sub">Commandes</span>
                </span>
            </a>

            @include('partials.flashes')
            @yield('content')

            <div class="guest-footer small text-muted py-2">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </div>
        </div>
    </section>

            <section class="guest-visual">
        <div class="guest-slides" aria-hidden="true">
            <div class="guest-slide" style="background-image:url('{{ asset('images/defaults/hero.jpg') }}'); animation-delay:0s;"></div>
            <div class="guest-slide" style="background-image:url('{{ asset('images/defaults/slide-1.jpg') }}'); animation-delay:5s;"></div>
            <div class="guest-slide" style="background-image:url('{{ asset('images/defaults/slide-2.jpg') }}'); animation-delay:10s;"></div>
            <div class="guest-visual-overlay"></div>
        </div>
        <div class="guest-visual-content">
            <div class="guest-anim-badge mb-3">
                <span class="badge bg-light text-dark">Plateforme de gestion</span>
            </div>
            <h1 class="guest-anim-title">Vos commandes, vos stocks et vos paiements, au m�me endroit.</h1>
            <p class="mt-3 guest-anim-sub">Centralisez le cycle commercial complet, du produit jusqu'� la livraison.</p>
            <div class="mt-4">
                <div class="guest-feature guest-anim-item" style="animation-delay:.1s"><i class="bi bi-check-circle-fill"></i> Gestion des produits, cat�gories et clients</div>
                <div class="guest-feature guest-anim-item" style="animation-delay:.25s"><i class="bi bi-check-circle-fill"></i> Commandes multi-produits et suivi des statuts</div>
                <div class="guest-feature guest-anim-item" style="animation-delay:.4s"><i class="bi bi-check-circle-fill"></i> Paiements en FCFA, remboursements et stock</div>
                <div class="guest-feature guest-anim-item" style="animation-delay:.55s"><i class="bi bi-check-circle-fill"></i> Tableau de bord et statistiques commerciales</div>
            </div>
            <div class="guest-float-icons mt-4" aria-hidden="true">
                <span class="float-icon" style="--d:0s;--x:0px;--y:0px"><i class="bi bi-box-seam"></i></span>
                <span class="float-icon" style="--d:.6s;--x:18px;--y:-10px"><i class="bi bi-cart-check"></i></span>
                <span class="float-icon" style="--d:1.2s;--x:-8px;--y:8px"><i class="bi bi-credit-card"></i></span>
                <span class="float-icon" style="--d:1.8s;--x:10px;--y:-6px"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
        </div>
    </section>
</div>
</body>
</html>
