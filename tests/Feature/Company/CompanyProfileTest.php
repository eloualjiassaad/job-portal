<?php

namespace Tests\Feature\Company;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruiter_can_open_their_company_profile_form(): void
    {
        $user = User::factory()->recruiter()->create();

        $this->actingAs($user)
            ->get(route('company.edit'))
            ->assertOk()
            ->assertSee('Mon entreprise');
    }

    public function test_recruiter_can_create_their_company_profile(): void
    {
        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)->patch(route('company.update'), [
            'name' => 'Acme SAS',
            'description' => 'Une entreprise de démonstration.',
            'address' => '12 rue des Lilas, 75000 Paris',
            'website' => 'https://acme.example.com',
            'sector' => 'Informatique',
        ]);

        $response->assertRedirect(route('company.edit'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Acme SAS',
            'description' => 'Une entreprise de démonstration.',
            'address' => '12 rue des Lilas, 75000 Paris',
            'website' => 'https://acme.example.com',
            'sector' => 'Informatique',
            'validation_status' => Company::STATUS_PENDING,
        ]);
    }

    public function test_company_name_is_required(): void
    {
        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)
            ->from(route('company.edit'))
            ->patch(route('company.update'), [
                'name' => '',
                'sector' => 'Informatique',
            ]);

        $response->assertRedirect(route('company.edit'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_recruiter_can_edit_their_company_without_creating_a_second_one(): void
    {
        $user = User::factory()->recruiter()->create();
        $user->company()->create([
            'name' => 'Ancien nom',
            'validation_status' => Company::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)->patch(route('company.update'), [
            'name' => 'Nouveau nom',
            'sector' => 'Santé',
        ]);

        $response->assertRedirect(route('company.edit'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Nouveau nom',
            'sector' => 'Santé',
        ]);
    }

    public function test_company_page_displays_existing_information_and_validation_status(): void
    {
        $user = User::factory()->recruiter()->create();
        $user->company()->create([
            'name' => 'Acme SAS',
            'sector' => 'Informatique',
            'validation_status' => Company::STATUS_PENDING,
        ]);

        $this->actingAs($user)
            ->get(route('company.edit'))
            ->assertOk()
            ->assertSee('Acme SAS')
            ->assertSee('En attente');
    }

    public function test_recruiter_can_upload_a_logo_on_the_public_disk(): void
    {
        Storage::fake('public');

        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)->patch(route('company.update'), [
            'name' => 'Acme SAS',
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ]);

        $response->assertRedirect(route('company.edit'));
        $response->assertSessionHasNoErrors();

        $company = $user->company()->firstOrFail();
        $this->assertNotNull($company->logo_path);
        Storage::disk('public')->assertExists($company->logo_path);
    }

    public function test_logo_and_website_are_validated(): void
    {
        Storage::fake('public');

        $user = User::factory()->recruiter()->create();

        $response = $this->actingAs($user)
            ->from(route('company.edit'))
            ->patch(route('company.update'), [
                'name' => 'Acme SAS',
                'logo' => UploadedFile::fake()->create('logo.txt', 10, 'text/plain'),
                'website' => 'pas-une-url',
            ]);

        $response->assertRedirect(route('company.edit'));
        $response->assertSessionHasErrors(['logo', 'website']);
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_replacing_the_logo_removes_the_previous_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->recruiter()->create();
        $company = $user->company()->create([
            'name' => 'Acme SAS',
            'logo_path' => 'company-logos/ancien-logo.png',
            'validation_status' => Company::STATUS_PENDING,
        ]);
        Storage::disk('public')->put($company->logo_path, 'ancien logo');

        $this->actingAs($user)->patch(route('company.update'), [
            'name' => 'Acme SAS',
            'logo' => UploadedFile::fake()->image('nouveau-logo.png', 100, 100),
        ])->assertSessionHasNoErrors();

        $company->refresh();
        Storage::disk('public')->assertMissing('company-logos/ancien-logo.png');
        Storage::disk('public')->assertExists($company->logo_path);
    }

    public function test_candidate_and_admin_cannot_access_the_company_profile(): void
    {
        $this->actingAs(User::factory()->candidate()->create())
            ->get(route('company.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('company.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->candidate()->create())
            ->patch(route('company.update'), ['name' => 'Acme SAS'])
            ->assertForbidden();

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_guest_is_redirected_from_the_company_profile(): void
    {
        $this->get(route('company.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_recruiter_cannot_manage_another_recruiters_company(): void
    {
        $other = User::factory()->recruiter()->create();
        $other->company()->create([
            'name' => 'Entreprise de quelqu’un d’autre',
            'validation_status' => Company::STATUS_APPROVED,
        ]);

        $recruiter = User::factory()->recruiter()->create();

        $this->actingAs($recruiter)->patch(route('company.update'), [
            'name' => 'Ma propre entreprise',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', [
            'user_id' => $other->id,
            'name' => 'Entreprise de quelqu’un d’autre',
            'validation_status' => Company::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('companies', [
            'user_id' => $recruiter->id,
            'name' => 'Ma propre entreprise',
        ]);
    }

    public function test_recruiter_cannot_set_the_validation_status_or_owner_through_the_form(): void
    {
        $other = User::factory()->recruiter()->create();
        $recruiter = User::factory()->recruiter()->create();

        $this->actingAs($recruiter)->patch(route('company.update'), [
            'name' => 'Acme SAS',
            'validation_status' => Company::STATUS_APPROVED,
            'user_id' => $other->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', [
            'user_id' => $recruiter->id,
            'name' => 'Acme SAS',
            'validation_status' => Company::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('companies', ['user_id' => $other->id]);
    }

    public function test_editing_an_approved_company_preserves_its_validation_status(): void
    {
        $user = User::factory()->recruiter()->create();
        $user->company()->create([
            'name' => 'Acme SAS',
            'validation_status' => Company::STATUS_APPROVED,
        ]);

        $this->actingAs($user)->patch(route('company.update'), [
            'name' => 'Acme renommée',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Acme renommée',
            'validation_status' => Company::STATUS_APPROVED,
        ]);
    }

    public function test_recruiter_is_guided_to_complete_their_company_after_registration(): void
    {
        $response = $this->post('/inscription/recruteur', [
            'first_name' => 'Marie',
            'last_name' => 'Martin',
            'email' => 'marie.martin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('company.edit'));
        $this->assertAuthenticated();
    }

    public function test_recruiter_can_reach_their_company_from_the_recruiter_area(): void
    {
        $user = User::factory()->recruiter()->create();

        $this->actingAs($user)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Mon entreprise')
            ->assertSee(route('company.edit'), false);
    }
}
