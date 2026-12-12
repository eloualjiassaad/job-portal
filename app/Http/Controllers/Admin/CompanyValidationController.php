<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CompanyValidationController extends Controller
{
    public function index(): View
    {
        return view('admin.companies.index', [
            'companies' => Company::with('user')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function approve(Company $company): RedirectResponse
    {
        if ($company->isApproved()) {
            return $this->redirectToIndexWithError('Cette entreprise est déjà approuvée.');
        }

        return $this->updateStatus($company, Company::STATUS_APPROVED, 'L’entreprise a été approuvée.');
    }

    public function reject(Company $company): RedirectResponse
    {
        if ($company->validation_status !== Company::STATUS_PENDING) {
            return $this->redirectToIndexWithError('Seule une entreprise en attente peut être refusée. Pour retirer la validation d’une entreprise approuvée, utilisez « Révoquer la validation ».');
        }

        return $this->updateStatus($company, Company::STATUS_REJECTED, 'L’entreprise a été refusée.');
    }

    public function revoke(Company $company): RedirectResponse
    {
        if (! $company->isApproved()) {
            return $this->redirectToIndexWithError('Seule la validation d’une entreprise approuvée peut être révoquée.');
        }

        return $this->updateStatus($company, Company::STATUS_REJECTED, 'La validation de l’entreprise a été révoquée.');
    }

    private function updateStatus(Company $company, string $status, string $message): RedirectResponse
    {
        $company->update(['validation_status' => $status]);

        return redirect()
            ->route('admin.companies.index')
            ->with('success', $message);
    }

    private function redirectToIndexWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.companies.index')
            ->with('error', $message);
    }
}
