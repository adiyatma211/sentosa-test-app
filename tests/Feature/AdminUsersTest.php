<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminFoundationSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminFoundationSeeder::class);
    }

    public function test_admin_can_view_user_index_with_filters(): void
    {
        $admin = $this->makeOperationalAdmin();
        $matchingUser = User::factory()->create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'status' => User::STATUS_SUSPENDED,
        ]);
        User::factory()->create([
            'name' => 'Other User',
            'email' => 'other@example.com',
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index', [
            'q' => 'target',
            'status' => User::STATUS_SUSPENDED,
            'sort' => 'name',
            'direction' => 'asc',
        ]));

        $response->assertOk();
        $response->assertSee('Target User');
        $response->assertDontSee('Other User');
        $response->assertViewHas('users', fn ($users) => $users->count() === 1 && $users->first()->is($matchingUser));
    }

    public function test_user_detail_requires_read_detail_permission(): void
    {
        Role::findByName('admin_operasional', 'web')->revokePermissionTo('users.read_detail');

        $admin = $this->makeOperationalAdmin();
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.users.show', $target));

        $response->assertForbidden();
    }

    public function test_superadmin_can_update_user_status_and_write_history_and_audit(): void
    {
        $admin = $this->makeSuperadmin();
        $target = User::factory()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.users.status-update', $target), [
            'status' => User::STATUS_SUSPENDED,
            'reason' => 'Suspend account after repeated policy violations.',
        ]);

        $response->assertRedirect(route('admin.users.show', $target));
        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'status' => User::STATUS_SUSPENDED,
            'updated_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('user_status_histories', [
            'user_id' => $target->id,
            'before_status' => User::STATUS_ACTIVE,
            'after_status' => User::STATUS_SUSPENDED,
            'changed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.users.status_update',
            'target_type' => User::class,
            'target_id' => (string) $target->id,
            'result' => 'success',
        ]);
    }

    public function test_admin_cannot_update_their_own_admin_account_status(): void
    {
        $admin = $this->makeOperationalAdmin();

        $response = $this->actingAs($admin)->patch(route('admin.users.status-update', $admin), [
            'status' => User::STATUS_INACTIVE,
            'reason' => 'Trying to disable my own admin account.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('user_status_histories', 0);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.users.status_update',
            'target_type' => User::class,
            'target_id' => (string) $admin->id,
            'result' => 'denied',
        ]);
    }

    public function test_operational_admin_cannot_update_internal_admin_accounts(): void
    {
        $admin = $this->makeOperationalAdmin();
        $superadmin = $this->makeSuperadmin('boss@example.com');

        $response = $this->actingAs($admin)->patch(route('admin.users.status-update', $superadmin), [
            'status' => User::STATUS_SUSPENDED,
            'reason' => 'Attempting to suspend a superadmin account.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('user_status_histories', [
            'user_id' => $superadmin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'target_id' => (string) $superadmin->id,
            'result' => 'denied',
        ]);
    }

    public function test_detail_page_can_render_for_internal_admin_target(): void
    {
        $superadmin = $this->makeSuperadmin();
        $target = $this->makeOperationalAdmin();

        $response = $this->actingAs($superadmin)
            ->get(route('admin.users.show', $target));

        $response->assertOk();
        $response->assertSee($target->email);
        $response->assertSee('Admin internal');
    }

    public function test_superadmin_can_update_internal_admin_primary_role_with_audit(): void
    {
        $superadmin = $this->makeSuperadmin();
        $target = $this->makeOperationalAdmin();

        $response = $this->actingAs($superadmin)->patch(route('admin.users.role-update', $target), [
            'role' => 'superadmin',
            'reason' => 'Promote target admin to cover elevated operational incident handling.',
        ]);

        $response->assertRedirect(route('admin.users.show', $target));
        $this->assertTrue($target->fresh()->hasRole('superadmin'));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'admin.users.role_update',
            'target_id' => (string) $target->id,
            'result' => 'success',
        ]);
    }

    public function test_superadmin_cannot_update_their_own_role(): void
    {
        $superadmin = $this->makeSuperadmin();

        $response = $this->actingAs($superadmin)->patch(route('admin.users.role-update', $superadmin), [
            'role' => 'admin_operasional',
            'reason' => 'Attempting to downgrade my own role via admin flow.',
        ]);

        $response->assertForbidden();
        $this->assertTrue($superadmin->fresh()->hasRole('superadmin'));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'admin.users.role_update',
            'target_id' => (string) $superadmin->id,
            'result' => 'denied',
        ]);
    }

    public function test_operational_admin_cannot_update_internal_admin_role_even_if_permission_is_granted(): void
    {
        $admin = $this->makeOperationalAdmin();
        $target = $this->makeOperationalAdmin('ops-target@example.com');
        $admin->givePermissionTo('users.role_update');

        $response = $this->actingAs($admin)->patch(route('admin.users.role-update', $target), [
            'role' => 'superadmin',
            'reason' => 'Attempting to escalate another admin role without superadmin status.',
        ]);

        $response->assertForbidden();
        $this->assertFalse($target->fresh()->hasRole('superadmin'));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.users.role_update',
            'target_id' => (string) $target->id,
            'result' => 'denied',
        ]);
    }

    public function test_superadmin_can_trigger_secure_password_reset_for_internal_admin_with_audit(): void
    {
        Notification::fake();

        $superadmin = $this->makeSuperadmin();
        $target = $this->makeOperationalAdmin();

        $response = $this->actingAs($superadmin)->post(route('admin.users.password-reset', $target), [
            'reason' => 'Recovery requested after admin lost access to approved device.',
            'reference_id' => 'INC-2048',
        ]);

        $response->assertRedirect(route('admin.users.show', $target));
        Notification::assertSentTo($target, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $target->email,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'admin.users.password_reset',
            'target_id' => (string) $target->id,
            'reference_id' => 'INC-2048',
            'result' => 'success',
        ]);
    }

    public function test_superadmin_cannot_trigger_password_reset_for_their_own_account_via_admin_flow(): void
    {
        Notification::fake();

        $superadmin = $this->makeSuperadmin();

        $response = $this->actingAs($superadmin)->post(route('admin.users.password-reset', $superadmin), [
            'reason' => 'Attempting to use admin recovery flow on my own account.',
            'reference_id' => 'INC-SELF-1',
        ]);

        $response->assertForbidden();
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $superadmin->email,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'admin.users.password_reset',
            'target_id' => (string) $superadmin->id,
            'result' => 'denied',
        ]);
    }

    public function test_operational_admin_cannot_trigger_internal_admin_password_reset_even_if_permission_is_granted(): void
    {
        Notification::fake();

        $admin = $this->makeOperationalAdmin();
        $target = $this->makeOperationalAdmin('ops-reset-target@example.com');
        $admin->givePermissionTo('users.password_reset');

        $response = $this->actingAs($admin)->post(route('admin.users.password-reset', $target), [
            'reason' => 'Attempting a sensitive recovery action without superadmin role.',
            'reference_id' => 'INC-2049',
        ]);

        $response->assertForbidden();
        Notification::assertNothingSent();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.users.password_reset',
            'target_id' => (string) $target->id,
            'result' => 'denied',
        ]);
    }

    public function test_detail_page_shows_wave_2_admin_actions_for_superadmin(): void
    {
        $superadmin = $this->makeSuperadmin();
        $target = $this->makeOperationalAdmin();

        $response = $this->actingAs($superadmin)
            ->get(route('admin.users.show', $target));

        $response->assertOk();
        $response->assertSee('Review status update');
        $response->assertSee('Primary admin role');
        $response->assertSee('Password reset');
        $response->assertSee('Trigger secure reset link');
    }

    protected function makeSuperadmin(?string $email = null): User
    {
        $user = User::factory()->create([
            'email' => $email ?? 'superadmin@example.com',
            'status' => User::STATUS_ACTIVE,
        ]);

        $user->assignRole('superadmin');

        return $user;
    }

    protected function makeOperationalAdmin(?string $email = null): User
    {
        $user = User::factory()->create([
            'email' => $email ?? 'ops@example.com',
            'status' => User::STATUS_ACTIVE,
        ]);

        $user->assignRole('admin_operasional');

        return $user;
    }
}
