@extends('layouts.app')

@section('title', 'Mon entreprise')

@section('content')
    <h1 class="h3 mb-3">Mon entreprise</h1>

    @if ($company->exists)
        <div class="card mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h5 mb-1">{{ $company->name }}</h2>
                    <p class="text-muted small mb-0">
                        Statut de validation :
                        <span class="badge {{ $company->validationStatusBadgeClass() }}">
                            {{ $company->validationStatusLabel() }}
                        </span>
                    </p>
                </div>
                @if ($company->logo_path)
                    <img
                        src="{{ Storage::disk('public')->url($company->logo_path) }}"
                        alt="Logo de {{ $company->name }}"
                        class="img-thumbnail"
                        style="max-height: 100px;"
                    >
                @endif
            </div>
        </div>
    @else
        <p class="text-muted mb-4">
            Complétez le profil de votre entreprise. Votre entreprise sera ensuite examinée par un administrateur :
            seules les entreprises approuvées peuvent publier des offres visibles par les candidats.
        </p>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('company.update') }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="name" class="form-label">Nom de l’entreprise <span class="text-danger">*</span></label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $company->name) }}"
                        maxlength="255"
                        required
                    >
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="logo" class="form-label">Logo <span class="text-muted">(optionnel)</span></label>
                    <input id="logo" name="logo" type="file" class="form-control @error('logo') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text">Formats acceptés : JPG, PNG ou WebP (2 Mo maximum).</div>
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description <span class="text-muted">(optionnel)</span></label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control @error('description') is-invalid @enderror"
                        rows="4"
                        maxlength="2000"
                    >{{ old('description', $company->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Adresse <span class="text-muted">(optionnel)</span></label>
                    <input
                        id="address"
                        name="address"
                        type="text"
                        class="form-control @error('address') is-invalid @enderror"
                        value="{{ old('address', $company->address) }}"
                        maxlength="255"
                    >
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="website" class="form-label">Site web <span class="text-muted">(optionnel)</span></label>
                    <input
                        id="website"
                        name="website"
                        type="url"
                        class="form-control @error('website') is-invalid @enderror"
                        value="{{ old('website', $company->website) }}"
                        maxlength="255"
                        placeholder="https://exemple.com"
                    >
                    @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="sector" class="form-label">Secteur d’activité <span class="text-muted">(optionnel)</span></label>
                    <input
                        id="sector"
                        name="sector"
                        type="text"
                        class="form-control @error('sector') is-invalid @enderror"
                        value="{{ old('sector', $company->sector) }}"
                        maxlength="255"
                    >
                    @error('sector')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-outline-primary">Enregistrer</button>
            </form>
        </div>
    </div>
@endsection
