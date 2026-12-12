@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="row justify-content-center">
        <div class="col">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h3 mb-4">{{ $title }}</h1>

                    <form method="POST" action="{{ $action }}" novalidate>
                        @csrf
                        @if ($method !== 'POST')
                            @method($method)
                        @endif

                        <div class="mb-3">
                            <label for="title" class="form-label">Titre du poste <span class="text-danger">*</span></label>
                            <input
                                id="title"
                                name="title"
                                type="text"
                                class="form-control @error('title') is-invalid @enderror"
                                value="{{ old('title', $offer->title) }}"
                                maxlength="255"
                                required
                            >
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea
                                id="description"
                                name="description"
                                class="form-control @error('description') is-invalid @enderror"
                                rows="6"
                                required
                            >{{ old('description', $offer->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="required_skills" class="form-label">Compétences requises <span class="text-muted">(optionnel)</span></label>
                            <textarea
                                id="required_skills"
                                name="required_skills"
                                class="form-control @error('required_skills') is-invalid @enderror"
                                rows="3"
                            >{{ old('required_skills', $offer->required_skills) }}</textarea>
                            @error('required_skills')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="contract_type" class="form-label">Type de contrat <span class="text-danger">*</span></label>
                                <select
                                    id="contract_type"
                                    name="contract_type"
                                    class="form-select @error('contract_type') is-invalid @enderror"
                                    required
                                >
                                    <option value="">Choisir un type de contrat</option>
                                    @foreach (\App\Models\JobOffer::CONTRACT_TYPES as $contractType)
                                        <option value="{{ $contractType }}" @selected(old('contract_type', $offer->contract_type) === $contractType)>
                                            {{ \App\Models\JobOffer::contractLabel($contractType) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('contract_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Catégorie d’emploi <span class="text-muted">(optionnel)</span></label>
                                <select
                                    id="category_id"
                                    name="category_id"
                                    class="form-select @error('category_id') is-invalid @enderror"
                                >
                                    <option value="">Aucune catégorie</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id', $offer->category_id) === (string) $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="salary" class="form-label">Salaire <span class="text-muted">(optionnel)</span></label>
                                <input
                                    id="salary"
                                    name="salary"
                                    type="text"
                                    class="form-control @error('salary') is-invalid @enderror"
                                    value="{{ old('salary', $offer->salary) }}"
                                    maxlength="255"
                                >
                                @error('salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Localisation <span class="text-danger">*</span></label>
                                <input
                                    id="location"
                                    name="location"
                                    type="text"
                                    class="form-control @error('location') is-invalid @enderror"
                                    value="{{ old('location', $offer->location) }}"
                                    maxlength="255"
                                    required
                                >
                                @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="application_deadline" class="form-label">Date limite de candidature <span class="text-danger">*</span></label>
                            <input
                                id="application_deadline"
                                name="application_deadline"
                                type="date"
                                class="form-control @error('application_deadline') is-invalid @enderror"
                                value="{{ old('application_deadline', $offer->application_deadline?->format('Y-m-d')) }}"
                                required
                            >
                            @error('application_deadline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary">Enregistrer</button>
                            <a href="{{ route('recruiter.offers.index') }}" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
