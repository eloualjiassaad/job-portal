@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    <h1 class="h3 mb-3">Bienvenue sur {{ config('app.name') }}</h1>
    <p class="mb-4">
        Trouvez des offres d'emploi, candidatez en ligne et suivez l'avancement de vos candidatures.
    </p>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h4 card-title">Vous cherchez un emploi</h2>
                    <p class="card-text">
                        Consultez les offres publiées par les entreprises et postulez aux opportunités
                        qui correspondent à votre profil.
                    </p>
                    <a href="{{ route('offers.index') }}" class="btn btn-outline-primary">Consulter les offres</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h4 card-title">Vous recrutez</h2>
                    <p class="card-text">
                        Présentez votre entreprise, publiez vos offres et consultez les candidatures reçues.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
