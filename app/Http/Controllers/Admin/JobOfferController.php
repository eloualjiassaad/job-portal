<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JobOfferController extends Controller
{
    public function index(): View
    {
        return view('admin.offers.index', [
            'offers' => JobOffer::with(['company', 'category'])
                ->latest()
                ->get(),
        ]);
    }

    public function show(JobOffer $jobOffer): View
    {
        return view('admin.offers.show', [
            'offer' => $jobOffer->load(['company', 'category']),
        ]);
    }

    public function unpublish(JobOffer $jobOffer): RedirectResponse
    {
        if (! $jobOffer->isPublished()) {
            return $this->redirectToIndexWithError('Cette offre est déjà dépubliée.');
        }

        $jobOffer->update(['is_published' => false]);

        return redirect()
            ->route('admin.offers.index')
            ->with('success', 'L’offre a été dépubliée. Elle n’est plus visible par les candidats.');
    }

    public function republish(JobOffer $jobOffer): RedirectResponse
    {
        if ($jobOffer->isPublished()) {
            return $this->redirectToIndexWithError('Cette offre est déjà publiée.');
        }

        $jobOffer->update(['is_published' => true]);

        return redirect()
            ->route('admin.offers.index')
            ->with('success', 'L’offre a été republiée.');
    }

    public function destroy(JobOffer $jobOffer): RedirectResponse
    {
        if ($jobOffer->applications()->exists()) {
            return redirect()
                ->route('admin.offers.index')
                ->with('error', 'Cette offre a déjà reçu des candidatures et ne peut pas être supprimée.');
        }

        $jobOffer->delete();

        return redirect()
            ->route('admin.offers.index')
            ->with('success', 'L’offre d’emploi a été supprimée.');
    }

    private function redirectToIndexWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.offers.index')
            ->with('error', $message);
    }
}
