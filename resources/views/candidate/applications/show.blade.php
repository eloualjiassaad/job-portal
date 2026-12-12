@extends('layouts.app')

@section('title', 'Ma candidature')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <h1 class="h3 mb-0">{{ $offer?->title }}</h1>
        <span class="badge {{ $application->statusBadgeClass() }}">{{ $application->statusLabel() }}</span>
    </div>

    @if ($offer?->company)
        <p class="text-muted mb-4">{{ $offer->company->name }}</p>
    @endif

    <div class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Statut</dt>
                <dd class="col-sm-9">{{ $application->statusLabel() }}</dd>

                <dt class="col-sm-3">Date de candidature</dt>
                <dd class="col-sm-9">{{ $application->created_at->translatedFormat('d/m/Y') }}</dd>

                <dt class="col-sm-3">CV joint</dt>
                <dd class="col-sm-9">
                    <a href="{{ route('applications.cv.download', $application) }}">Télécharger le CV joint</a>
                </dd>

                <dt class="col-sm-3">Lettre de motivation</dt>
                <dd class="col-sm-9">
                    @if ($application->cover_letter)
                        {!! nl2br(e($application->cover_letter)) !!}
                    @else
                        <span class="text-muted">Aucune lettre de motivation jointe.</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>

    <a href="{{ route('candidate.applications.index') }}" class="btn btn-outline-secondary mt-4">Retour à mes candidatures</a>
@endsection
