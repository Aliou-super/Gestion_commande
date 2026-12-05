@php($editing = isset($client))
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>Informations du client</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">Prénom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name"
                               value="{{ old('first_name', $client->first_name ?? '') }}" required maxlength="255">
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name"
                               value="{{ old('last_name', $client->last_name ?? '') }}" required maxlength="255">
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="company" class="form-label">Société</label>
                        <input type="text" class="form-control @error('company') is-invalid @enderror" id="company" name="company"
                               value="{{ old('company', $client->company ?? '') }}" maxlength="255">
                        @error('company')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="code" class="form-label">Code client</label>
                        <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code"
                               value="{{ old('code', $client->code ?? $suggestedCode ?? '') }}" maxlength="255" placeholder="Auto si vide">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                               value="{{ old('email', $client->email ?? '') }}" maxlength="255" placeholder="client@exemple.com">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Téléphone <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                               value="{{ old('phone', $client->phone ?? '') }}" required maxlength="50" placeholder="+33 6 12 34 56 78">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label for="city" class="form-label">Ville</label>
                        <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city"
                               value="{{ old('city', $client->city ?? '') }}" maxlength="255">
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">Adresse</label>
                        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" maxlength="2000">{{ old('address', $client->address ?? '') }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label">Notes internes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $client->notes ?? '') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-image me-2 text-primary"></i>Photo</div>
            <div class="card-body text-center">
                <img src="{{ $editing ? $client->imageUrl() : asset('images/defaults/client-default.jpg') }}"
                     alt="Aperçu" class="avatar avatar-lg mb-3" style="width: 120px; height: 120px;">
                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG ou WebP — 4 Mo max.</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           {{ old('is_active', $client->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Client actif</label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ $editing ? route('clients.show', $client) : route('clients.index') }}" class="btn btn-light border">Annuler</a>
    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer' : 'Créer le client' }}</button>
</div>
