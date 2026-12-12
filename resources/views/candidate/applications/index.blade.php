@extends('layouts.app')

@section('title', 'Mes candidatures')

@section('content')
    <h1 class="h3 mb-4">Mes candidatures</h1>

    @if ($applications->isEmpty())
        <div class="alert alert-info" role="alert">
            Aucune candidature pour le moment.
        </div>
    @else
        <div class="list-group">
            @foreach ($applications as $application)
                <div class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h2 class="h5 mb-1">
                                <a href="{{ route('candidate.applications.show', $application) }}">{{ $application->jobOffer?->title }}</a>
                            </h2>
                            @if ($application->jobOffer?->company)
                                <p class="text-muted small mb-1">{{ $application->jobOffer->company->name }}</p>
                            @endif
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
@endsection
