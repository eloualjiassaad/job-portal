<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CandidateSkillController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfileOrCreate();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('candidate_skills', 'name')
                    ->where(fn ($query) => $query->where('candidate_profile_id', $profile->id)),
            ],
        ], [], [
            'name' => 'compétence',
        ]);

        $profile->skills()->create($validated);

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'La compétence a été ajoutée.');
    }

    public function destroy(Request $request, int $skill): RedirectResponse
    {
        $profile = $request->user()->candidateProfileOrCreate();

        $profile->skills()->findOrFail($skill)->delete();

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'La compétence a été supprimée.');
    }
}
