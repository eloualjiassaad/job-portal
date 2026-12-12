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
                            <label for="title" class="form-label">Intitulé du poste</label>
                            <input id="title" name="title" type="text" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $experience->title) }}" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="company" class="form-label">Entreprise</label>
                            <input id="company" name="company" type="text" class="form-control @error('company') is-invalid @enderror" value="{{ old('company', $experience->company) }}" required>
                            @error('company')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_date" class="form-label">Date de début</label>
                                <input id="start_date" name="start_date" type="date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date', $experience->start_date?->format('Y-m-d')) }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="end_date" class="form-label">Date de fin <span class="text-muted">(optionnel)</span></label>
                                <input id="end_date" name="end_date" type="date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date', $experience->end_date?->format('Y-m-d')) }}">
                                <div class="form-text">Laissez vide si le poste est en cours.</div>
                                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label">Description <span class="text-muted">(optionnel)</span></label>
                            <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" maxlength="2000">{{ old('description', $experience->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary">Enregistrer</button>
                            <a href="{{ route('candidate.profile.edit') }}" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
