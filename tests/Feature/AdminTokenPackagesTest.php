<?php

namespace Tests\Feature;

use App\Models\TokenPackage;
use App\Models\User;
use Database\Seeders\AdminFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTokenPackagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminFoundationSeeder::class);
    }

    public function test_admin_can_view_token_package_index_with_filters(): void
    {
        $admin = $this->makeOperationalAdmin();
        $matchingPackage = TokenPackage::factory()->create([
            'code' => 'TARGET-100',
            'name' => 'Target Package',
            'status' => TokenPackage::STATUS_INACTIVE,
        ]);
        TokenPackage::factory()->active()->create([
            'code' => 'OTHER-200',
            'name' => 'Other Package',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.token-packages.index', [
            'q' => 'target',
            'status' => TokenPackage::STATUS_INACTIVE,
            'sort' => 'name',
            'direction' => 'asc',
        ]));

        $response->assertOk();
        $response->assertSee('Target Package');
        $response->assertDontSee('Other Package');
        $response->assertViewHas('tokenPackages', fn ($tokenPackages) => $tokenPackages->count() === 1 && $tokenPackages->first()->is($matchingPackage));
    }

    public function test_create_route_requires_permission(): void
    {
        Role::findByName('admin_operasional', 'web')->revokePermissionTo('token_packages.create');

        $admin = $this->makeOperationalAdmin();

        $this->actingAs($admin)
            ->get(route('admin.token-packages.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.token-packages.store'), [
                'code' => 'BASIC-100',
                'name' => 'Basic 100',
                'token_amount' => 100,
                'price_amount' => 50000,
                'price_currency' => 'IDR',
                'status' => TokenPackage::STATUS_DRAFT,
            ])
            ->assertForbidden();
    }

    public function test_detail_requires_read_detail_permission(): void
    {
        Role::findByName('admin_operasional', 'web')->revokePermissionTo('token_packages.read_detail');

        $admin = $this->makeOperationalAdmin();
        $tokenPackage = TokenPackage::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.token-packages.show', $tokenPackage))
            ->assertForbidden();
    }

    public function test_store_validates_unique_code_and_safe_initial_status(): void
    {
        $admin = $this->makeOperationalAdmin();
        TokenPackage::factory()->create(['code' => 'DUPL-100']);

        $response = $this->from(route('admin.token-packages.create'))
            ->actingAs($admin)
            ->post(route('admin.token-packages.store'), [
                'code' => 'dupl-100',
                'name' => 'Duplicated Package',
                'token_amount' => 100,
                'price_amount' => 75000,
                'price_currency' => 'idr',
                'status' => TokenPackage::STATUS_ACTIVE,
            ]);

        $response->assertRedirect(route('admin.token-packages.create'));
        $response->assertSessionHasErrors(['code', 'status']);
        $this->assertDatabaseCount('token_packages', 1);
    }

    public function test_admin_can_create_and_update_token_package_with_audit_logs(): void
    {
        $admin = $this->makeOperationalAdmin();

        $createResponse = $this->actingAs($admin)->post(route('admin.token-packages.store'), [
            'code' => 'BASIC-100',
            'name' => 'Basic 100',
            'description' => 'Paket dasar untuk kebutuhan tryout awal.',
            'token_amount' => 100,
            'price_amount' => 49000,
            'price_currency' => 'idr',
            'display_order' => 1,
            'status' => TokenPackage::STATUS_DRAFT,
        ]);

        $tokenPackage = TokenPackage::query()->where('code', 'BASIC-100')->firstOrFail();

        $createResponse->assertRedirect(route('admin.token-packages.show', $tokenPackage));
        $this->assertDatabaseHas('token_packages', [
            'id' => $tokenPackage->id,
            'created_by' => $admin->id,
            'price_currency' => 'IDR',
            'status' => TokenPackage::STATUS_DRAFT,
            'updated_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.token_packages.create',
            'target_id' => (string) $tokenPackage->id,
            'target_type' => TokenPackage::class,
            'result' => 'success',
        ]);

        $updateResponse = $this->actingAs($admin)->patch(route('admin.token-packages.update', $tokenPackage), [
            'name' => 'Basic 100 Updated',
            'description' => 'Paket dasar yang diperbarui untuk kebutuhan operasional.',
            'token_amount' => 120,
            'price_amount' => 59000,
            'price_currency' => 'usd',
            'display_order' => 3,
        ]);

        $updateResponse->assertRedirect(route('admin.token-packages.show', $tokenPackage));
        $this->assertDatabaseHas('token_packages', [
            'id' => $tokenPackage->id,
            'name' => 'Basic 100 Updated',
            'price_amount' => 59000,
            'price_currency' => 'USD',
            'token_amount' => 120,
            'updated_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.token_packages.update',
            'target_id' => (string) $tokenPackage->id,
            'target_type' => TokenPackage::class,
            'result' => 'success',
        ]);
    }

    public function test_status_update_requires_permission(): void
    {
        Role::findByName('admin_operasional', 'web')->revokePermissionTo('token_packages.status_update');

        $admin = $this->makeOperationalAdmin();
        $tokenPackage = TokenPackage::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.token-packages.status-update', $tokenPackage), [
                'status' => TokenPackage::STATUS_INACTIVE,
                'reason' => 'Menutup package dari katalog sementara.',
            ])
            ->assertForbidden();
    }

    public function test_status_update_enforces_transition_rules_and_writes_audit(): void
    {
        $admin = $this->makeOperationalAdmin();
        $tokenPackage = TokenPackage::factory()->active()->create();

        $invalidResponse = $this->from(route('admin.token-packages.show', $tokenPackage))
            ->actingAs($admin)
            ->patch(route('admin.token-packages.status-update', $tokenPackage), [
                'status' => TokenPackage::STATUS_ARCHIVED,
                'reason' => 'Langsung arsip dari status aktif.',
            ]);

        $invalidResponse->assertRedirect(route('admin.token-packages.show', $tokenPackage));
        $invalidResponse->assertSessionHasErrors('status');
        $this->assertSame(TokenPackage::STATUS_ACTIVE, $tokenPackage->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.token-packages.status-update', $tokenPackage), [
                'status' => TokenPackage::STATUS_INACTIVE,
                'reason' => 'Hentikan penjualan baru untuk evaluasi katalog.',
            ])
            ->assertRedirect(route('admin.token-packages.show', $tokenPackage));

        $this->assertSame(TokenPackage::STATUS_INACTIVE, $tokenPackage->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.token_packages.status_update',
            'target_id' => (string) $tokenPackage->id,
            'target_type' => TokenPackage::class,
            'result' => 'success',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.token-packages.status-update', $tokenPackage), [
                'status' => TokenPackage::STATUS_ARCHIVED,
                'reason' => 'Package lama dipensiunkan permanen.',
            ])
            ->assertRedirect(route('admin.token-packages.show', $tokenPackage));

        $this->assertSame(TokenPackage::STATUS_ARCHIVED, $tokenPackage->fresh()->status);

        $finalResponse = $this->from(route('admin.token-packages.show', $tokenPackage))
            ->actingAs($admin)
            ->patch(route('admin.token-packages.status-update', $tokenPackage), [
                'status' => TokenPackage::STATUS_ACTIVE,
                'reason' => 'Mencoba mengaktifkan kembali final state.',
            ]);

        $finalResponse->assertRedirect(route('admin.token-packages.show', $tokenPackage));
        $finalResponse->assertSessionHasErrors('status');
        $this->assertSame(TokenPackage::STATUS_ARCHIVED, $tokenPackage->fresh()->status);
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
