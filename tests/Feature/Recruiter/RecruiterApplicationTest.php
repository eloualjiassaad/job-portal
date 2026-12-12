<?php

namespace Tests\Feature\Recruiter;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruiterApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruiter_can_list_applications_received_for_their_offer(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
            'title' => 'Développeur web confirmé',
        ]);
        $otherOffer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
            'title' => 'Designer UX',
        ]);

        $candidate = User::factory()->candidate()->create([
            'first_name' => 'Camille',
            'last_name' => 'Morel',
        ]);
        Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
            'status' => Application::STATUS_SENT,
        ]);

        $otherCandidate = User::factory()->candidate()->create([
            'first_name' => 'Hugo',
            'last_name' => 'Petit',
        ]);
        Application::factory()->create([
            'user_id' => $otherCandidate->id,
            'job_offer_id' => $otherOffer->id,
        ]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applications.index', $offer))
            ->assertOk()
            ->assertSee('Développeur web confirmé')
            ->assertSee('Camille Morel')
            ->assertSee('Envoyée')
            ->assertDontSee('Hugo Petit');
    }

    public function test_recruiter_can_view_an_application_received_for_their_offer(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create([
            'company_id' => $recruiter->company->id,
            'title' => 'Développeur web confirmé',
        ]);

        $candidate = User::factory()->candidate()->create([
            'first_name' => 'Camille',
            'last_name' => 'Morel',
            'email' => 'camille.morel@example.com',
        ]);
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
            'cover_letter' => 'Je suis très motivée par ce poste.',
            'status' => Application::STATUS_UNDER_REVIEW,
        ]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applications.show', [$offer, $application]))
            ->assertOk()
            ->assertSee('Développeur web confirmé')
            ->assertSee('Camille Morel')
            ->assertSee('camille.morel@example.com')
            ->assertSee('En cours d’examen')
            ->assertSee('Je suis très motivée par ce poste.')
            ->assertSee($application->created_at->translatedFormat('d/m/Y'));
    }

    public function test_recruiter_cannot_view_applications_for_another_recruiters_offer(): void
    {
        $owner = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $owner->company->id]);
        $application = Application::factory()->create(['job_offer_id' => $offer->id]);

        $otherRecruiter = $this->recruiterWithCompany();
        $otherOffer = JobOffer::factory()->create(['company_id' => $otherRecruiter->company->id]);

        $this->actingAs($otherRecruiter)
            ->get(route('recruiter.applications.index', $offer))
            ->assertNotFound();
        $this->actingAs($otherRecruiter)
            ->get(route('recruiter.applications.show', [$offer, $application]))
            ->assertNotFound();
        // An application attached to another offer is not reachable under this offer's URL.
        $this->actingAs($otherRecruiter)
            ->get(route('recruiter.applications.show', [$otherOffer, $application]))
            ->assertNotFound();
    }

    public function test_recruiter_can_update_application_status_to_each_defined_status_and_the_candidate_sees_it(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $candidate = User::factory()->candidate()->create();
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
            'status' => Application::STATUS_SENT,
        ]);

        $labels = [
            Application::STATUS_SENT => 'Envoyée',
            Application::STATUS_UNDER_REVIEW => 'En cours d’examen',
            Application::STATUS_SHORTLISTED => 'Présélectionnée',
            Application::STATUS_INTERVIEW_SCHEDULED => 'Entretien planifié',
            Application::STATUS_ACCEPTED => 'Acceptée',
            Application::STATUS_REJECTED => 'Refusée',
        ];

        foreach ($labels as $status => $label) {
            $this->actingAs($recruiter)
                ->patch(route('recruiter.applications.update', [$offer, $application]), [
                    'status' => $status,
                ])
                ->assertRedirect(route('recruiter.applications.show', [$offer, $application]))
                ->assertSessionHas('success')
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('applications', [
                'id' => $application->id,
                'status' => $status,
            ]);

            $this->actingAs($candidate)
                ->get(route('candidate.applications.show', $application))
                ->assertOk()
                ->assertSee($label);
        }
    }

    public function test_an_invalid_application_status_is_rejected(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);
        $application = Application::factory()->create([
            'job_offer_id' => $offer->id,
            'status' => Application::STATUS_SENT,
        ]);

        $this->actingAs($recruiter)
            ->from(route('recruiter.applications.show', [$offer, $application]))
            ->patch(route('recruiter.applications.update', [$offer, $application]), [
                'status' => 'en_attente',
            ])
            ->assertRedirect(route('recruiter.applications.show', [$offer, $application]))
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_SENT,
        ]);
    }

    public function test_recruiter_cannot_update_an_application_of_another_recruiters_offer(): void
    {
        $owner = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $owner->company->id]);
        $application = Application::factory()->create([
            'job_offer_id' => $offer->id,
            'status' => Application::STATUS_SENT,
        ]);

        $otherRecruiter = $this->recruiterWithCompany();

        $this->actingAs($otherRecruiter)
            ->patch(route('recruiter.applications.update', [$offer, $application]), [
                'status' => Application::STATUS_ACCEPTED,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_SENT,
        ]);
    }

    public function test_application_cv_can_be_downloaded_by_the_owning_candidate_the_concerned_recruiter_and_an_admin(): void
    {
        Storage::fake('local');

        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $candidate = User::factory()->candidate()->create([
            'first_name' => 'Camille',
            'last_name' => 'Morel',
        ]);
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
            'cv_path' => 'application-cvs/cv.pdf',
        ]);
        Storage::disk('local')->put('application-cvs/cv.pdf', 'contenu du cv de candidature');

        foreach ([$candidate, $recruiter, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('applications.cv.download', $application))
                ->assertOk()
                ->assertDownload();
        }
    }

    public function test_application_cv_download_is_denied_for_unauthorized_users(): void
    {
        Storage::fake('local');

        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $candidate = User::factory()->candidate()->create();
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
            'cv_path' => 'application-cvs/cv.pdf',
        ]);
        Storage::disk('local')->put('application-cvs/cv.pdf', 'contenu du cv de candidature');

        $this->get(route('applications.cv.download', $application))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->candidate()->create())
            ->get(route('applications.cv.download', $application))
            ->assertNotFound();

        $otherRecruiter = $this->recruiterWithCompany();
        $this->actingAs($otherRecruiter)
            ->get(route('applications.cv.download', $application))
            ->assertNotFound();
    }

    public function test_application_cv_download_returns_not_found_when_the_file_is_missing(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->candidate()->create();
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'cv_path' => 'application-cvs/cv-absent.pdf',
        ]);

        $this->actingAs($candidate)
            ->get(route('applications.cv.download', $application))
            ->assertNotFound();
    }

    public function test_recruiter_and_candidate_can_download_the_application_cv_from_the_application_views(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $candidate = User::factory()->candidate()->create();
        $application = Application::factory()->create([
            'user_id' => $candidate->id,
            'job_offer_id' => $offer->id,
        ]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applications.show', [$offer, $application]))
            ->assertOk()
            ->assertSee('Télécharger le CV joint')
            ->assertSee(route('applications.cv.download', $application), false);

        $this->actingAs($candidate)
            ->get(route('candidate.applications.show', $application))
            ->assertOk()
            ->assertSee('Télécharger le CV joint')
            ->assertSee(route('applications.cv.download', $application), false);
    }

    public function test_recruiter_sees_an_empty_state_when_their_offer_has_no_application(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applications.index', $offer))
            ->assertOk()
            ->assertSee('Aucune candidature reçue pour cette offre pour le moment.');
    }

    public function test_recruiter_can_reach_the_received_applications_from_their_offer(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);

        $this->actingAs($recruiter)
            ->get(route('recruiter.offers.show', $offer))
            ->assertOk()
            ->assertSee('Voir les candidatures reçues')
            ->assertSee(route('recruiter.applications.index', $offer), false);
    }

    public function test_non_recruiters_cannot_access_received_applications(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);
        $application = Application::factory()->create(['job_offer_id' => $offer->id]);

        foreach ([User::factory()->candidate()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('recruiter.applications.index', $offer))->assertForbidden();
            $this->actingAs($user)->get(route('recruiter.applications.show', [$offer, $application]))->assertForbidden();
            $this->actingAs($user)->patch(route('recruiter.applications.update', [$offer, $application]), [
                'status' => Application::STATUS_ACCEPTED,
            ])->assertForbidden();
        }

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_SENT,
        ]);
    }

    public function test_guest_cannot_access_received_applications(): void
    {
        $recruiter = $this->recruiterWithCompany();
        $offer = JobOffer::factory()->create(['company_id' => $recruiter->company->id]);
        $application = Application::factory()->create(['job_offer_id' => $offer->id]);

        $this->get(route('recruiter.applications.index', $offer))->assertRedirect(route('login'));
        $this->get(route('recruiter.applications.show', [$offer, $application]))->assertRedirect(route('login'));
        $this->patch(route('recruiter.applications.update', [$offer, $application]), [
            'status' => Application::STATUS_ACCEPTED,
        ])->assertRedirect(route('login'));
    }

    private function recruiterWithCompany(string $validationStatus = Company::STATUS_APPROVED): User
    {
        $recruiter = User::factory()->recruiter()->create();
        $recruiter->company()->create([
            'name' => 'Acme SAS',
            'validation_status' => $validationStatus,
        ]);

        return $recruiter;
    }
}
