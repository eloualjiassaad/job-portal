<?php

namespace Tests\Feature\Admin;

use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_category_and_see_it_in_the_list(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Informatique',
            ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('job_categories', ['name' => 'Informatique']);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Informatique');
    }

    public function test_admin_can_edit_a_category(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Informatique']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Informatique');

        $response = $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->patch(route('admin.categories.update', $category), [
                'name' => 'Technologies de l’information',
            ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('job_categories', [
            'id' => $category->id,
            'name' => 'Technologies de l’information',
        ]);
        $this->assertDatabaseMissing('job_categories', ['name' => 'Informatique']);
    }

    public function test_category_name_is_required_and_unique(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Informatique']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['name' => 'Informatique'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, JobCategory::query()->where('name', 'Informatique')->count());

        // Keeping the same name while editing must remain allowed.
        $this->actingAs($admin)
            ->patch(route('admin.categories.update', $category), ['name' => 'Informatique'])
            ->assertSessionHasNoErrors();

        $other = JobCategory::factory()->create(['name' => 'Santé']);

        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $other))
            ->patch(route('admin.categories.update', $other), ['name' => 'Informatique'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('job_categories', ['id' => $other->id, 'name' => 'Santé']);
    }

    public function test_admin_can_delete_a_category(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Informatique']);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('job_categories', ['id' => $category->id]);
    }

    public function test_admin_sees_an_empty_state_when_no_category_exists(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Aucune catégorie enregistrée.');
    }

    public function test_non_admin_users_cannot_manage_categories(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Informatique']);

        foreach ([User::factory()->candidate()->create(), User::factory()->recruiter()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.categories.store'), ['name' => 'Santé'])->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.edit', $category))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.categories.update', $category), ['name' => 'Santé'])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.categories.destroy', $category))->assertForbidden();
        }

        $this->assertDatabaseHas('job_categories', ['id' => $category->id, 'name' => 'Informatique']);
        $this->assertDatabaseMissing('job_categories', ['name' => 'Santé']);
    }

    public function test_guest_is_redirected_from_category_management(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Informatique']);

        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.create'))->assertRedirect(route('login'));
        $this->post(route('admin.categories.store'), ['name' => 'Santé'])->assertRedirect(route('login'));
        $this->get(route('admin.categories.edit', $category))->assertRedirect(route('login'));
        $this->patch(route('admin.categories.update', $category), ['name' => 'Santé'])->assertRedirect(route('login'));
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('login'));

        $this->assertDatabaseHas('job_categories', ['id' => $category->id, 'name' => 'Informatique']);
    }
}
