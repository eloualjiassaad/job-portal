<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\CandidateEducation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CandidateEducationController extends Controller
{
    public function create(): View
    {
        return view('candidate.profile.educations.form', [
            'education' => new CandidateEducation,
            'title' => 'Ajouter une formation',
            'action' => route('candidate.educations.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfileOrCreate();

        $profile->educations()->create($this->validatedData($request));

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'La formation a été ajoutée.');
    }

    public function edit(Request $request, int $education): View
    {
        $education = $request->user()->candidateProfileOrCreate()
            ->educations()
            ->findOrFail($education);

        return view('candidate.profile.educations.form', [
            'education' => $education,
            'title' => 'Modifier la formation',
            'action' => route('candidate.educations.update', $education),
            'method' => 'PATCH',
        ]);
    }

    public function update(Request $request, int $education): RedirectResponse
    {
        $education = $request->user()->candidateProfileOrCreate()
            ->educations()
            ->findOrFail($education);

        $education->update($this->validatedData($request));

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'La formation a été mise à jour.');
    }

    public function destroy(Request $request, int $education): RedirectResponse
    {
        $education = $request->user()->candidateProfileOrCreate()
            ->educations()
            ->findOrFail($education);

        $education->delete();

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'La formation a été supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'diploma' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'diploma' => 'diplôme',
            'institution' => 'établissement',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
            'description' => 'description',
        ]);
    }
}
