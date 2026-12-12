<?php

namespace Tests\Feature\Candidate;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_apply_to_a_visible_non_expired_offer_with_an_uploaded_cv_and_a_cover_letter(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        $offer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur web confirmé',
        ]);

        $response = $this->actingAs($candidate)->post(route('candidate.applications.store', $offer), [
            'cover_letter' => 'Bonjour, je suis motivé par ce poste.',
            'cv' => UploadedFile::fake()->create('mon-cv.pdf', 100, 'application/pdf'),
        ]);

        $application = Application::query()->firstOrFail();

        $response->assertRedirect(route('candidate.applications.show', $application));
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        $this->assertSame($candidate->id, $application->user_id);
        $this->assertSame($offer->id, $application->job_offer_id);
        $this->assertSame(Application::STATUS_SENT, $application->status);
        $this->assertSame('Bonjour, je suis motivé par ce poste.', $application->cover_letter);
        $this->assertNotNull($application->cv_path);
        Storage::disk('local')->assertExists($application->cv_path);
        Storage::disk('public')->assertMissing($application->cv_path);
    }

    public function test_candidate_can_view_the_application_form_for_a_visible_non_expired_offer(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        $offer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Développeur web confirmé',
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.create', $offer))
            ->assertOk()
            ->assertSee('Développeur web confirmé')
            ->assertSee('Acme SAS')
            ->assertSee('Lettre de motivation')
            ->assertSee('Envoyer ma candidature')
            ->assertSee(route('candidate.applications.store', $offer), false);
    }

    public function test_application_form_identifies_the_profile_cv_used_by_default(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $candidate->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv-du-profil.pdf',
        ]);
        Storage::disk('local')->put('candidate-cvs/cv-du-profil.pdf', 'contenu du cv du profil');

        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.create', $offer))
            ->assertOk()
            ->assertSee('Télécharger le CV de mon profil')
            ->assertSee(route('candidate.profile.cv'), false);
    }

    public function test_profile_cv_is_used_by_default_when_no_cv_is_uploaded(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $candidate->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv-du-profil.pdf',
        ]);
        Storage::disk('local')->put('candidate-cvs/cv-du-profil.pdf', 'contenu du cv du profil');

        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $offer), []);

        $application = Application::query()->firstOrFail();

        $response->assertRedirect(route('candidate.applications.show', $application))
            ->assertSessionHasNoErrors();
        $this->assertNull($application->cover_letter);
        $this->assertNotSame('candidate-cvs/cv-du-profil.pdf', $application->cv_path);
        Storage::disk('local')->assertExists($application->cv_path);
        $this->assertSame('contenu du cv du profil', Storage::disk('local')->get($application->cv_path));

        $this->actingAs($candidate)
            ->get(route('candidate.applications.create', $offer))
            ->assertRedirect(route('offers.show', $offer));
    }

    public function test_an_uploaded_cv_takes_precedence_over_the_profile_cv(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $candidate->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv-du-profil.pdf',
        ]);
        Storage::disk('local')->put('candidate-cvs/cv-du-profil.pdf', 'contenu du cv du profil');

        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $offer), [
                'cv' => UploadedFile::fake()->createWithContent('cv-specifique.pdf', 'contenu du cv specifique'),
            ])
            ->assertSessionHasNoErrors();

        $application = Application::query()->firstOrFail();

        $this->assertNotSame('candidate-cvs/cv-du-profil.pdf', $application->cv_path);
        $this->assertSame('contenu du cv specifique', Storage::disk('local')->get($application->cv_path));
    }

    public function test_application_cv_snapshot_is_not_changed_when_the_profile_cv_is_replaced(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $candidate = User::factory()->candidate()->create();
        $profile = $candidate->candidateProfile()->create([
            'cv_path' => 'candidate-cvs/cv-du-profil.pdf',
        ]);
        Storage::disk('local')->put($profile->cv_path, 'contenu du cv du profil');

        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $offer), [])
            ->assertSessionHasNoErrors();

        $application = Application::query()->firstOrFail();
        $applicationCvPath = $application->cv_path;

        $this->actingAs($candidate)
            ->patch(route('candidate.profile.update'), [
                'cv' => UploadedFile::fake()->createWithContent('nouveau-cv.pdf', 'contenu du nouveau cv'),
            ])
            ->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertNotSame($applicationCvPath, $profile->cv_path);
        Storage::disk('local')->assertExists($applicationCvPath);
        $this->assertSame('contenu du cv du profil', Storage::disk('local')->get($applicationCvPath));
    }

    public function test_applying_without_any_cv_is_rejected(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->from(route('candidate.applications.create', $offer))
            ->post(route('candidate.applications.store', $offer), [
                'cover_letter' => 'Bonjour.',
            ])
            ->assertRedirect(route('candidate.applications.create', $offer))
            ->assertSessionHasErrors(['cv']);

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_an_invalid_cv_file_is_rejected(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->from(route('candidate.applications.create', $offer))
            ->post(route('candidate.applications.store', $offer), [
                'cv' => UploadedFile::fake()->create('cv.exe', 10, 'application/x-msdownload'),
            ])
            ->assertRedirect(route('candidate.applications.create', $offer))
            ->assertSessionHasErrors(['cv']);

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_a_duplicate_application_is_rejected(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
        ]);

        $this->actingAs($candidate)
            ->from(route('offers.show', $offer))
            ->post(route('candidate.applications.store', $offer), [
                'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('offers.show', $offer))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_another_candidate_can_apply_to_the_same_offer(): void
    {
        Storage::fake('local');

        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $firstCandidate = User::factory()->candidate()->create();
        $secondCandidate = User::factory()->candidate()->create();

        foreach ([$firstCandidate, $secondCandidate] as $candidate) {
            $this->actingAs($candidate)
                ->post(route('candidate.applications.store', $offer), [
                    'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
                ])
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('applications', 2);
    }

    public function test_cannot_apply_to_an_expired_offer(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->expired()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.create', $offer))
            ->assertRedirect(route('offers.show', $offer))
            ->assertSessionHas('error');

        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $offer), [
                'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('offers.show', $offer))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_cannot_apply_to_a_non_visible_offer(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();

        $approvedCompany = Company::factory()->approved()->create();
        $unpublished = JobOffer::factory()->unpublished()->create(['company_id' => $approvedCompany->id]);

        $pendingCompany = Company::factory()->create();
        $pendingOffer = JobOffer::factory()->create(['company_id' => $pendingCompany->id]);

        $rejectedCompany = Company::factory()->rejected()->create();
        $rejectedOffer = JobOffer::factory()->create(['company_id' => $rejectedCompany->id]);

        foreach ([$unpublished, $pendingOffer, $rejectedOffer] as $offer) {
            $this->actingAs($candidate)
                ->get(route('candidate.applications.create', $offer))
                ->assertNotFound();

            $this->actingAs($candidate)
                ->post(route('candidate.applications.store', $offer), [
                    'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
                ])
                ->assertNotFound();
        }

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_guest_cannot_apply_or_view_applications(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->get(route('candidate.applications.create', $offer))->assertRedirect(route('login'));
        $this->post(route('candidate.applications.store', $offer))->assertRedirect(route('login'));
        $this->get(route('candidate.applications.index'))->assertRedirect(route('login'));

        $application = Application::factory()->create();
        $this->get(route('candidate.applications.show', $application))->assertRedirect(route('login'));
    }

    public function test_recruiter_and_admin_cannot_apply_or_view_candidate_applications(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);
        $application = Application::factory()->create();

        foreach ([User::factory()->recruiter()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('candidate.applications.create', $offer))->assertForbidden();
            $this->actingAs($user)->post(route('candidate.applications.store', $offer))->assertForbidden();
            $this->actingAs($user)->get(route('candidate.applications.index'))->assertForbidden();
            $this->actingAs($user)->get(route('candidate.applications.show', $application))->assertForbidden();
        }

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_candidate_can_list_and_view_only_their_own_applications_with_their_status(): void
    {
        $candidate = User::factory()->candidate()->create();
        $otherCandidate = User::factory()->candidate()->create();

        $company = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        $ownOffer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre de ma candidature',
        ]);
        $otherOffer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre d’un autre candidat',
        ]);

        $ownApplication = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $ownOffer->id,
            'cover_letter' => 'Ma lettre de motivation.',
            'status' => Application::STATUS_SENT,
        ]);
        Application::factory()->create([
            'user_id' => $otherCandidate->id,
            'job_offer_id' => $otherOffer->id,
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.index'))
            ->assertOk()
            ->assertSee('Offre de ma candidature')
            ->assertSee('Acme SAS')
            ->assertSee('Envoyée')
            ->assertDontSee('Offre d’un autre candidat');

        $this->actingAs($candidate)
            ->get(route('candidate.applications.show', $ownApplication))
            ->assertOk()
            ->assertSee('Offre de ma candidature')
            ->assertSee('Acme SAS')
            ->assertSee('Envoyée')
            ->assertSee('Ma lettre de motivation.')
            ->assertSee($ownApplication->created_at->translatedFormat('d/m/Y'));
    }

    public function test_candidate_without_application_sees_an_empty_state(): void
    {
        $candidate = User::factory()->candidate()->create();

        $this->actingAs($candidate)
            ->get(route('candidate.applications.index'))
            ->assertOk()
            ->assertSee('Aucune candidature pour le moment.');
    }

    public function test_candidate_cannot_view_another_candidates_application(): void
    {
        $owner = User::factory()->candidate()->create();
        $otherCandidate = User::factory()->candidate()->create();

        $application = Application::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherCandidate)
            ->get(route('candidate.applications.show', $application))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('candidate.applications.show', $application))
            ->assertOk();
    }

    public function test_applications_cannot_be_edited_or_withdrawn(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'cover_letter' => 'Lettre initiale.',
        ]);

        $this->actingAs($candidate)
            ->patch(route('candidate.applications.show', $application), [
                'cover_letter' => 'Lettre modifiée.',
            ])
            ->assertStatus(405);

        $this->actingAs($candidate)
            ->delete(route('candidate.applications.show', $application))
            ->assertStatus(405);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.show', $application))
            ->assertOk()
            ->assertDontSee('Retirer')
            ->assertDontSee('Modifier ma candidature');

        $application->refresh();
        $this->assertSame('Lettre initiale.', $application->cover_letter);
        $this->assertDatabaseHas('applications', ['id' => $application->id]);
    }

    public function test_candidate_sees_how_to_apply_on_a_visible_non_expired_offer(): void
    {
        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->get(route('offers.show', $offer))
            ->assertOk()
            ->assertDontSee(route('candidate.applications.create', $offer), false);

        $this->actingAs(User::factory()->recruiter()->create())
            ->get(route('offers.show', $offer))
            ->assertOk()
            ->assertDontSee(route('candidate.applications.create', $offer), false);

        $this->actingAs($candidate)
            ->get(route('offers.show', $offer))
            ->assertOk()
            ->assertSee('Postuler')
            ->assertSee(route('candidate.applications.create', $offer), false);
    }

    public function test_candidate_who_already_applied_sees_their_application_instead_of_the_form(): void
    {
        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
        ]);

        $this->actingAs($candidate)
            ->get(route('offers.show', $offer))
            ->assertOk()
            ->assertSee('Vous avez déjà postulé à cette offre.')
            ->assertSee(route('candidate.applications.show', $application), false)
            ->assertDontSee(route('candidate.applications.create', $offer), false);
    }

    public function test_candidate_sees_no_apply_action_on_an_expired_offer(): void
    {
        $candidate = User::factory()->candidate()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->expired()->create(['company_id' => $company->id]);

        $this->actingAs($candidate)
            ->get(route('offers.show', $offer))
            ->assertOk()
            ->assertDontSee(route('candidate.applications.create', $offer), false);
    }

    public function test_candidate_can_reach_their_applications_from_the_navigation_and_the_candidate_area(): void
    {
        $candidate = User::factory()->candidate()->create();

        $this->actingAs($candidate)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Mes candidatures')
            ->assertSee(route('candidate.applications.index'), false);

        $this->actingAs($candidate)
            ->get(route('candidate.dashboard'))
            ->assertOk()
            ->assertSee(route('candidate.applications.index'), false);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.index'))
            ->assertOk()
            ->assertSee('Mes candidatures');
    }
}
