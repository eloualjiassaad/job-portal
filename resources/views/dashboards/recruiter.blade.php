@extends('layouts.app')

@section('title', 'Espace recruteur')

@section('content')
    <h1 class="h3 mb-3">Espace recruteur</h1>
    <p class="mb-4">Bienvenue dans votre espace recruteur.</p>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Mon entreprise</h2>
                    <p class="card-text text-muted">Complétez le profil de votre entreprise : nom, logo, description, adresse, site web et secteur d’activité. Votre entreprise doit être approuvée par un administrateur pour publier des offres visibles par les candidats.</p>
                    <a href="{{ route('company.edit') }}" class="btn btn-outline-primary">Compléter le profil de mon entreprise</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Mes offres d’emploi</h2>
                    <p class="card-text text-muted">Créez, consultez, modifiez et supprimez les offres de votre entreprise. Seules les offres publiées d’une entreprise approuvée sont visibles par les candidats.</p>
                    <a href="{{ route('recruiter.offers.index') }}" class="btn btn-outline-primary">Gérer mes offres</a>
                </div>
            </div>
        </div>
    </div>
@endsection
