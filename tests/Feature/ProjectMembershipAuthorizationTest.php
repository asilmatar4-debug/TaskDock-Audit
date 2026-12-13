<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMembershipAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;
    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->other = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user', 'created_by' => $this->owner->id]);
        $this->project = $this->owner->projects()->create(['title' => 'Original', 'status' => 'active']);
    }

    private function assertManagementDenied(string $redirect): void
    {
        $this->project->members()->attach($this->user->id);
        $candidate = User::factory()->create(['role' => 'user', 'created_by' => $this->owner->id]);
        foreach (['projectuser.create', 'projectuser.unassignUsers'] as $name) {
            $this->from(route('dashboard'))->get(route($name, $this->project))->assertRedirect($redirect);
        }
        $this->from(route('dashboard'))->post(route('projectuser.store', $this->project),
            ['users' => [$candidate->id]])->assertRedirect($redirect);
        $this->from(route('dashboard'))->delete(route('projectuser.unassign', $this->project),
            ['users' => [$this->user->id]])->assertRedirect($redirect);
        $this->assertSame([$this->user->id], $this->project->members->modelKeys());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->assertManagementDenied(route('login'));
    }

    public function test_regular_user_is_denied_management(): void
    {
        $this->actingAs($this->user);
        $this->assertManagementDenied(route('dashboard'));
    }

    public function test_owner_can_open_membership_forms(): void
    {
        $responses = [
            $this->actingAs($this->owner)->get(route('projectuser.create', $this->project)),
            $this->get(route('projectuser.unassignUsers', $this->project)),
        ];
        $this->assertSame([200, 200], array_map(fn ($response) => $response->status(), $responses));
    }

    public function test_owner_can_add_managed_user(): void
    {
        $this->actingAs($this->owner)->post(route('projectuser.store', $this->project), ['users' => [$this->user->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_user', ['project_id' => $this->project->id, 'user_id' => $this->user->id]);
    }

    public function test_owner_can_remove_member(): void
    {
        $this->project->members()->attach($this->user->id);
        $this->actingAs($this->owner)->delete(route('projectuser.unassign', $this->project), ['users' => [$this->user->id]])->assertRedirect(route('projects.index'));
        $this->assertDatabaseMissing('project_user', ['project_id' => $this->project->id, 'user_id' => $this->user->id]);
    }

    public function test_unrelated_admin_cannot_open_membership_forms(): void
    {
        $responses = [
            $this->actingAs($this->other)->get(route('projectuser.create', $this->project)),
            $this->get(route('projectuser.unassignUsers', $this->project)),
        ];
        $this->assertSame([403, 403], array_map(fn ($response) => $response->status(), $responses));
    }

    public function test_unrelated_admin_cannot_add_member(): void
    {
        $response = $this->actingAs($this->other)->post(route('projectuser.store', $this->project), ['users' => [$this->user->id]]);
        $this->assertDatabaseMissing('project_user', ['project_id' => $this->project->id, 'user_id' => $this->user->id]);
        $response->assertForbidden();
    }

    public function test_unrelated_admin_cannot_remove_member(): void
    {
        $this->project->members()->attach($this->user->id);
        $response = $this->actingAs($this->other)->delete(route('projectuser.unassign', $this->project), ['users' => [$this->user->id]]);
        $this->assertDatabaseHas('project_user', ['project_id' => $this->project->id, 'user_id' => $this->user->id]);
        $response->assertForbidden();
    }

    public function test_owner_cannot_add_unrelated_user(): void
    {
        $target = User::factory()->create(['role' => 'user', 'created_by' => $this->other->id]);
        $response = $this->actingAs($this->owner)->post(route('projectuser.store', $this->project), ['users' => [$target->id]]);
        $this->assertDatabaseCount('project_user', 0);
        $response->assertSessionHasErrors('users.0');
    }
}
