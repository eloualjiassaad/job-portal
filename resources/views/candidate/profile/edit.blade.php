@extends('layouts.app')

@section('title', 'Mon profil candidat')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0">Mon profil candidat</h1>
        <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary">Modifier mes informations de compte</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h2 class="h5">Identité</h2>
                    <p class="mb-1 fw-bold">{{ $user->first_name }} {{ $user->last_name }}</p>
                    <p class="text-muted small mb-1">{{ $user->email }}</p>
                    @if ($user->phone)
                        <p class="text-muted small mb-0">{{ $user->phone }}</p>
                    @endif
                    <p class="text-muted small mt-3 mb-0">
                        Le nom et le prénom proviennent de votre compte.
                    </p>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Photo et CV</h2>

                    @if ($profile->photo_path)
                        <img
                            src="{{ Storage::disk('public')->url($profile->photo_path) }}"
                            alt="Photo de profil"
                            class="img-thumbnail mb-3"
                            style="max-height: 150px;"
                        >
                    @endif

                    @if ($profile->cv_path)
                        <p class="mb-3">
                            CV actuel :
                            <a href="{{ route('candidate.profile.cv') }}">Télécharger mon CV</a>
                        </p>
                    @else
                        <p class="text-muted small">Aucun CV enregistré.</p>
                    @endif

                    <form method="POST" action="{{ route('candidate.profile.update') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="photo" class="form-label">Photo <span class="text-muted">(optionnel)</span></label>
                            <input id="photo" name="photo" type="file" class="form-control @error('photo') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                            @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="cv" class="form-label">CV <span class="text-muted">(optionnel)</span></label>
                            <input id="cv" name="cv" type="file" class="form-control @error('cv') is-invalid @enderror" accept=".pdf,.doc,.docx">
                            <div class="form-text">Formats acceptés : PDF, DOC ou DOCX (5 Mo maximum).</div>
                            @error('cv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-outline-primary">Enregistrer les fichiers</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h2 class="h5 mb-3">Compétences</h2>

                    @if ($skills->isEmpty())
                        <p class="text-muted">Aucune compétence enregistrée.</p>
                    @else
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach ($skills as $skill)
                                <span class="badge text-bg-secondary d-inline-flex align-items-center gap-2">
                                    {{ $skill->name }}
                                    <form method="POST" action="{{ route('candidate.skills.destroy', $skill) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn btn-link btn-sm p-0 text-white text-decoration-none"
                                            aria-label="Supprimer la compétence {{ $skill->name }}"
                                        >&times;</button>
                                    </form>
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('candidate.skills.store') }}" class="row g-2 align-items-end" novalidate>
                        @csrf

                        <div class="col-sm-8">
                            <label for="skill_name" class="form-label">Ajouter une compétence</label>
                            <input
                                id="skill_name"
                                name="name"
                                type="text"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                maxlength="100"
                            >
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-outline-primary">Ajouter</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 mb-0">Expérience professionnelle</h2>
                        <a href="{{ route('candidate.experiences.create') }}" class="btn btn-sm btn-outline-primary">Ajouter une expérience</a>
                    </div>

                    @if ($experiences->isEmpty())
                        <p class="text-muted mb-0">Aucune expérience professionnelle enregistrée.</p>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($experiences as $experience)
                                <div class="list-group-item px-0">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div>
                                            <h3 class="h6 mb-1">{{ $experience->title }}</h3>
                                            <p class="mb-1">{{ $experience->company }}</p>
                                            <p class="text-muted small mb-1">
                                                {{ $experience->start_date->format('d/m/Y') }}
                                                –
                                                {{ $experience->end_date ? $experience->end_date->format('d/m/Y') : 'En cours' }}
                                            </p>
                                            @if ($experience->description)
                                                <p class="mb-0">{{ $experience->description }}</p>
                                            @endif
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="{{ route('candidate.experiences.edit', $experience) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                            <form method="POST" action="{{ route('candidate.experiences.destroy', $experience) }}" onsubmit="return confirm('Supprimer cette expérience ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 mb-0">Formation</h2>
                        <a href="{{ route('candidate.educations.create') }}" class="btn btn-sm btn-outline-primary">Ajouter une formation</a>
                    </div>

                    @if ($educations->isEmpty())
                        <p class="text-muted mb-0">Aucune formation enregistrée.</p>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($educations as $education)
                                <div class="list-group-item px-0">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div>
                                            <h3 class="h6 mb-1">{{ $education->diploma }}</h3>
                                            <p class="mb-1">{{ $education->institution }}</p>
                                            <p class="text-muted small mb-1">
                                                {{ $education->start_date->format('d/m/Y') }}
                                                @if ($education->end_date)
                                                    – {{ $education->end_date->format('d/m/Y') }}
                                                @endif
                                            </p>
                                            @if ($education->description)
                                                <p class="mb-0">{{ $education->description }}</p>
                                            @endif
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="{{ route('candidate.educations.edit', $education) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                            <form method="POST" action="{{ route('candidate.educations.destroy', $education) }}" onsubmit="return confirm('Supprimer cette formation ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
