@extends('layouts.app')

@section('title', $company->name)

@section('content')
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h1 class="h3 mb-2">{{ $company->name }}</h1>
                @if ($company->sector)
                    <p class="mb-1"><span class="fw-bold">Secteur d’activité :</span> {{ $company->sector }}</p>
                @endif
                @if ($company->address)
                    <p class="mb-1"><span class="fw-bold">Adresse :</span> {{ $company->address }}</p>
                @endif
                @if ($company->website)
                    <p class="mb-0">
                        <span class="fw-bold">Site web :</span>
                        <a href="{{ $company->website }}" target="_blank" rel="noopener">{{ $company->website }}</a>
                    </p>
                @endif
            </div>
            @if ($company->logo_path)
                <img
                    src="{{ Storage::disk('public')->url($company->logo_path) }}"
                    alt="Logo de {{ $company->name }}"
                    class="img-thumbnail"
                    style="max-height: 100px;"
                >
            @endif
        </div>
        @if ($company->description)
            <div class="card-footer bg-white">
                {!! nl2br(e($company->description)) !!}
            </div>
        @endif
    </div>

    <h2 class="h4 mb-3">Offres publiées par {{ $company->name }}</h2>

    @include('offers._list', ['offers' => $offers])
@endsection
