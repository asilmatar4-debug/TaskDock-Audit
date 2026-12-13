<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $managed;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->managed = User::factory()->create(['role' => 'user', 'created_by' => $this->admin->id]);
    }

    private function registration(): array
    {
        return [
            'name' => 'New Account',
            'email' => 'new@example.test',
            'password' => 'ExamplePass123!',
            'password_confirmation' => 'ExamplePass123!',
        ];
    }

    private function assertValidCreation(string $role): void
    {
        $this->actingAs($this->admin)
            ->post(route('adminspace.store'), $this->registration() + ['role' => $role])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('adminspace.create'));

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.test',
            'role' => $role,
            'created_by' => $this->admin->id,
        ]);
    }

    private function assertValidUpdate(string $role): void
    {
        $this->actingAs($this->admin)->put(route('adminspace.update', $this->managed), [
            'name' => 'Updated Account',
            'email' => $this->managed->email,
            'role' => $role,
        ])->assertSessionHasNoErrors()->assertRedirect(route('adminspace.index'));

        $this->assertSame('Updated Account', $this->managed->refresh()->name);
        $this->assertSame($role, $this->managed->role);
        $this->assertSame($this->admin->id, $this->managed->created_by);
    }

    private function assertInvalidCreation(array $fields): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('adminspace.store'), $this->registration() + $fields);

        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
        $response->assertRedirect()->assertSessionHasErrors('role');
    }

    private function assertInvalidUpdate(array $fields): void
    {
        $response = $this->actingAs($this->admin)->put(route('adminspace.update', $this->managed),
            ['name' => 'Rejected Change', 'email' => $this->managed->email] + $fields);

        $this->assertDatabaseHas('users', $this->managed->only('id', 'name', 'email', 'role'));
        $response->assertRedirect()->assertSessionHasErrors('role');
    }

    public function test_admin_can_create_regular_user(): void
    {
        $this->assertValidCreation('user');
    }

    public function test_admin_can_create_administrator(): void
    {
        $this->assertValidCreation('admin');
    }

    public function test_admin_can_promote_managed_user(): void
    {
        $this->assertValidUpdate('admin');
    }

    public function test_admin_can_demote_managed_administrator(): void
    {
        $this->managed->update(['role' => 'admin']);
        $this->assertValidUpdate('user');
    }

    public function test_admin_can_preserve_existing_role(): void
    {
        $this->assertValidUpdate('user');
    }

    public function test_creation_rejects_invalid_role(): void
    {
        $this->assertInvalidCreation(['role' => 'unsupported']);
    }

    public function test_creation_requires_role(): void
    {
        $this->assertInvalidCreation([]);
    }

    public function test_update_rejects_invalid_role(): void
    {
        $this->assertInvalidUpdate(['role' => 'unsupported']);
    }

    public function test_update_requires_role(): void
    {
        $this->assertInvalidUpdate([]);
    }

    public function test_role_rejects_non_string_values(): void
    {
        $this->assertInvalidCreation(['role' => ['user']]);
    }

    public function test_role_rejects_unsupported_capitalization(): void
    {
        $this->assertInvalidUpdate(['role' => 'Admin']);
    }

    public function test_guest_cannot_manage_user_roles(): void
    {
        $this->post(route('adminspace.store'), $this->registration() + ['role' => 'admin'])
            ->assertRedirect(route('login'));
        $this->put(route('adminspace.update', $this->managed),
            $this->managed->only('name', 'email') + ['role' => 'admin'])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
        $this->assertSame('user', $this->managed->fresh()->role);
    }

    public function test_regular_user_cannot_create_administrators(): void
    {
        $this->actingAs($this->managed)->from(route('dashboard'))
            ->post(route('adminspace.store'), $this->registration() + ['role' => 'admin'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_regular_user_cannot_change_roles(): void
    {
        $this->actingAs($this->managed)->from(route('dashboard'))
            ->put(route('adminspace.update', $this->managed), $this->managed->only('name', 'email') + ['role' => 'admin'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->assertSame('user', $this->managed->fresh()->role);
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $this->actingAs($this->managed)->patch(route('profile.update'), [
            'name' => 'Profile Change',
            'email' => $this->managed->email,
            'role' => 'admin',
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $this->assertSame('Profile Change', $this->managed->refresh()->name);
        $this->assertSame('user', $this->managed->role);
    }

    public function test_public_registration_creates_regular_user(): void
    {
        $this->post(route('register'), $this->registration())
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('user', User::where('email', 'new@example.test')->firstOrFail()->role);
    }

    public function test_registration_cannot_select_administrator_role(): void
    {
        $this->post(route('register'), $this->registration() + ['role' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('user', User::where('email', 'new@example.test')->firstOrFail()->role);
    }

    public function test_admin_cannot_change_unrelated_account_role(): void
    {
        $other = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($other)->put(route('adminspace.update', $this->managed),
            $this->managed->only('name', 'email') + ['role' => 'admin']);
        $this->assertSame('user', $this->managed->fresh()->role);
        $response->assertForbidden();
    }

    public function test_admin_cannot_change_own_role_through_adminspace(): void
    {
        $response = $this->actingAs($this->admin)->put(route('adminspace.update', $this->admin),
            $this->admin->only('name', 'email') + ['role' => 'user']);
        $this->assertSame('admin', $this->admin->fresh()->role);
        $response->assertForbidden();
    }

    public function test_admin_cannot_manage_unrelated_accounts(): void
    {
        $other = User::factory()->create(['role' => 'admin']);
        $edit = $this->actingAs($other)->get(route('adminspace.edit', $this->managed));
        $delete = $this->delete(route('adminspace.destroy', $this->managed));

        $this->assertSame([403, 403, true], [
            $edit->status(),
            $delete->status(),
            $this->managed->fresh() !== null,
        ]);
    }
}
