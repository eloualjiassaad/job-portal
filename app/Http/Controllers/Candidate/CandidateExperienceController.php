<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\CandidateExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CandidateExperienceController extends Controller
{
    public function create(): View
    {
        return view('candidate.profile.experiences.form', [
            'experience' => new CandidateExperience,
            'title' => 'Ajouter une expérience',
            'action' => route('candidate.experiences.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfileOrCreate();

        $profile->experiences()->create($this->validatedData($request));

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'L’expérience professionnelle a été ajoutée.');
    }

    public function edit(Request $request, int $experience): View
    {
        $experience = $request->user()->candidateProfileOrCreate()
            ->experiences()
            ->findOrFail($experience);

        return view('candidate.profile.experiences.form', [
            'experience' => $experience,
            'title' => 'Modifier l’expérience',
            'action' => route('candidate.experiences.update', $experience),
            'method' => 'PATCH',
        ]);
    }

    public function update(Request $request, int $experience): RedirectResponse
    {
        $experience = $request->user()->candidateProfileOrCreate()
            ->experiences()
            ->findOrFail($experience);

        $experience->update($this->validatedData($request));

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'L’expérience professionnelle a été mise à jour.');
    }

    public function destroy(Request $request, int $experience): RedirectResponse
    {
        $experience = $request->user()->candidateProfileOrCreate()
            ->experiences()
            ->findOrFail($experience);

        $experience->delete();

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'L’expérience professionnelle a été supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'title' => 'intitulé du poste',
            'company' => 'entreprise',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
            'description' => 'description',
        ]);
    }
}
