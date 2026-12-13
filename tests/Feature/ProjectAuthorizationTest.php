<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Project $project;

    private const UPDATE = [
        'title' => 'Updated project',
        'description' => 'Updated description',
        'status' => 'completed',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->project = $this->admin->projects()->create([
            'title' => 'Original project',
            'description' => 'Original description',
            'status' => 'active',
        ]);
    }

    public function test_guest_cannot_open_project_edit_form(): void
    {
        $this->get(route('projects.edit', $this->project))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_update_project(): void
    {
        $response = $this->put(route('projects.update', $this->project), self::UPDATE);

        $this->assertProjectUnchanged();
        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_open_project_edit_form(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->from(route('dashboard'))
            ->get(route('projects.edit', $this->project))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_regular_user_cannot_update_project(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $response = $this->actingAs($user)->from(route('dashboard'))
            ->put(route('projects.update', $this->project), self::UPDATE);

        $this->assertProjectUnchanged();
        $response->assertRedirect(route('dashboard'))->assertSessionHas('error');
    }

    public function test_admin_can_open_project_edit_form(): void
    {
        $this->actingAs($this->admin)->get(route('projects.edit', $this->project))
            ->assertOk()
            ->assertViewIs('projects.edit')
            ->assertViewHas('project', fn (Project $project) => $project->is($this->project));
    }

    public function test_admin_can_update_project(): void
    {
        $this->actingAs($this->admin)
            ->put(route('projects.update', $this->project), self::UPDATE)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', self::UPDATE + [
            'id' => $this->project->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_project_edit_route_has_required_middleware(): void
    {
        $this->assertProjectMiddleware('projects.edit');
    }

    public function test_project_update_route_has_required_middleware(): void
    {
        $this->assertProjectMiddleware('projects.update');
    }

    private function assertProjectMiddleware(string $name): void
    {
        $route = app('router')->getRoutes()->getByName($name);
        $this->assertNotNull($route);
        $this->assertSame([], array_values(array_diff(['auth', 'admin'], $route->gatherMiddleware())),
            "Missing middleware on {$name}");
    }

    private function assertProjectUnchanged(): void
    {
        $this->assertDatabaseHas('projects', $this->project->only([
            'id', 'user_id', 'title', 'description', 'status',
        ]));
    }
}
