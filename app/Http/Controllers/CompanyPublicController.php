<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\View\View;

class CompanyPublicController extends Controller
{
    public function show(Company $company): View
    {
        abort_unless($company->isApproved(), 404);

        return view('companies.show', [
            'company' => $company,
            'offers' => $company->jobOffers()
                ->visible()
                ->with('category')
                ->latest()
                ->get(),
        ]);
    }
}
