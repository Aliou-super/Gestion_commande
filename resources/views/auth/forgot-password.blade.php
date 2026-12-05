@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <div class="mb-4">
        <span class="badge badge-soft mb-2">Récupération</span>
        <h2 class="fw-bold mb-1">Mot de passe oublié</h2>
        <p class="text-muted mb-0">Saisissez votre e-mail pour recevoir un lien de réinitialisation.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                   value="{{ old('email') }}" required autofocus placeholder="vous@exemple.com">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-envelope-arrow-up me-1"></i> Envoyer le lien
        </button>
    </form>

    <div class="alert alert-light border mt-4 small mb-0">
        <i class="bi bi-info-circle me-1"></i>
        En environnement local, le lien est écrit dans <code>storage/logs/laravel.log</code> (MAIL_MAILER=log).
    </div>

    <p class="text-center text-muted small mt-4 mb-0">
        <a href="{{ route('login') }}" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a>
    </p>
@endsection
