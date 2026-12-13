<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectOwnerRelationshipTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $owner): Project
    {
        return Project::create([
            'user_id' => $owner->id,
            'title' => 'Ownership test',
            'status' => 'active',
        ]);
    }

    public function test_project_owner_uses_user_id_foreign_key(): void
    {
        $this->assertSame('user_id', (new Project)->owner()->getForeignKeyName());
    }

    public function test_project_belongs_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner)->fresh();

        $this->assertSame($owner->id, $project->owner?->id);
    }

    public function test_user_can_retrieve_owned_projects(): void
    {
        $owner = User::factory()->create();
        $first = $this->createProject($owner);
        $second = $this->createProject($owner);
        $this->createProject(User::factory()->create());

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $owner->fresh()->projects->modelKeys()
        );
    }

    public function test_projects_resolve_their_respective_owners(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $a = $this->createProject($second);
        $b = $this->createProject($first);

        $this->assertSame(
            [$second->id, $first->id],
            [$a->fresh()->owner?->id, $b->fresh()->owner?->id]
        );
    }

    public function test_project_owner_can_be_eager_loaded(): void
    {
        $owner = User::factory()->create();
        $project = Project::with('owner')->findOrFail($this->createProject($owner)->id);

        $this->assertTrue($project->relationLoaded('owner'));
        $this->assertSame($owner->id, $project->owner?->id);
    }

    public function test_project_member_is_not_the_project_owner(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'user']);
        $project = $this->createProject($owner);
        $project->members()->attach($member->id);
        $project->refresh();

        $this->assertTrue($project->members->contains($member));
        $this->assertSame($owner->id, $project->user_id);
        $this->assertSame($owner->id, $project->owner?->id);
    }
}
