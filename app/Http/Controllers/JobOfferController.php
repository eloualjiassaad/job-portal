<?php

namespace App\Http\Controllers;

use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobOfferController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['nullable', 'string', Rule::in(JobOffer::CONTRACT_TYPES)],
            'company' => ['nullable', 'string', 'max:255'],
            'sector' => ['nullable', 'string', 'max:255'],
        ]);

        $keyword = trim($validated['keyword'] ?? '');
        $location = trim($validated['location'] ?? '');
        $contractType = $validated['contract_type'] ?? '';
        $company = trim($validated['company'] ?? '');
        $sector = trim($validated['sector'] ?? '');

        $filters = [
            'keyword' => $keyword,
            'location' => $location,
            'contract_type' => $contractType,
            'company' => $company,
            'sector' => $sector,
        ];

        $likeContainsPattern = fn (string $value): string => '%'.addcslashes($value, '%_\\').'%';

        $offers = JobOffer::visible()
            ->with(['company', 'category'])
            ->when($keyword !== '', function (Builder $query) use ($keyword, $likeContainsPattern): void {
                $like = $likeContainsPattern($keyword);
                $query->where(function (Builder $query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('required_skills', 'like', $like);
                });
            })
            ->when($location !== '', fn (Builder $query): Builder => $query->where('location', 'like', $likeContainsPattern($location)))
            ->when($contractType !== '', fn (Builder $query): Builder => $query->where('contract_type', $contractType))
            ->when($company !== '', function (Builder $query) use ($company, $likeContainsPattern): void {
                $query->whereHas('company', fn (Builder $companyQuery): Builder => $companyQuery->where('name', 'like', $likeContainsPattern($company)));
            })
            ->when($sector !== '', function (Builder $query) use ($sector, $likeContainsPattern): void {
                $query->whereHas('company', fn (Builder $companyQuery): Builder => $companyQuery->where('sector', 'like', $likeContainsPattern($sector)));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('offers.index', [
            'offers' => $offers,
            'filters' => $filters,
            'hasActiveFilters' => $keyword !== ''
                || $location !== ''
                || $contractType !== ''
                || $company !== ''
                || $sector !== '',
        ]);
    }

    public function show(Request $request, JobOffer $jobOffer): View
    {
        $offer = JobOffer::visible()
            ->with(['company', 'category'])
            ->findOrFail($jobOffer->id);

        $candidateApplication = $request->user()?->isCandidate()
            ? $offer->applicationForCandidate($request->user())
            : null;

        return view('offers.show', [
            'offer' => $offer,
            'candidateApplication' => $candidateApplication,
        ]);
    }
}
