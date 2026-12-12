@extends('layouts.app')

@section('title', 'Catégories d’emploi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0">Catégories d’emploi</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-outline-primary">Créer une catégorie</a>
    </div>
    <p class="text-muted mb-4">Les catégories peuvent être associées à une offre d’emploi (association optionnelle).</p>

    <div class="card">
        <div class="card-body">
            @if ($categories->isEmpty())
                <p class="text-muted mb-0">Aucune catégorie enregistrée.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Nom</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr>
                                    <td>{{ $category->name }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Supprimer cette catégorie d’emploi ?');">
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
