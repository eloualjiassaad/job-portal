@extends('layouts.app')

@section('title', 'Supervision des offres d’emploi')

@section('content')
    <h1 class="h3 mb-3">Supervision des offres d’emploi</h1>
    <p class="text-muted mb-4">Consultez l’ensemble des offres et dépubliez celles qui doivent être masquées (sans supprimer les candidatures associées).</p>

    <div class="card">
        <div class="card-body">
            @if ($offers->isEmpty())
                <p class="text-muted mb-0">Aucune offre enregistrée.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Titre</th>
                                <th scope="col">Entreprise</th>
                                <th scope="col">Type de contrat</th>
                                <th scope="col">Date limite de candidature</th>
                                <th scope="col">Statut</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($offers as $offer)
                                <tr>
                                    <td>{{ $offer->title }}</td>
                                    <td>
                                        {{ $offer->company?->name }}
                                        @if ($offer->company)
                                            <span class="badge {{ $offer->company->validationStatusBadgeClass() }}">{{ $offer->company->validationStatusLabel() }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $offer->contractTypeLabel() }}</td>
                                    <td>
                                        {{ $offer->application_deadline->translatedFormat('d/m/Y') }}
                                        @if ($offer->isExpired())
                                            <span class="badge text-bg-danger">Expirée</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $offer->publicationStatusBadgeClass() }}">{{ $offer->publicationStatusLabel() }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('admin.offers.show', $offer) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                                            @if ($offer->isPublished())
                                                <form method="POST" action="{{ route('admin.offers.unpublish', $offer) }}" class="d-inline" onsubmit="return confirm('Dépublier cette offre ? Elle ne sera plus visible par les candidats.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Dépublier</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.offers.republish', $offer) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Republier</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.offers.destroy', $offer) }}" class="d-inline" onsubmit="return confirm('Supprimer cette offre d’emploi ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
