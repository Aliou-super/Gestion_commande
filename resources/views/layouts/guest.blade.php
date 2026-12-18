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
        <div class="guest-visual-content">
            <span class="badge bg-light text-dark mb-3">Produits alimentaires</span>
            <h1>Vos produits alimentaires, disponibles en quelques clics.</h1>
            <p class="mt-3">Commandez vos essentiels du quotidien, suivez vos livraisons et payez facilement en FCFA.</p>

            @if(isset($products) && $products->isNotEmpty())
                <div class="row g-2 mt-3">
                    @foreach($products as $product)
                        <div class="col-6">
                            <div class="bg-white rounded-3 p-2 text-dark shadow-sm h-100">
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" style="width:100%;height:110px;object-fit:cover;border-radius:8px;">
                                <div class="small fw-semibold mt-2" style="line-height:1.2;">{{ $product->name }}</div>
                                <div class="small text-primary fw-bold">@money($product->price)</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4">
                    <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Catalogue de produits alimentaires</div>
                    <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Commande en ligne simple et rapide</div>
                    <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Paiement en FCFA (Mobile Money, esp�ces...)</div>
                    <div class="guest-feature"><i class="bi bi-check-circle-fill"></i> Suivi des commandes et livraisons</div>
                </div>
            @endif
        </div>
    </section>
</div>
</body>
</html>
