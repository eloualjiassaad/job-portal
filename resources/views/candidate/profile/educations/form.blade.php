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
                            <label for="diploma" class="form-label">Diplôme</label>
                            <input id="diploma" name="diploma" type="text" class="form-control @error('diploma') is-invalid @enderror" value="{{ old('diploma', $education->diploma) }}" required>
                            @error('diploma')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="institution" class="form-label">Établissement</label>
                            <input id="institution" name="institution" type="text" class="form-control @error('institution') is-invalid @enderror" value="{{ old('institution', $education->institution) }}" required>
                            @error('institution')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_date" class="form-label">Date de début</label>
                                <input id="start_date" name="start_date" type="date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date', $education->start_date?->format('Y-m-d')) }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="end_date" class="form-label">Date de fin <span class="text-muted">(optionnel)</span></label>
                                <input id="end_date" name="end_date" type="date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date', $education->end_date?->format('Y-m-d')) }}">
                                <div class="form-text">Laissez vide si la formation n’a pas de date de fin.</div>
                                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label">Description <span class="text-muted">(optionnel)</span></label>
                            <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" maxlength="2000">{{ old('description', $education->description) }}</textarea>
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
