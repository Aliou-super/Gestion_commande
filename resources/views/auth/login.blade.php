@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    <div class="mb-4">
        <span class="badge badge-soft mb-2">Espace sécurisé</span>
        <h2 class="fw-bold mb-1">Connexion</h2>
        <p class="text-muted mb-0">Accédez à votre tableau de bord commercial.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="vous@exemple.com">
            </div>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label">Mot de passe</label>
                <a href="{{ route('password.request') }}" class="small fw-semibold">Mot de passe oublié ?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                       name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Se souvenir de moi</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
        </button>
    </form>

    <p class="text-center text-muted small mt-4 mb-0">
        Pas encore de compte ?
        <a href="{{ route('register') }}" class="fw-semibold">Créer un compte</a>
    </p>

    <div class="alert alert-light border mt-4 mb-0 small">
        <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Comptes de démonstration</div>
        <div><strong>Admin :</strong> admin@example.com / <code>Admin@1234</code></div>
        <div><strong>Utilisateur :</strong> user@example.com / <code>User@1234</code></div>
    </div>
@endsection
