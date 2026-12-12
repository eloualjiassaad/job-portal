@extends('layouts.app')

@section('title', 'Candidature reçue')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <h1 class="h3 mb-0">{{ $offer->title }}</h1>
        <span class="badge {{ $application->statusBadgeClass() }}">{{ $application->statusLabel() }}</span>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Candidat</dt>
                <dd class="col-sm-9">{{ $application->user?->first_name }} {{ $application->user?->last_name }}</dd>

                <dt class="col-sm-3">Adresse e-mail</dt>
                <dd class="col-sm-9">{{ $application->user?->email }}</dd>

                <dt class="col-sm-3">Date de candidature</dt>
                <dd class="col-sm-9">{{ $application->created_at->translatedFormat('d/m/Y') }}</dd>

                <dt class="col-sm-3">Statut</dt>
                <dd class="col-sm-9">{{ $application->statusLabel() }}</dd>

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

    <form method="POST" action="{{ route('recruiter.applications.update', [$offer, $application]) }}" class="mb-4">
        @csrf
        @method('PATCH')
        <div class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label for="status" class="form-label">Statut de la candidature</label>
                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                    @foreach ($statusLabels as $status => $label)
                        <option value="{{ $status }}" @selected(old('status', $application->status) === $status)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-auto">
                <button type="submit" class="btn btn-outline-primary">Mettre à jour le statut</button>
            </div>
        </div>
    </form>

    <a href="{{ route('recruiter.applications.index', $offer) }}" class="btn btn-outline-secondary">Retour aux candidatures reçues</a>
@endsection
