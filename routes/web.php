<?php

use App\Http\Controllers\Admin\CompanyValidationController;
use App\Http\Controllers\Admin\JobCategoryController;
use App\Http\Controllers\Admin\JobOfferController as AdminJobOfferController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApplicationCvController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Candidate\CandidateApplicationController;
use App\Http\Controllers\Candidate\CandidateEducationController;
use App\Http\Controllers\Candidate\CandidateExperienceController;
use App\Http\Controllers\Candidate\CandidateProfileController;
use App\Http\Controllers\Candidate\CandidateSkillController;
use App\Http\Controllers\CompanyPublicController;
use App\Http\Controllers\JobOfferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Recruiter\ApplicationController as RecruiterApplicationController;
use App\Http\Controllers\Recruiter\CompanyController;
use App\Http\Controllers\Recruiter\JobOfferController as RecruiterJobOfferController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/offres', [JobOfferController::class, 'index'])->name('offers.index');
Route::get('/offres/{jobOffer}', [JobOfferController::class, 'show'])->name('offers.show');
Route::get('/entreprises/{company}', [CompanyPublicController::class, 'show'])->name('companies.show');

Route::middleware('guest')->group(function () {
    Route::get('/inscription/candidat', [RegisteredUserController::class, 'createCandidate'])->name('register.candidate');
    Route::post('/inscription/candidat', [RegisteredUserController::class, 'storeCandidate'])->name('register.candidate.store');

    Route::get('/inscription/recruteur', [RegisteredUserController::class, 'createRecruiter'])->name('register.recruiter');
    Route::post('/inscription/recruteur', [RegisteredUserController::class, 'storeRecruiter'])->name('register.recruiter.store');

    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/candidatures/{application}/cv', [ApplicationCvController::class, 'download'])->name('applications.cv.download');

    Route::get('/mon-compte', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/mon-compte', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:candidate')->group(function () {
        Route::view('/espace-candidat', 'dashboards.candidate')->name('candidate.dashboard');

        Route::get('/profil-candidat', [CandidateProfileController::class, 'edit'])->name('candidate.profile.edit');
        Route::patch('/profil-candidat', [CandidateProfileController::class, 'update'])->name('candidate.profile.update');
        Route::get('/profil-candidat/cv', [CandidateProfileController::class, 'downloadCv'])->name('candidate.profile.cv');

        Route::post('/profil-candidat/competences', [CandidateSkillController::class, 'store'])->name('candidate.skills.store');
        Route::delete('/profil-candidat/competences/{skill}', [CandidateSkillController::class, 'destroy'])->name('candidate.skills.destroy');

        Route::get('/profil-candidat/experiences/creer', [CandidateExperienceController::class, 'create'])->name('candidate.experiences.create');
        Route::post('/profil-candidat/experiences', [CandidateExperienceController::class, 'store'])->name('candidate.experiences.store');
        Route::get('/profil-candidat/experiences/{experience}/modifier', [CandidateExperienceController::class, 'edit'])->name('candidate.experiences.edit');
        Route::patch('/profil-candidat/experiences/{experience}', [CandidateExperienceController::class, 'update'])->name('candidate.experiences.update');
        Route::delete('/profil-candidat/experiences/{experience}', [CandidateExperienceController::class, 'destroy'])->name('candidate.experiences.destroy');

        Route::get('/profil-candidat/formations/creer', [CandidateEducationController::class, 'create'])->name('candidate.educations.create');
        Route::post('/profil-candidat/formations', [CandidateEducationController::class, 'store'])->name('candidate.educations.store');
        Route::get('/profil-candidat/formations/{education}/modifier', [CandidateEducationController::class, 'edit'])->name('candidate.educations.edit');
        Route::patch('/profil-candidat/formations/{education}', [CandidateEducationController::class, 'update'])->name('candidate.educations.update');
        Route::delete('/profil-candidat/formations/{education}', [CandidateEducationController::class, 'destroy'])->name('candidate.educations.destroy');

        Route::get('/offres/{jobOffer}/candidature', [CandidateApplicationController::class, 'create'])->name('candidate.applications.create');
        Route::post('/offres/{jobOffer}/candidature', [CandidateApplicationController::class, 'store'])->name('candidate.applications.store');
        Route::get('/mes-candidatures', [CandidateApplicationController::class, 'index'])->name('candidate.applications.index');
        Route::get('/mes-candidatures/{application}', [CandidateApplicationController::class, 'show'])->name('candidate.applications.show');
    });

    Route::middleware('role:recruiter')->group(function () {
        Route::view('/espace-recruteur', 'dashboards.recruiter')->name('recruiter.dashboard');

        Route::get('/entreprise', [CompanyController::class, 'edit'])->name('company.edit');
        Route::patch('/entreprise', [CompanyController::class, 'update'])->name('company.update');

        Route::get('/mes-offres', [RecruiterJobOfferController::class, 'index'])->name('recruiter.offers.index');
        Route::get('/mes-offres/creer', [RecruiterJobOfferController::class, 'create'])->name('recruiter.offers.create');
        Route::post('/mes-offres', [RecruiterJobOfferController::class, 'store'])->name('recruiter.offers.store');
        Route::get('/mes-offres/{jobOffer}', [RecruiterJobOfferController::class, 'show'])->name('recruiter.offers.show');
        Route::get('/mes-offres/{jobOffer}/modifier', [RecruiterJobOfferController::class, 'edit'])->name('recruiter.offers.edit');
        Route::patch('/mes-offres/{jobOffer}', [RecruiterJobOfferController::class, 'update'])->name('recruiter.offers.update');
        Route::delete('/mes-offres/{jobOffer}', [RecruiterJobOfferController::class, 'destroy'])->name('recruiter.offers.destroy');

        Route::get('/mes-offres/{jobOffer}/candidatures', [RecruiterApplicationController::class, 'index'])->name('recruiter.applications.index');
        Route::get('/mes-offres/{jobOffer}/candidatures/{application}', [RecruiterApplicationController::class, 'show'])->name('recruiter.applications.show');
        Route::patch('/mes-offres/{jobOffer}/candidatures/{application}', [RecruiterApplicationController::class, 'update'])->name('recruiter.applications.update');
    });

    Route::middleware('role:admin')->group(function () {
        Route::view('/administration', 'dashboards.admin')->name('admin.dashboard');

        Route::get('/administration/entreprises', [CompanyValidationController::class, 'index'])->name('admin.companies.index');
        Route::patch('/administration/entreprises/{company}/approuver', [CompanyValidationController::class, 'approve'])->name('admin.companies.approve');
        Route::patch('/administration/entreprises/{company}/refuser', [CompanyValidationController::class, 'reject'])->name('admin.companies.reject');
        Route::patch('/administration/entreprises/{company}/revoquer', [CompanyValidationController::class, 'revoke'])->name('admin.companies.revoke');

        Route::get('/administration/categories', [JobCategoryController::class, 'index'])->name('admin.categories.index');
        Route::get('/administration/categories/creer', [JobCategoryController::class, 'create'])->name('admin.categories.create');
        Route::post('/administration/categories', [JobCategoryController::class, 'store'])->name('admin.categories.store');
        Route::get('/administration/categories/{category}/modifier', [JobCategoryController::class, 'edit'])->name('admin.categories.edit');
        Route::patch('/administration/categories/{category}', [JobCategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/administration/categories/{category}', [JobCategoryController::class, 'destroy'])->name('admin.categories.destroy');

        Route::get('/administration/offres', [AdminJobOfferController::class, 'index'])->name('admin.offers.index');
        Route::get('/administration/offres/{jobOffer}', [AdminJobOfferController::class, 'show'])->name('admin.offers.show');
        Route::patch('/administration/offres/{jobOffer}/depublier', [AdminJobOfferController::class, 'unpublish'])->name('admin.offers.unpublish');
        Route::patch('/administration/offres/{jobOffer}/republier', [AdminJobOfferController::class, 'republish'])->name('admin.offers.republish');
        Route::delete('/administration/offres/{jobOffer}', [AdminJobOfferController::class, 'destroy'])->name('admin.offers.destroy');

        Route::get('/administration/utilisateurs', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/administration/utilisateurs/{user}/modifier', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::patch('/administration/utilisateurs/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::patch('/administration/utilisateurs/{user}/activer', [UserController::class, 'activate'])->name('admin.users.activate');
        Route::patch('/administration/utilisateurs/{user}/desactiver', [UserController::class, 'deactivate'])->name('admin.users.deactivate');
        Route::delete('/administration/utilisateurs/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
    });
});
