@php($editing = isset($category))
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-tag me-2 text-primary"></i>Informations de la catégorie</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="name" class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('name', $category->name ?? '') }}" required maxlength="255" placeholder="Ex. Informatique">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="color" class="form-label">Couleur</label>
                        <input type="color" class="form-control form-control-color w-100 @error('color') is-invalid @enderror"
                               id="color" name="color" value="{{ old('color', $category->color ?? '#4f46e5') }}">
                        @error('color')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="slug" class="form-label">Slug (URL)</label>
                        <input type="text" class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug"
                               value="{{ old('slug', $category->slug ?? '') }}" maxlength="255" placeholder="Auto si vide">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                  rows="4" maxlength="5000">{{ old('description', $category->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Catégorie active</label>
                </div>
                <div class="form-text mt-2">Une catégorie inactive n’est plus proposée lors de la création de produits.</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ $editing ? route('categories.show', $category) : route('categories.index') }}" class="btn btn-light border">Annuler</a>
    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer' : 'Créer la catégorie' }}</button>
</div>
