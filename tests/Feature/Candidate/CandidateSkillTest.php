<?php

namespace Tests\Feature\Candidate;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateSkillTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_add_a_skill(): void
    {
        $user = User::factory()->candidate()->create();

        $response = $this->actingAs($user)->post(route('candidate.skills.store'), [
            'name' => 'Laravel',
        ]);

        $response->assertRedirect(route('candidate.profile.edit'));
        $response->assertSessionHas('success');

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertDatabaseHas('candidate_skills', [
            'candidate_profile_id' => $profile->id,
            'name' => 'Laravel',
        ]);
    }

    public function test_skill_name_is_required_and_unique_for_the_profile(): void
    {
        $user = User::factory()->candidate()->create();

        $this->actingAs($user)
            ->from(route('candidate.profile.edit'))
            ->post(route('candidate.skills.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($user)
            ->post(route('candidate.skills.store'), ['name' => 'PHP'])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->from(route('candidate.profile.edit'))
            ->post(route('candidate.skills.store'), ['name' => 'PHP'])
            ->assertSessionHasErrors('name');

        $profile = $user->candidateProfile()->firstOrFail();
        $this->assertSame(1, $profile->skills()->where('name', 'PHP')->count());
    }

    public function test_candidate_can_remove_their_own_skill(): void
    {
        $user = User::factory()->candidate()->create();
        $profile = $user->candidateProfile()->create();
        $skill = $profile->skills()->create(['name' => 'Laravel']);

        $response = $this->actingAs($user)->delete(route('candidate.skills.destroy', $skill));

        $response->assertRedirect(route('candidate.profile.edit'));
        $this->assertDatabaseMissing('candidate_skills', ['id' => $skill->id]);
    }

    public function test_candidate_cannot_remove_another_candidates_skill(): void
    {
        $owner = User::factory()->candidate()->create();
        $ownerProfile = $owner->candidateProfile()->create();
        $skill = $ownerProfile->skills()->create(['name' => 'Laravel']);

        $otherCandidate = User::factory()->candidate()->create();

        $this->actingAs($otherCandidate)
            ->delete(route('candidate.skills.destroy', $skill))
            ->assertNotFound();

        $this->assertDatabaseHas('candidate_skills', ['id' => $skill->id]);
    }

    public function test_recruiter_cannot_manage_candidate_skills(): void
    {
        $this->actingAs(User::factory()->recruiter()->create())
            ->post(route('candidate.skills.store'), ['name' => 'Laravel'])
            ->assertForbidden();
    }
}
