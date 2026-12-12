<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationCvController extends Controller
{
    public function download(Request $request, Application $application): StreamedResponse
    {
        $application->loadMissing(['jobOffer.company']);

        abort_unless($application->isCvDownloadableBy($request->user()), 404);

        if (! $application->cv_path || ! Storage::disk('local')->exists($application->cv_path)) {
            abort(404);
        }

        $candidate = $application->user;
        $filename = 'cv-'.Str::slug($candidate?->first_name.' '.$candidate?->last_name);
        $filename = trim($filename, '-') ?: 'cv-candidat';
        $filename .= '.'.pathinfo($application->cv_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($application->cv_path, $filename);
    }
}
