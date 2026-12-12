<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CandidateProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->candidateProfileOrCreate();

        return view('candidate.profile.edit', [
            'user' => $request->user(),
            'profile' => $profile,
            'skills' => $profile->skills()->orderBy('name')->get(),
            'experiences' => $profile->experiences()->orderByDesc('start_date')->get(),
            'educations' => $profile->educations()->orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfileOrCreate();

        $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        if ($request->hasFile('photo')) {
            if ($profile->photo_path) {
                Storage::disk('public')->delete($profile->photo_path);
            }

            $profile->photo_path = $request->file('photo')->store('candidate-photos', 'public');
        }

        if ($request->hasFile('cv')) {
            if ($profile->cv_path) {
                Storage::disk('local')->delete($profile->cv_path);
            }

            $profile->cv_path = $request->file('cv')->store('candidate-cvs', 'local');
        }

        $profile->save();

        return redirect()
            ->route('candidate.profile.edit')
            ->with('success', 'Votre profil a été mis à jour.');
    }

    public function downloadCv(Request $request): StreamedResponse
    {
        $profile = $request->user()->candidateProfile;

        if (! $profile?->cv_path || ! Storage::disk('local')->exists($profile->cv_path)) {
            abort(404);
        }

        $filename = 'cv-'.Str::slug($request->user()->first_name.' '.$request->user()->last_name);
        $filename = trim($filename, '-') ?: 'cv-candidat';
        $filename .= '.'.pathinfo($profile->cv_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($profile->cv_path, $filename);
    }
}
