@extends('layouts.app')

@section('title', $offer->title)

@section('content')
    <h1 class="h3 mb-3">{{ $offer->title }}</h1>

    <div class="card mb-4">
        <div class="card-body">
            <p class="mb-2">
                <span class="badge text-bg-primary">{{ $offer->contractTypeLabel() }}</span>
                <span class="badge {{ $offer->publicationStatusBadgeClass() }}">{{ $offer->publicationStatusLabel() }}</span>
                @if ($offer->isExpired())
                    <span class="badge text-bg-danger">Expirée</span>
                @endif
            </p>

            @if (! $offer->isVisibleToCandidates())
                <div class="alert alert-warning mb-3" role="alert">
                    Cette offre n’est pas visible par les candidats.
                    @if (! $offer->isPublished())
                        Elle a été dépubliée par un administrateur.
                    @elseif ($offer->company && ! $offer->company->isApproved())
                        Votre entreprise n’est pas encore approuvée.
                    @endif
                </div>
            @endif

            @if ($offer->isExpired())
                <div class="alert alert-danger mb-3" role="alert">
                    La date limite de candidature est dépassée : cette offre ne peut plus recevoir de candidature.
                </div>
            @endif

            <dl class="row mb-0">
                <dt class="col-sm-3">Entreprise</dt>
                <dd class="col-sm-9">{{ $offer->company?->name }}</dd>

                @include('offers._details')
            </dl>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('recruiter.applications.index', $offer) }}" class="btn btn-outline-primary">Voir les candidatures reçues</a>
        <a href="{{ route('recruiter.offers.edit', $offer) }}" class="btn btn-outline-primary">Modifier</a>
        <form method="POST" action="{{ route('recruiter.offers.destroy', $offer) }}" class="d-inline" onsubmit="return confirm('Supprimer cette offre d’emploi ?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Supprimer</button>
        </form>
        <a href="{{ route('recruiter.offers.index') }}" class="btn btn-outline-secondary">Retour à mes offres</a>
    </div>
@endsection
