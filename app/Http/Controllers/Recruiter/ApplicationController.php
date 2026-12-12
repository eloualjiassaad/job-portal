<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request, JobOffer $jobOffer): View
    {
        $offer = $this->ownOffer($request, $jobOffer);

        $applications = $offer->applications()
            ->with('user')
            ->latest()
            ->get();

        return view('recruiter.applications.index', [
            'offer' => $offer,
            'applications' => $applications,
        ]);
    }

    public function show(Request $request, JobOffer $jobOffer, Application $application): View
    {
        $application = $this->ownApplication($request, $jobOffer, $application);

        $application->load(['user', 'jobOffer']);

        return view('recruiter.applications.show', [
            'offer' => $application->jobOffer,
            'application' => $application,
            'statusLabels' => collect(Application::STATUSES)
                ->mapWithKeys(fn (string $status) => [$status => Application::statusLabelFor($status)])
                ->all(),
        ]);
    }

    public function update(Request $request, JobOffer $jobOffer, Application $application): RedirectResponse
    {
        $application = $this->ownApplication($request, $jobOffer, $application);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Application::STATUSES)],
        ], [], [
            'status' => 'statut',
        ]);

        $application->update($validated);

        return redirect()
            ->route('recruiter.applications.show', [$jobOffer, $application])
            ->with('success', 'Le statut de la candidature a été mis à jour.');
    }

    private function ownApplication(Request $request, JobOffer $jobOffer, Application $application): Application
    {
        $this->ownOffer($request, $jobOffer);

        abort_if($application->job_offer_id !== $jobOffer->id, 404);

        return $application;
    }

    private function ownOffer(Request $request, JobOffer $jobOffer): JobOffer
    {
        $company = $request->user()->company;

        abort_if($company === null || $jobOffer->company_id !== $company->id, 404);

        return $jobOffer;
    }
}
