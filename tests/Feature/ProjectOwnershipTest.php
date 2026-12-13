<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectOwnershipTest extends TestCase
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

    private function payload(): array
    {
        return [
            'title' => 'Updated',
            'status' => 'active',
        ];
    }

    private function assertManagementDenied(string $redirect): void
    {
        $this->from(route('dashboard'))->get(route('projects.edit', $this->project))->assertRedirect($redirect);
        $this->from(route('dashboard'))->put(route('projects.update', $this->project), $this->payload())->assertRedirect($redirect);
        $this->from(route('dashboard'))->delete(route('projects.destroy', $this->project))->assertRedirect($redirect);
        $this->assertDatabaseHas('projects', $this->project->getAttributes());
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

    public function test_owner_can_open_edit_form(): void
    {
        $this->actingAs($this->owner)->get(route('projects.edit', $this->project))->assertOk()->assertViewIs('projects.edit');
    }

    public function test_owner_can_update(): void
    {
        $this->actingAs($this->owner)->put(route('projects.update', $this->project), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('projects', ['id' => $this->project->id] + $this->payload());
    }

    public function test_owner_can_delete(): void
    {
        $this->actingAs($this->owner)->delete(route('projects.destroy', $this->project))->assertRedirect(route('projects.index'));
        $this->assertModelMissing($this->project);
    }

    public function test_unrelated_admin_cannot_edit(): void
    {
        $this->actingAs($this->other)->get(route('projects.edit', $this->project))->assertForbidden();
    }

    public function test_unrelated_admin_cannot_update(): void
    {
        $response = $this->actingAs($this->other)->put(route('projects.update', $this->project), $this->payload());
        $this->assertDatabaseHas('projects', $this->project->getAttributes());
        $response->assertForbidden();
    }

    public function test_unrelated_admin_cannot_delete(): void
    {
        $response = $this->actingAs($this->other)->delete(route('projects.destroy', $this->project));
        $this->assertDatabaseHas('projects', $this->project->getAttributes());
        $response->assertForbidden();
    }

    public function test_owner_edit_preserves_ownership(): void
    {
        $this->actingAs($this->owner)->put(route('projects.update', $this->project), $this->payload())->assertSessionHasNoErrors();
        $this->assertSame($this->owner->id, $this->project->fresh()->user_id);
    }

    public function test_admin_lists_only_owned_projects(): void
    {
        $this->other->projects()->create(['title' => 'Other', 'status' => 'active']);
        $this->actingAs($this->owner)->get(route('projects.index'))->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$this->project->id]);
    }
}
