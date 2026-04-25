<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AdminPermissions::ALL as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', AdminPermissions::ALL)
            ->get();

        $superadminRole = Role::findOrCreate('superadmin', 'web');
        $superadminRole->syncPermissions($permissions);

        $operationalRole = Role::findOrCreate('admin_operasional', 'web');
        $operationalRole->syncPermissions(
            $permissions->whereIn('name', AdminPermissions::ADMIN_OPERATIONAL)->values(),
        );

        $email = env('ADMIN_INITIAL_EMAIL');
        $password = env('ADMIN_INITIAL_PASSWORD');
        $name = env('ADMIN_INITIAL_NAME', 'Initial Superadmin');

        if (! $email && app()->environment(['local', 'testing'])) {
            $email = 'admin@example.com';
            $password = $password ?: 'password';
            $name = 'Local Superadmin';
        }

        if (! $email || ! $password) {
            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles([$superadminRole]);
    }
}
