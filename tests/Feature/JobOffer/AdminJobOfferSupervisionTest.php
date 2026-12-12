<?php

namespace Tests\Feature\JobOffer;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminJobOfferSupervisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_all_offers(): void
    {
        $approvedCompany = Company::factory()->approved()->create(['name' => 'Acme SAS']);
        JobOffer::factory()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre publiée visible',
        ]);
        JobOffer::factory()->unpublished()->create([
            'company_id' => $approvedCompany->id,
            'title' => 'Offre dépubliée supervisée',
        ]);

        $pendingCompany = Company::factory()->create(['name' => 'Entreprise en attente']);
        JobOffer::factory()->create([
            'company_id' => $pendingCompany->id,
            'title' => 'Offre d’une entreprise en attente',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.offers.index'))
            ->assertOk()
            ->assertSee('Offre publiée visible')
            ->assertSee('Offre dépubliée supervisée')
            ->assertSee('Offre d’une entreprise en attente')
            ->assertSee('Acme SAS')
            ->assertSee('Entreprise en attente');
    }

    public function test_admin_can_view_any_offer_detail(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->unpublished()->create([
            'company_id' => $company->id,
            'title' => 'Offre à superviser',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.offers.show', $offer))
            ->assertOk()
            ->assertSee('Offre à superviser')
            ->assertSee('Dépubliée');
    }

    public function test_admin_can_unpublish_an_offer_without_deleting_its_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'title' => 'Offre à dépublier',
        ]);
        $application = Application::factory()->create(['job_offer_id' => $offer->id]);

        $this->actingAs($admin)
            ->from(route('admin.offers.index'))
            ->patch(route('admin.offers.unpublish', $offer))
            ->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('job_offers', [
            'id' => $offer->id,
            'is_published' => false,
        ]);
        $this->assertDatabaseHas('applications', ['id' => $application->id]);

        $this->get(route('offers.index'))->assertDontSee('Offre à dépublier');
        $this->get(route('offers.show', $offer))->assertNotFound();
    }

    public function test_admin_can_republish_an_unpublished_offer(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->unpublished()->create([
            'company_id' => $company->id,
            'title' => 'Offre à republier',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.offers.republish', $offer))
            ->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('job_offers', [
            'id' => $offer->id,
            'is_published' => true,
        ]);

        $this->get(route('offers.show', $offer))->assertOk();
    }

    public function test_unpublishing_an_already_unpublished_offer_is_an_error(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->unpublished()->create(['company_id' => $company->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.offers.index'))
            ->patch(route('admin.offers.unpublish', $offer))
            ->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'is_published' => false]);
    }

    public function test_admin_can_delete_an_offer_without_applications(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.offers.destroy', $offer))
            ->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('job_offers', ['id' => $offer->id]);
    }

    public function test_deleting_an_offer_with_applications_is_blocked_for_the_admin(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);
        Application::factory()->create(['job_offer_id' => $offer->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.offers.index'))
            ->delete(route('admin.offers.destroy', $offer))
            ->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('error');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.offers.index'))
            ->assertSee('Cette offre a déjà reçu des candidatures et ne peut pas être supprimée.', false);

        $this->assertDatabaseHas('job_offers', ['id' => $offer->id]);
    }

    public function test_non_admin_users_cannot_supervise_offers(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        foreach ([User::factory()->candidate()->create(), User::factory()->recruiter()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.offers.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.offers.show', $offer))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.offers.unpublish', $offer))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.offers.republish', $offer))->assertForbidden();
            $this->actingAs($user)->delete(route('admin.offers.destroy', $offer))->assertForbidden();
        }

        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'is_published' => true]);
    }

    public function test_guest_is_redirected_from_offer_supervision(): void
    {
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create(['company_id' => $company->id]);

        $this->get(route('admin.offers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.offers.show', $offer))->assertRedirect(route('login'));
        $this->patch(route('admin.offers.unpublish', $offer))->assertRedirect(route('login'));
        $this->patch(route('admin.offers.republish', $offer))->assertRedirect(route('login'));
        $this->delete(route('admin.offers.destroy', $offer))->assertRedirect(route('login'));
    }

    public function test_deleting_a_category_in_use_detaches_it_from_offers(): void
    {
        // Behaviour defined by ticket 06 for the nullable category_id (ticket 05 note).
        $admin = User::factory()->admin()->create();
        $category = JobCategory::factory()->create(['name' => 'Informatique']);
        $company = Company::factory()->approved()->create();
        $offer = JobOffer::factory()->create([
            'company_id' => $company->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('job_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'category_id' => null]);
    }

    public function test_admin_can_reach_offer_supervision_from_the_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Supervision des offres')
            ->assertSee(route('admin.offers.index'), false);
    }
}
