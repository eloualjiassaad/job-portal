<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(Request $request): View
    {
        return view('company.edit', [
            'company' => $request->user()->company ?? new Company,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'sector' => ['nullable', 'string', 'max:255'],
        ], [], [
            'name' => 'nom de l’entreprise',
            'logo' => 'logo',
            'description' => 'description',
            'address' => 'adresse',
            'website' => 'site web',
            'sector' => 'secteur d’activité',
        ]);

        $company = $request->user()->company()->firstOrNew();

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }

            $validated['logo_path'] = $request->file('logo')->store('company-logos', 'public');
        }

        unset($validated['logo']);

        $company->fill($validated);

        if (! $company->exists) {
            $company->validation_status = Company::STATUS_PENDING;
        }

        $company->save();

        return redirect()
            ->route('company.edit')
            ->with('success', 'Le profil de votre entreprise a été mis à jour.');
    }
}
