@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    <h1 class="h3 mb-3">Utilisateurs</h1>
    <p class="text-muted mb-4">Consultez les comptes utilisateurs, modifiez leurs informations de base et leur rôle, ou activez, désactivez et supprimez un compte.</p>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Adresse e-mail</th>
                            <th scope="col">Téléphone</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?: '—' }}</td>
                                <td>{{ $user->roleLabel() }}</td>
                                <td>
                                    @if ($user->isActive())
                                        <span class="badge text-bg-success">Actif</span>
                                    @else
                                        <span class="badge text-bg-danger">Désactivé</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                        @if ($user->isActive())
                                            @unless ($user->is(auth()->user()))
                                                <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" class="d-inline" onsubmit="return confirm('Désactiver ce compte utilisateur ? L’utilisateur ne pourra plus se connecter.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Désactiver</button>
                                                </form>
                                            @endunless
                                        @else
                                            <form method="POST" action="{{ route('admin.users.activate', $user) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success">Activer</button>
                                            </form>
                                        @endif
                                        @unless ($user->is(auth()->user()))
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Supprimer ce compte utilisateur ? Cette action est définitive.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
