@extends('layouts.app')

@section('title', 'Candidatures reçues')

@section('content')
    <h1 class="h3 mb-4">Candidatures reçues — {{ $offer->title }}</h1>

    @if ($applications->isEmpty())
        <div class="alert alert-info" role="alert">
            Aucune candidature reçue pour cette offre pour le moment.
        </div>
    @else
        <div class="list-group">
            @foreach ($applications as $application)
                <div class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h2 class="h5 mb-1">
                                <a href="{{ route('recruiter.applications.show', [$offer, $application]) }}">{{ $application->user?->first_name }} {{ $application->user?->last_name }}</a>
                            </h2>
                            <p class="text-muted small mb-0">
                                Candidature envoyée le {{ $application->created_at->translatedFormat('d/m/Y') }}
                            </p>
                        </div>
                        <span class="badge {{ $application->statusBadgeClass() }}">{{ $application->statusLabel() }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <a href="{{ route('recruiter.offers.show', $offer) }}" class="btn btn-outline-secondary mt-4">Retour à l’offre</a>
@endsection
