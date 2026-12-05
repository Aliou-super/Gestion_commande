@extends('layouts.guest')

@section('title', 'Réinitialiser le mot de passe')

@section('content')
    <div class="mb-4">
        <span class="badge badge-soft mb-2">Nouveau mot de passe</span>
        <h2 class="fw-bold mb-1">Réinitialisation</h2>
        <p class="text-muted mb-0">Choisissez un nouveau mot de passe pour votre compte.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                   value="{{ old('email', $email) }}" required autofocus>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Nouveau mot de passe</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                   name="password" required autocomplete="new-password">
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirmation</label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                   required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-shield-lock me-1"></i> Réinitialiser
        </button>
    </form>
@endsection
