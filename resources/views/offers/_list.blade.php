@forelse ($offers as $offer)
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <h2 class="h5 card-title mb-0">
                    <a href="{{ route('offers.show', $offer) }}" class="text-decoration-none">{{ $offer->title }}</a>
                </h2>
                <span class="badge text-bg-primary">{{ $offer->contractTypeLabel() }}</span>
            </div>
            <p class="text-muted small mt-2 mb-2">
                @if ($offer->company)
                    <a href="{{ route('companies.show', $offer->company) }}">{{ $offer->company->name }}</a>
                    @if ($offer->company->sector)
                        · {{ $offer->company->sector }}
                    @endif
                    ·
                @endif
                {{ $offer->location }}
                @if ($offer->category)
                    · {{ $offer->category->name }}
                @endif
            </p>
            @if ($offer->salary)
                <p class="mb-2">{{ $offer->salary }}</p>
            @endif
            <p class="small mb-0">
                Date limite de candidature : {{ $offer->application_deadline->translatedFormat('d/m/Y') }}
                @if ($offer->isExpired())
                    <span class="badge text-bg-danger">Expirée</span>
                @endif
            </p>
        </div>
    </div>
@empty
    <p class="text-muted mb-0">{{ $emptyMessage ?? 'Aucune offre disponible pour le moment.' }}</p>
@endforelse
