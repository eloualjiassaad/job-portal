@extends('layouts.app')

@section('title', 'Administration')

@section('content')
    <h1 class="h3 mb-3">Administration</h1>
    <p class="mb-4">Bienvenue dans l’espace d’administration.</p>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Validation des entreprises</h2>
                    <p class="card-text text-muted">Consultez les entreprises inscrites et approuvez, refusez ou révoquez leur validation.</p>
                    <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-primary">Gérer les entreprises</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Catégories d’emploi</h2>
                    <p class="card-text text-muted">Créez, modifiez et supprimez les catégories associables aux offres d’emploi.</p>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-primary">Gérer les catégories</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Supervision des offres</h2>
                    <p class="card-text text-muted">Consultez l’ensemble des offres et dépubliez ou republiez celles qui doivent être masquées ou remises en ligne.</p>
                    <a href="{{ route('admin.offers.index') }}" class="btn btn-outline-primary">Superviser les offres</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Gestion des utilisateurs</h2>
                    <p class="card-text text-muted">Consultez les comptes utilisateurs, modifiez leurs informations et leur rôle, ou activez, désactivez et supprimez un compte.</p>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary">Gérer les utilisateurs</a>
                </div>
            </div>
        </div>
    </div>
@endsection
