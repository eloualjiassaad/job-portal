@extends('layouts.app')

@section('title', $offer->title)

@section('content')
    <h1 class="h3 mb-3">{{ $offer->title }}</h1>

    <div class="card">
        <div class="card-body">
            <p class="mb-3">
                <span class="badge text-bg-primary">{{ $offer->contractTypeLabel() }}</span>
                @if ($offer->isExpired())
                    <span class="badge text-bg-danger">Expirée</span>
                @endif
            </p>

            @if ($offer->isExpired())
                <div class="alert alert-danger" role="alert">
                    La date limite de candidature est dépassée : cette offre ne peut plus recevoir de candidature.
                </div>
            @endif

            <dl class="row">
                @if ($offer->company)
                    <dt class="col-sm-3">Entreprise</dt>
                    <dd class="col-sm-9">
                        <a href="{{ route('companies.show', $offer->company) }}">{{ $offer->company->name }}</a>
                    </dd>
                @endif

                @include('offers._details')
            </dl>

            @auth
                @if (auth()->user()->isCandidate())
                    @if ($candidateApplication ?? null)
                        <div class="alert alert-success mt-4 mb-0" role="alert">
                            Vous avez déjà postulé à cette offre.
                            <a href="{{ route('candidate.applications.show', $candidateApplication) }}">Voir ma candidature</a>
                        </div>
                    @elseif (! $offer->isExpired())
                        <p class="mt-4 mb-0">
                            <a href="{{ route('candidate.applications.create', $offer) }}" class="btn btn-outline-primary">Postuler</a>
                        </p>
                    @endif
                @endif
            @endauth
        </div>
    </div>

    <a href="{{ route('offers.index') }}" class="btn btn-outline-secondary mt-4">Retour aux offres</a>
@endsection
