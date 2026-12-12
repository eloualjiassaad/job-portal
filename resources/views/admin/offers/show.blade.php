@extends('layouts.app')

@section('title', $offer->title)

@section('content')
    <h1 class="h3 mb-3">{{ $offer->title }}</h1>

    <div class="card mb-4">
        <div class="card-body">
            <p class="mb-3">
                <span class="badge text-bg-primary">{{ $offer->contractTypeLabel() }}</span>
                <span class="badge {{ $offer->publicationStatusBadgeClass() }}">{{ $offer->publicationStatusLabel() }}</span>
                @if ($offer->isExpired())
                    <span class="badge text-bg-danger">Expirée</span>
                @endif
            </p>

            <dl class="row mb-0">
                <dt class="col-sm-3">Entreprise</dt>
                <dd class="col-sm-9">
                    {{ $offer->company?->name }}
                    @if ($offer->company)
                        <span class="badge {{ $offer->company->validationStatusBadgeClass() }}">{{ $offer->company->validationStatusLabel() }}</span>
                    @endif
                </dd>

                @include('offers._details')
            </dl>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        @if ($offer->isPublished())
            <form method="POST" action="{{ route('admin.offers.unpublish', $offer) }}" class="d-inline" onsubmit="return confirm('Dépublier cette offre ? Elle ne sera plus visible par les candidats.');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-warning">Dépublier</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.offers.republish', $offer) }}" class="d-inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-success">Republier</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.offers.destroy', $offer) }}" class="d-inline" onsubmit="return confirm('Supprimer cette offre d’emploi ?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Supprimer</button>
        </form>
        <a href="{{ route('admin.offers.index') }}" class="btn btn-outline-secondary">Retour aux offres</a>
    </div>
@endsection
