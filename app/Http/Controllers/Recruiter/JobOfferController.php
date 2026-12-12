<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use App\Models\JobOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobOfferController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->company;

        return view('recruiter.offers.index', [
            'company' => $company,
            'offers' => $company
                ? $company->jobOffers()->with('category')->latest()->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->company) {
            return $this->redirectToCompanyProfile();
        }

        return view('recruiter.offers.form', [
            'offer' => new JobOffer,
            'title' => 'Créer une offre d’emploi',
            'action' => route('recruiter.offers.store'),
            'method' => 'POST',
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $request->user()->company;

        if (! $company) {
            return $this->redirectToCompanyProfile();
        }

        $validated = $this->validatedData($request, isCreation: true);
        $validated['is_published'] = true;

        $company->jobOffers()->create($validated);

        return redirect()
            ->route('recruiter.offers.index')
            ->with('success', 'L’offre d’emploi a été créée.');
    }

    public function show(Request $request, JobOffer $jobOffer): View
    {
        return view('recruiter.offers.show', [
            'offer' => $this->ownOffer($request, $jobOffer),
        ]);
    }

    public function edit(Request $request, JobOffer $jobOffer): View
    {
        return view('recruiter.offers.form', [
            'offer' => $this->ownOffer($request, $jobOffer),
            'title' => 'Modifier l’offre d’emploi',
            'action' => route('recruiter.offers.update', $jobOffer),
            'method' => 'PATCH',
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, JobOffer $jobOffer): RedirectResponse
    {
        $offer = $this->ownOffer($request, $jobOffer);

        // is_published is controlled by the administrator, never by this form.
        $offer->update($this->validatedData($request, isCreation: false));

        return redirect()
            ->route('recruiter.offers.index')
            ->with('success', 'L’offre d’emploi a été mise à jour.');
    }

    public function destroy(Request $request, JobOffer $jobOffer): RedirectResponse
    {
        $offer = $this->ownOffer($request, $jobOffer);

        if ($offer->applications()->exists()) {
            return redirect()
                ->route('recruiter.offers.index')
                ->with('error', 'Cette offre a déjà reçu des candidatures et ne peut pas être supprimée.');
        }

        $offer->delete();

        return redirect()
            ->route('recruiter.offers.index')
            ->with('success', 'L’offre d’emploi a été supprimée.');
    }

    private function ownOffer(Request $request, JobOffer $jobOffer): JobOffer
    {
        $company = $request->user()->company;

        abort_if($company === null || $jobOffer->company_id !== $company->id, 404);

        return $jobOffer;
    }

    private function redirectToCompanyProfile(): RedirectResponse
    {
        return redirect()
            ->route('company.edit')
            ->with('error', 'Complétez d’abord le profil de votre entreprise avant de créer une offre d’emploi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, bool $isCreation): array
    {
        $deadlineRules = ['required', 'date'];

        if ($isCreation) {
            $deadlineRules[] = 'after_or_equal:'.now()->toDateString();
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'required_skills' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'contract_type' => ['required', 'string', Rule::in(JobOffer::CONTRACT_TYPES)],
            'salary' => ['nullable', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'application_deadline' => $deadlineRules,
        ], [], [
            'title' => 'titre du poste',
            'description' => 'description',
            'required_skills' => 'compétences requises',
            'category_id' => 'catégorie d’emploi',
            'contract_type' => 'type de contrat',
            'salary' => 'salaire',
            'location' => 'localisation',
            'application_deadline' => 'date limite de candidature',
        ]);
    }
}
