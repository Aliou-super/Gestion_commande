@extends('layouts.guest')

@section('title', 'Créer un compte')

@section('content')
    <div class="mb-4">
        <span class="badge badge-soft mb-2">Nouveau compte client</span>
        <h2 class="fw-bold mb-1">Créer un compte</h2>
        <p class="text-muted mb-0">Parcourez le catalogue, commandez et payez en ligne. Votre fiche client est créée automatiquement.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Nom complet</label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                   value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Jean Dupont">
            @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                   value="{{ old('email') }}" required autocomplete="username" placeholder="vous@exemple.com">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                       name="password" required autocomplete="new-password">
                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Confirmation</label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                       required autocomplete="new-password">
            </div>
        </div>
        <div class="form-text mb-4">Minimum 8 caractères.</div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-person-plus me-1"></i> Créer mon compte
        </button>
    </form>

    <p class="text-center text-muted small mt-4 mb-0">
        Déjà inscrit ?
        <a href="{{ route('login') }}" class="fw-semibold">Se connecter</a>
    </p>
@endsection
