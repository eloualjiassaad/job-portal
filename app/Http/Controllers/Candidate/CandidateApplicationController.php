<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobOffer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CandidateApplicationController extends Controller
{
    public function create(Request $request, JobOffer $jobOffer): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfCannotApply($request, $jobOffer)) {
            return $redirect;
        }

        return view('candidate.applications.create', [
            'offer' => $jobOffer,
            'hasProfileCv' => $this->profileCvPath($request) !== null,
        ]);
    }

    public function store(Request $request, JobOffer $jobOffer): RedirectResponse
    {
        if ($redirect = $this->redirectIfCannotApply($request, $jobOffer)) {
            return $redirect;
        }

        $offer = $jobOffer;

        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [], [
            'cover_letter' => 'lettre de motivation',
            'cv' => 'CV',
        ]);

        $cvPath = $this->resolveApplicationCvPath($request);

        try {
            $application = $request->user()->applications()->create([
                'job_offer_id' => $offer->id,
                'cv_path' => $cvPath,
                'cover_letter' => $validated['cover_letter'] ?? null,
                'status' => Application::STATUS_SENT,
            ]);
        } catch (UniqueConstraintViolationException) {
            // A concurrent submission won the race: keep a single application
            // and do not leave the just-stored CV copy orphaned.
            Storage::disk('local')->delete($cvPath);

            return redirect()
                ->route('offers.show', $offer)
                ->with('error', 'Vous avez déjà postulé à cette offre.');
        }

        return redirect()
            ->route('candidate.applications.show', $application)
            ->with('success', 'Votre candidature a été envoyée.');
    }

    public function index(Request $request): View
    {
        $applications = $request->user()->applications()
            ->with(['jobOffer.company'])
            ->latest()
            ->get();

        return view('candidate.applications.index', [
            'applications' => $applications,
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        $application = $this->ownApplication($request, $application);

        $application->load(['jobOffer.company']);

        return view('candidate.applications.show', [
            'application' => $application,
            'offer' => $application->jobOffer,
        ]);
    }

    private function redirectIfCannotApply(Request $request, JobOffer $jobOffer): ?RedirectResponse
    {
        abort_unless($jobOffer->isVisibleToCandidates(), 404);

        if ($jobOffer->isExpired()) {
            return redirect()
                ->route('offers.show', $jobOffer)
                ->with('error', 'La date limite de candidature est dépassée : cette offre ne peut plus recevoir de candidature.');
        }

        if ($jobOffer->applicationForCandidate($request->user()) !== null) {
            return redirect()
                ->route('offers.show', $jobOffer)
                ->with('error', 'Vous avez déjà postulé à cette offre.');
        }

        return null;
    }

    private function ownApplication(Request $request, Application $application): Application
    {
        abort_if($application->user_id !== $request->user()->id, 404);

        return $application;
    }

    private function profileCvPath(Request $request): ?string
    {
        $path = $request->user()->candidateProfile?->cv_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return $path;
    }

    private function resolveApplicationCvPath(Request $request): string
    {
        if ($request->hasFile('cv')) {
            return $request->file('cv')->store('application-cvs', 'local');
        }

        $profileCvPath = $this->profileCvPath($request);

        if ($profileCvPath === null) {
            throw ValidationException::withMessages([
                'cv' => 'Veuillez joindre un CV à votre candidature.',
            ]);
        }

        $extension = pathinfo($profileCvPath, PATHINFO_EXTENSION);
        $cvPath = 'application-cvs/'.Str::uuid().($extension ? '.'.$extension : '');

        Storage::disk('local')->copy($profileCvPath, $cvPath);

        return $cvPath;
    }
}
