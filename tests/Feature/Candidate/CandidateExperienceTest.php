<?php

namespace Tests\Feature\Candidate;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_open_the_experience_creation_form(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)
            ->get(route('candidate.experiences.create'))
            ->assertOk()
            ->assertSee('Ajouter une expérience');
    }

    public function test_candidate_can_add_an_experience(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->post(route('candidate.experiences.store'), [
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2020-01-15',
            'end_date' => '2022-06-30',
            'description' => 'Développement d’applications Laravel.',
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertDatabaseHas('candidate_experiences', [
            'candidate_profile_id' => $profile->id,
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2020-01-15',
            'end_date' => '2022-06-30',
        ]);
    }

    public function test_an_experience_without_end_date_is_a_current_position(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)->post(route('candidate.experiences.store'), [
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2023-03-01',
        ])->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $experience = $profile->experiences()->firstOrFail();

        $this->assertNull($experience->end_date);

        $this->actingAs($user)
            ->get(route('candidate.profile.edit'))
            ->assertSee('En cours');
    }

    public function test_an_experience_submitted_with_an_empty_end_date_is_a_current_position(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)->post(route('candidate.experiences.store'), [
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2023-03-01',
            'end_date' => '',
            'description' => '',
        ])->assertSessionHasNoErrors();

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertNull($profile->experiences()->firstOrFail()->end_date);
    }

    public function test_experience_fields_are_validated(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)
            ->from(route('candidate.experiences.create'))
            ->post(route('candidate.experiences.store'), [
                'title' => '',
                'company' => '',
                'start_date' => '',
                'end_date' => '2020-01-01',
            ]);

        $response->assertRedirect(route('candidate.experiences.create'));
        $response->assertSessionHasErrors(['title', 'company', 'start_date']);

        $response = $this->actingAs($user)
            ->from(route('candidate.experiences.create'))
            ->post(route('candidate.experiences.store'), [
                'title' => 'Développeur web',
                'company' => 'Acme',
                'start_date' => '2022-01-01',
                'end_date' => '2021-01-01',
            ]);

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('candidate_experiences', 0);
    }

    public function test_candidate_can_edit_their_own_experience(): void
    {
        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create();
        $experience = $profile->experiences()->create([
            'title' => 'Développeur junior',
            'company' => 'Acme',
            'start_date' => '2020-01-01',
        ]);

        $this->actingAs($user)
            ->get(route('candidate.experiences.edit', $experience))
            ->assertOk()
            ->assertSee('Développeur junior')
            ->assertSee('Acme');

        $response = $this->actingAs($user)->patch(route('candidate.experiences.update', $experience), [
            'title' => 'Développeur confirmé',
            'company' => 'Acme',
            'start_date' => '2020-01-01',
            'end_date' => '2024-12-31',
            'description' => 'Nouvelles responsabilités.',
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHasNoErrors();

        $experience->refresh();
        $this->assertSame('Développeur confirmé', $experience->title);
        $this->assertSame('2024-12-31', $experience->end_date->toDateString());
    }

    public function test_candidate_can_remove_their_own_experience(): void
    {
        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create();
        $experience = $profile->experiences()->create([
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2020-01-01',
        ]);

        $response = $this->actingAs($user)->delete(route('candidate.experiences.destroy', $experience));

        $response->assertRedirect(route('candidate.profile.edit'));
        $this->assertDatabaseMissing('candidate_experiences', ['id' => $experience->id]);
    }

    public function test_candidate_cannot_manage_another_candidates_experience(): void
    {
        $owner = User::factory()->candidate()->create();
        $ownerProfile = $owner->candidateProfile()->create();
        $experience = $ownerProfile->experiences()->create([
            'title' => 'Développeur web',
            'company' => 'Acme',
            'start_date' => '2020-01-01',
        ]);

        $otherCandidate = User::factory()->candidate()->create();

        $this->actingAs($otherCandidate)
            ->get(route('candidate.experiences.edit', $experience))
            ->assertNotFound();

        $this->actingAs($otherCandidate)
            ->patch(route('candidate.experiences.update', $experience), [
                'title' => 'Poste modifié',
                'company' => 'Acme',
                'start_date' => '2020-01-01',
            ])
            ->assertNotFound();

        $this->actingAs($otherCandidate)
            ->delete(route('candidate.experiences.destroy', $experience))
            ->assertNotFound();

        $experience->refresh();
        $this->assertSame('Développeur web', $experience->title);
    }

    public function test_recruiter_cannot_access_experience_management(): void
    {
        $this->actingAs(User::factory()->recruiter()->create())
            ->get(route('candidate.experiences.create'))
            ->assertForbidden();
    }
}
