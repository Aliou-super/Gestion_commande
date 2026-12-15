@extends('layouts.app')

@section('title', 'Mon profil')
@section('subtitle', 'Informations personnelles et sécurité du compte')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>Informations personnelles</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                            <img src="{{ $user->avatarUrl() }}" alt="Avatar" class="avatar" style="width: 88px; height: 88px;">
                            <div class="flex-grow-1" style="min-width: 220px;">
                                <label for="avatar" class="form-label">Photo de profil</label>
                                <input type="file" name="avatar" id="avatar" accept="image/jpeg,image/png,image/webp"
                                       class="form-control @error('avatar') is-invalid @enderror">
                                @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">JPG, PNG ou WebP — 4 Mo max. Laissez vide pour conserver l’avatar actuel.</div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nom complet <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                                       class="form-control @error('name') is-invalid @enderror" required maxlength="255">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Adresse e-mail <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                                       class="form-control @error('email') is-invalid @enderror" required maxlength="255">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Enregistrer le profil</button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($client)
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-geo-alt me-2 text-primary"></i>Coordonnées de livraison</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('profile.client') }}">
                            @csrf
                            @method('PATCH')

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Téléphone</label>
                                    <input type="text" name="phone" id="phone" maxlength="50"
                                           value="{{ old('phone', $client->phone) }}"
                                           class="form-control @error('phone') is-invalid @enderror"
                                           placeholder="01 23 45 67 89">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="city" class="form-label">Ville</label>
                                    <input type="text" name="city" id="city" maxlength="255"
                                           value="{{ old('city', $client->city) }}"
                                           class="form-control @error('city') is-invalid @enderror"
                                           placeholder="Paris">
                                    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Adresse</label>
                                    <input type="text" name="address" id="address" maxlength="255"
                                           value="{{ old('address', $client->address) }}"
                                           class="form-control @error('address') is-invalid @enderror"
                                           placeholder="12 rue de la Paix">
                                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="form-text mt-2">
                                Ces informations apparaissent sur vos commandes et servent à la livraison.
                                La fiche client <span class="mono">{{ $client->code }}</span> reste gérée par le fournisseur.
                            </div>

                            <div class="d-flex justify-content-end mt-4">
                                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Enregistrer mes coordonnées</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><i class="bi bi-shield-lock me-2 text-primary"></i>Changer de mot de passe</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="current_password" class="form-label">Mot de passe actuel <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" id="current_password"
                                       class="form-control @error('current_password') is-invalid @enderror"
                                       required autocomplete="current-password">
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Nouveau mot de passe <span class="text-danger">*</span></label>
                                <input type="password" name="password" id="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       required autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Confirmation <span class="text-danger">*</span></label>
                                <input type="password" name="password_confirmation" id="password_confirmation"
                                       class="form-control" required autocomplete="new-password">
                            </div>
                        </div>
                        <div class="form-text mt-2">Minimum 8 caractères. Vous resterez connecté après la modification.</div>

                        <div class="d-flex justify-content-end mt-4">
                            <button class="btn btn-outline-primary"><i class="bi bi-key me-1"></i> Modifier le mot de passe</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>Compte</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ $user->avatarUrl() }}" alt="" class="avatar avatar-md">
                        <div>
                            <div class="fw-semibold">{{ $user->name }}</div>
                            <div class="text-muted small">{{ $user->email }}</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Rôle</span>
                        <span class="badge bg-{{ $user->role->badge() }} bg-opacity-10 text-{{ $user->role->badge() }}">{{ $user->role->label() }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Statut</span>
                        @if ($user->is_active)
                            <span class="badge bg-success bg-opacity-10 text-success">Actif</span>
                        @else
                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactif</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Membre depuis</span>
                        <span class="small">{{ $user->created_at->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Dernière mise à jour</span>
                        <span class="small">{{ $user->updated_at->format('d/m/Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Droits d’accès</div>
                <div class="card-body small text-muted">
                    @if ($user->isAdmin())
                        <p class="mb-2">En tant que fournisseur, vous gérez le catalogue (produits, catégories, stock) et le suivi des commandes : validation, préparation, expédition, livraison et remboursements.</p>
                        <p class="mb-0">Vous ne créez ni ne modifiez les informations client : elles sont renseignées par les clients eux-mêmes. Vous pouvez consulter les fiches et supprimer un client sans commande.</p>
                    @else
                        <p class="mb-2">Votre compte client vous permet de parcourir le catalogue, passer des commandes, suivre leur statut et effectuer vos paiements.</p>
                        <p class="mb-0">Vos coordonnées de livraison et votre mot de passe restent modifiables à tout moment depuis cette page.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
