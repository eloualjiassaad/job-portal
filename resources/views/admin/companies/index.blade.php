@extends('layouts.app')

@section('title', 'Validation des entreprises')

@section('content')
    <h1 class="h3 mb-3">Validation des entreprises</h1>
    <p class="text-muted mb-4">Approuvez, refusez ou révoquez la validation des entreprises. Seules les entreprises approuvées peuvent publier des offres visibles par les candidats.</p>

    <div class="card">
        <div class="card-body">
            @if ($companies->isEmpty())
                <p class="text-muted mb-0">Aucune entreprise enregistrée.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Entreprise</th>
                                <th scope="col">Recruteur</th>
                                <th scope="col">Secteur d’activité</th>
                                <th scope="col">Site web</th>
                                <th scope="col">Statut de validation</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($companies as $company)
                                <tr>
                                    <td>
                                        <span>{{ $company->name }}</span>
                                        @if ($company->description)
                                            <span class="d-block text-muted small">{{ $company->description }}</span>
                                        @endif
                                        @if ($company->address)
                                            <span class="d-block text-muted small">{{ $company->address }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $company->user->first_name }} {{ $company->user->last_name }}</td>
                                    <td>{{ $company->sector ?: '—' }}</td>
                                    <td>
                                        @if ($company->website)
                                            <a href="{{ $company->website }}" target="_blank" rel="noopener">{{ $company->website }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $company->validationStatusBadgeClass() }}">
                                            {{ $company->validationStatusLabel() }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            @if ($company->validation_status === \App\Models\Company::STATUS_PENDING)
                                                <form method="POST" action="{{ route('admin.companies.reject', $company) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Refuser</button>
                                                </form>
                                            @endif
                                            @if ($company->validation_status === \App\Models\Company::STATUS_APPROVED)
                                                <form method="POST" action="{{ route('admin.companies.revoke', $company) }}" class="d-inline" onsubmit="return confirm('Révoquer la validation de cette entreprise ? Ses offres ne seront plus visibles par les candidats.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Révoquer la validation</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.companies.approve', $company) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Approuver</button>
                                                </form>
                                            @endif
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
