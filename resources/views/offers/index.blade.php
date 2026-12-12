@extends('layouts.app')

@section('title', 'Offres d’emploi')

@section('content')
    <h1 class="h3 mb-4">Offres d’emploi</h1>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 card-title mb-3">Rechercher une offre</h2>

            <form method="GET" action="{{ route('offers.index') }}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="keyword" class="form-label">Mot-clé</label>
                        <input
                            id="keyword"
                            name="keyword"
                            type="search"
                            class="form-control"
                            value="{{ $filters['keyword'] }}"
                            maxlength="255"
                            placeholder="Titre, description, compétences requises…"
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="location" class="form-label">Localisation</label>
                        <input
                            id="location"
                            name="location"
                            type="text"
                            class="form-control"
                            value="{{ $filters['location'] }}"
                            maxlength="255"
                            placeholder="Ville ou lieu de travail"
                        >
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="contract_type" class="form-label">Type de contrat</label>
                        <select id="contract_type" name="contract_type" class="form-select">
                            <option value="">Tous les types de contrat</option>
                            @foreach (\App\Models\JobOffer::CONTRACT_TYPES as $contractType)
                                <option value="{{ $contractType }}" @selected($filters['contract_type'] === $contractType)>
                                    {{ \App\Models\JobOffer::contractLabel($contractType) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="company" class="form-label">Entreprise</label>
                        <input
                            id="company"
                            name="company"
                            type="text"
                            class="form-control"
                            value="{{ $filters['company'] }}"
                            maxlength="255"
                            placeholder="Nom de l’entreprise"
                        >
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="sector" class="form-label">Secteur d’activité</label>
                        <input
                            id="sector"
                            name="sector"
                            type="text"
                            class="form-control"
                            value="{{ $filters['sector'] }}"
                            maxlength="255"
                            placeholder="Secteur d’activité de l’entreprise"
                        >
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary">Rechercher</button>
                    <a href="{{ route('offers.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    @if ($hasActiveFilters)
        <p class="text-muted mb-3">
            {{ $offers->total() }} {{ $offers->total() === 1 ? 'offre trouvée' : 'offres trouvées' }}
        </p>
    @endif

    @include('offers._list', [
        'offers' => $offers,
        'emptyMessage' => $hasActiveFilters
            ? 'Aucune offre ne correspond à vos critères de recherche.'
            : null,
    ])

    @if ($offers->hasPages())
        <div class="mt-4">
            {{ $offers->links() }}
        </div>
    @endif
@endsection
