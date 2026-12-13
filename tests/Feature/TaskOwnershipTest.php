<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;
    private User $user;
    private Project $project;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->other = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user', 'created_by' => $this->owner->id]);
        $this->project = $this->owner->projects()->create(['title' => 'Original', 'status' => 'active']);
        $this->task = Task::create(['created_by' => $this->owner->id, 'title' => 'Original'] + $this->payload());
    }

    private function payload(): array
    {
        return [
            'title' => 'Updated',
            'status' => 'pending',
            'priority' => 'medium',
            'project_id' => $this->project->id,
            'assigned_to' => $this->user->id,
        ];
    }

    private function assertManagementDenied(string $redirect): void
    {
        $this->from(route('dashboard'))->get(route('tasks.edit', $this->task))->assertRedirect($redirect);
        $this->from(route('dashboard'))->put(route('tasks.update', $this->task), $this->payload())->assertRedirect($redirect);
        $this->from(route('dashboard'))->delete(route('tasks.destroy', $this->task))->assertRedirect($redirect);
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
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
        $this->actingAs($this->owner)->get(route('tasks.edit', $this->task))->assertOk()->assertViewIs('tasks.edit');
    }

    public function test_owner_can_update(): void
    {
        $this->actingAs($this->owner)->put(route('tasks.update', $this->task), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', ['id' => $this->task->id] + $this->payload());
    }

    public function test_owner_can_delete(): void
    {
        $this->actingAs($this->owner)->delete(route('tasks.destroy', $this->task))->assertRedirect(route('tasks.index'));
        $this->assertModelMissing($this->task);
    }

    public function test_unrelated_admin_cannot_edit(): void
    {
        $this->actingAs($this->other)->get(route('tasks.edit', $this->task))->assertForbidden();
    }

    public function test_unrelated_admin_cannot_update(): void
    {
        $response = $this->actingAs($this->other)->put(route('tasks.update', $this->task), $this->payload());
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
        $response->assertForbidden();
    }

    public function test_unrelated_admin_cannot_delete(): void
    {
        $response = $this->actingAs($this->other)->delete(route('tasks.destroy', $this->task));
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
        $response->assertForbidden();
    }

    public function test_cannot_create_task_in_unrelated_project(): void
    {
        $project = $this->other->projects()->create(['title' => 'Other', 'status' => 'active']);
        $response = $this->actingAs($this->owner)->post(route('tasks.store'), ['project_id' => $project->id] + $this->payload());
        $this->assertDatabaseCount('tasks', 1);
        $response->assertSessionHasErrors('project_id');
    }

    public function test_cannot_transfer_to_unrelated_project(): void
    {
        $target = $this->other->projects()->create(['title' => 'Other', 'status' => 'active']);
        $response = $this->actingAs($this->owner)->put(route('tasks.update', $this->task),
            ['project_id' => $target->id] + $this->payload());
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
        $response->assertSessionHasErrors('project_id');
    }

    public function test_cannot_assign_to_unrelated_user(): void
    {
        $target = User::factory()->create(['role' => 'user', 'created_by' => $this->other->id]);
        $response = $this->actingAs($this->owner)->put(route('tasks.update', $this->task),
            ['assigned_to' => $target->id] + $this->payload());
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
        $response->assertSessionHasErrors('assigned_to');
    }

    public function test_owner_can_self_assign(): void
    {
        $this->actingAs($this->owner)->post(route('tasks.store'), ['assigned_to' => $this->owner->id] + $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', ['title' => 'Updated', 'assigned_to' => $this->owner->id]);
    }

    public function test_user_sees_only_assigned_tasks(): void
    {
        Task::create(['created_by' => $this->owner->id, 'assigned_to' => $this->owner->id] + $this->payload());
        $this->actingAs($this->user)->get(route('tasks.mytasks'))->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => $tasks->modelKeys() === [$this->task->id]);
    }

    public function test_creatorless_task_cannot_be_updated(): void
    {
        $this->task->update(['created_by' => null]);
        $response = $this->actingAs($this->owner)->put(route('tasks.update', $this->task), $this->payload());
        $this->assertDatabaseHas('tasks', $this->task->getAttributes());
        $response->assertForbidden();
    }
}
