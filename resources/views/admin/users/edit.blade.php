@extends('layouts.app')

@section('title', 'Modifier un utilisateur')

@section('content')
    <div class="row justify-content-center">
        <div class="col">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h3 mb-4">Modifier l’utilisateur</h1>

                    <form method="POST" action="{{ route('admin.users.update', $user) }}" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">Prénom</label>
                                <input id="first_name" name="first_name" type="text" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $user->first_name) }}" required>
                                @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Nom</label>
                                <input id="last_name" name="last_name" type="text" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $user->last_name) }}" required>
                                @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Adresse e-mail</label>
                            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Téléphone <span class="text-muted">(optionnel)</span></label>
                            <input id="phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="role" class="form-label">Rôle</label>
                            @if ($user->is(auth()->user()))
                                <select id="role" class="form-select" disabled>
                                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" selected>{{ \App\Models\User::roleLabelFor(\App\Models\User::ROLE_ADMIN) }}</option>
                                </select>
                                <input type="hidden" name="role" value="{{ \App\Models\User::ROLE_ADMIN }}">
                                <div class="form-text">Vous ne pouvez pas retirer votre propre rôle administrateur.</div>
                            @else
                                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                    @foreach (\App\Models\User::ROLES as $role)
                                        <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ \App\Models\User::roleLabelFor($role) }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary">Enregistrer</button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
