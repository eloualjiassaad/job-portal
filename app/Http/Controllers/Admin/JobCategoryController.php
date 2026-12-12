<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => JobCategory::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new JobCategory,
            'title' => 'Créer une catégorie',
            'action' => route('admin.categories.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        JobCategory::create($this->validatedData($request));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'La catégorie d’emploi a été créée.');
    }

    public function edit(JobCategory $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'title' => 'Modifier la catégorie',
            'action' => route('admin.categories.update', $category),
            'method' => 'PATCH',
        ]);
    }

    public function update(Request $request, JobCategory $category): RedirectResponse
    {
        $category->update($this->validatedData($request, $category));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'La catégorie d’emploi a été mise à jour.');
    }

    public function destroy(JobCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'La catégorie d’emploi a été supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?JobCategory $category = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('job_categories', 'name')->ignore($category),
            ],
        ], [], [
            'name' => 'nom de la catégorie',
        ]);
    }
}
