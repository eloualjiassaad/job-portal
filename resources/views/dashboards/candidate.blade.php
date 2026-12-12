@extends('layouts.app')

@section('title', 'Espace candidat')

@section('content')
    <h1 class="h3 mb-3">Espace candidat</h1>
    <p class="mb-4">Bienvenue dans votre espace candidat.</p>
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Mon profil candidat</h2>
                    <p class="card-text text-muted">Complétez votre photo, votre CV, vos compétences, vos expériences professionnelles et vos formations.</p>
                    <a href="{{ route('candidate.profile.edit') }}" class="btn btn-outline-primary">Compléter mon profil</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Mes candidatures</h2>
                    <p class="card-text text-muted">Consultez les offres auxquelles vous avez postulé et suivez l’état de chaque candidature.</p>
                    <a href="{{ route('candidate.applications.index') }}" class="btn btn-outline-primary">Voir mes candidatures</a>
                </div>
            </div>
        </div>
    </div>
@endsection
