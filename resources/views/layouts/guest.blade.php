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

            <div class="guest-footer">
                &copy; {{ date('Y') }} {{ config('app.name') }} — Laravel · MySQL · Bootstrap 5
            </div>
        </div>
    </section>

    <section class="guest-visual">
        <div class="guest-visual-content">
            <span class="badge bg-light text-dark mb-3">Exercice pratique n°04</span>
            <h1>Vos commandes, vos stocks et vos paiements, au même endroit.</h1>
            <p class="mt-3">Fini les cahiers et les fichiers Excel dispersés : centralisez le cycle commercial complet, du produit jusqu'à la livraison.</p>
            <div class="mt-4">
                <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Gestion des produits, catégories et clients</div>
                <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Commandes multi-produits et prix historisés</div>
                <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Paiements partiels, remboursements et suivi des stocks</div>
                <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Tableau de bord et statistiques commerciales</div>
            </div>
        </div>
    </section>
</div>
</body>
</html>
