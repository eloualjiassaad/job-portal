@extends('layouts.app')

@section('title', 'Postuler')

@section('content')
    <h1 class="h3 mb-3">Postuler à l’offre</h1>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 card-title">{{ $offer->title }}</h2>
            @if ($offer->company)
                <p class="card-text text-muted mb-3">{{ $offer->company->name }}</p>
            @endif

            <dl class="row mb-0">
                @include('offers._details')
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('candidate.applications.store', $offer) }}" enctype="multipart/form-data" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="cv" class="form-label">CV</label>
                    <input id="cv" name="cv" type="file" class="form-control @error('cv') is-invalid @enderror" accept=".pdf,.doc,.docx">
                    <div class="form-text">
                        Formats acceptés : PDF, DOC ou DOCX (5 Mo maximum).
                        @if ($hasProfileCv)
                            Sans pièce jointe, le CV enregistré dans votre profil candidat sera utilisé par défaut.
                            <a href="{{ route('candidate.profile.cv') }}">Télécharger le CV de mon profil</a>
                        @else
                            Joignez un CV à votre candidature.
                        @endif
                    </div>
                    @error('cv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="cover_letter" class="form-label">Lettre de motivation <span class="text-muted">(optionnel)</span></label>
                    <textarea id="cover_letter" name="cover_letter" rows="6" class="form-control @error('cover_letter') is-invalid @enderror">{{ old('cover_letter') }}</textarea>
                    @error('cover_letter')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary">Envoyer ma candidature</button>
                <a href="{{ route('offers.show', $offer) }}" class="btn btn-outline-secondary">Annuler</a>
            </form>
        </div>
    </div>
@endsection
