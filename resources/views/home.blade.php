<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} - Accueil</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        .home-nav { background: #fff; border-bottom: 1px solid var(--border); }
        .home-hero { background: linear-gradient(120deg, #f8fafc 0%, #eef4ff 100%); border-bottom: 1px solid var(--border); }
        .home-hero .hero-img { width: 100%; max-height: 320px; object-fit: cover; border-radius: 16px; box-shadow: var(--shadow); }
        .product-card-home img { width: 100%; height: 190px; object-fit: cover; border-radius: 12px; background: #f1f5f9; }
        .product-card-home { border: 1px solid var(--border); border-radius: 14px; background: #fff; box-shadow: var(--shadow-sm); height: 100%; transition: transform .12s ease; }
        .product-card-home:hover { transform: translateY(-2px); }
        .home-footer { border-top: 1px solid var(--border); background: #fff; font-size: .72rem; color: var(--muted); padding: .5rem 0; }
    </style>
</head>
<body class="bg-light">
    <nav class="home-nav py-2">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('images/defaults/logo.svg') }}" alt="Logo" style="width:36px;height:36px;">
                <span>
                    <span class="brand-name d-block text-dark">Gestion</span>
                    <span class="brand-sub">Commandes</span>
                </span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">Connexion</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Cr�er un compte</a>
            </div>
        </div>
    </nav>

    <section class="home-hero py-4 py-lg-5">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <span class="badge badge-soft mb-2">Alimentation & produits du quotidien</span>
                    <h1 class="fw-bold mb-2" style="font-size:clamp(1.6rem,3vw,2.3rem);">Commandez vos produits alimentaires en toute simplicit�.</h1>
                    <p class="text-muted mb-3">Parcourez le catalogue, ajoutez au panier et suivez vos commandes en ligne. Paiement en FCFA, livraison suivie.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('register') }}" class="btn btn-primary"><i class="bi bi-bag-plus me-1"></i>Commencer</a>
                        <a href="{{ route('login') }}" class="btn btn-light border">J'ai d�j� un compte</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('images/defaults/hero.jpg') }}" alt="Produits alimentaires" class="hero-img">
                </div>
            </div>
        </div>
    </section>

    <section class="py-4">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <h2 class="h4 fw-bold mb-1">Nos produits alimentaires</h2>
                    <p class="text-muted mb-0 small">Des produits essentiels pour votre quotidien.</p>
                </div>
            </div>

            @if($categories->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach($categories as $category)
                        <span class="badge rounded-pill text-bg-light border">{{ $category->name }}</span>
                    @endforeach
                </div>
            @endif

            @if($products->isEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-basket3 fs-1 d-block mb-2"></i>
                        <div class="fw-semibold">Le catalogue sera bient�t disponible.</div>
                        <div class="small">Les produits alimentaires appara�tront ici.</div>
                    </div>
                </div>
            @else
                <div class="row g-3">
                    @foreach($products as $product)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="product-card-home p-2">
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                                <div class="p-2">
                                    <div class="small text-muted mb-1">{{ $product->categories->first()?->name ?? 'Alimentation' }}</div>
                                    <div class="fw-semibold mb-1" style="min-height:2.4em;line-height:1.2;">{{ $product->name }}</div>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-primary fw-bold">@money($product->price)</span>
                                        <a href="{{ route('login') }}" class="btn btn-sm btn-light border" title="Se connecter pour commander">
                                            <i class="bi bi-basket"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <footer class="home-footer">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
            <span>Vos courses alimentaires, en quelques clics.</span>
        </div>
    </footer>
</body>
</html>
