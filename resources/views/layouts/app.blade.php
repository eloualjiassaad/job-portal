<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Accueil') - {{ config('app.name') }}</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
        crossorigin="anonymous"
    >
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">{{ config('app.name') }}</a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavigation"
                aria-controls="mainNavigation"
                aria-expanded="false"
                aria-label="Afficher la navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavigation">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" @if(request()->routeIs('home')) aria-current="page" @endif href="{{ route('home') }}">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('offers.*') || request()->routeIs('companies.show') ? 'active' : '' }}" @if(request()->routeIs('offers.*') || request()->routeIs('companies.show')) aria-current="page" @endif href="{{ route('offers.index') }}">Offres</a>
                    </li>
                    @auth
                        @if(auth()->user()->isCandidate())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('candidate.dashboard') ? 'active' : '' }}" @if(request()->routeIs('candidate.dashboard')) aria-current="page" @endif href="{{ route('candidate.dashboard') }}">Espace candidat</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('candidate.profile.*') ? 'active' : '' }}" @if(request()->routeIs('candidate.profile.*')) aria-current="page" @endif href="{{ route('candidate.profile.edit') }}">Mon profil candidat</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('candidate.applications.*') ? 'active' : '' }}" @if(request()->routeIs('candidate.applications.*')) aria-current="page" @endif href="{{ route('candidate.applications.index') }}">Mes candidatures</a>
                            </li>
                        @endif
                        @if(auth()->user()->isRecruiter())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('recruiter.dashboard') ? 'active' : '' }}" href="{{ route('recruiter.dashboard') }}">Espace recruteur</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('company.*') ? 'active' : '' }}" @if(request()->routeIs('company.*')) aria-current="page" @endif href="{{ route('company.edit') }}">Mon entreprise</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('recruiter.offers.*') ? 'active' : '' }}" @if(request()->routeIs('recruiter.offers.*')) aria-current="page" @endif href="{{ route('recruiter.offers.index') }}">Mes offres</a>
                            </li>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Administration</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.companies.*') ? 'active' : '' }}" @if(request()->routeIs('admin.companies.*')) aria-current="page" @endif href="{{ route('admin.companies.index') }}">Entreprises</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif href="{{ route('admin.categories.index') }}">Catégories d’emploi</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.offers.*') ? 'active' : '' }}" @if(request()->routeIs('admin.offers.*')) aria-current="page" @endif href="{{ route('admin.offers.index') }}">Supervision des offres</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif href="{{ route('admin.users.index') }}">Utilisateurs</a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Connexion</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('register.candidate') ? 'active' : '' }}" href="{{ route('register.candidate') }}">Inscription candidat</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('register.recruiter') ? 'active' : '' }}" href="{{ route('register.recruiter') }}">Inscription recruteur</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}">Mon compte</a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="nav-link btn btn-outline-link text-decoration-none">Déconnexion</button>
                            </form>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        @if (session('success'))
            <div class="alert alert-success" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert-info" role="alert">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="fw-bold mb-2">Veuillez corriger les erreurs suivantes :</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            Projet attribué par PROF. LAZAR Hajar
        </div>
    </footer>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"
    ></script>
</body>
</html>
