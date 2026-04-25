<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserRoleUpdateRequest;
use App\Models\User;
use App\Support\AdminAudit;
use App\Support\AdminPermissions;
use App\Support\AdminUserGuardrails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class UserRoleController extends Controller
{
    public function update(AdminUserRoleUpdateRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        $this->ensureCanUpdateRole($request, $user);

        $beforeRoles = $user->getRoleNames()->values()->all();
        $afterRole = $request->string('role')->toString();
        $reason = $request->string('reason')->trim()->toString();

        if (! in_array($afterRole, AdminPermissions::ADMIN_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => 'Role admin yang dipilih tidak valid.',
            ]);
        }

        if ($beforeRoles === [$afterRole]) {
            throw ValidationException::withMessages([
                'role' => 'Role baru harus berbeda dari role saat ini.',
            ]);
        }

        if (AdminUserGuardrails::wouldRemoveLastActiveSuperadmin($user, nextPrimaryRole: $afterRole)) {
            AdminAudit::log('admin.users.role_update', [
                'actor_id' => $actor?->id,
                'target_type' => User::class,
                'target_id' => (string) $user->getKey(),
                'reason' => $reason,
                'before' => ['roles' => $beforeRoles],
                'after' => ['roles' => [$afterRole]],
                'result' => 'denied',
            ], $request);

            throw ValidationException::withMessages([
                'role' => 'Superadmin aktif terakhir tidak boleh kehilangan akses superadmin.',
            ]);
        }

        $user->syncRoles([$afterRole]);

        AdminAudit::log('admin.users.role_update', [
            'actor_id' => $actor?->id,
            'target_type' => User::class,
            'target_id' => (string) $user->getKey(),
            'reason' => $reason,
            'before' => ['roles' => $beforeRoles],
            'after' => ['roles' => [$afterRole]],
        ], $request);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Role admin berhasil diperbarui.');
    }

    protected function ensureCanUpdateRole(AdminUserRoleUpdateRequest $request, User $target): void
    {
        $actor = $request->user();

        if (AdminUserGuardrails::canUpdateRole($actor, $target)) {
            return;
        }

        AdminAudit::log('admin.users.role_update', [
            'actor_id' => $actor?->id,
            'target_type' => User::class,
            'target_id' => (string) $target->getKey(),
            'reason' => 'Guardrail blocked role update attempt.',
            'before' => ['roles' => $target->getRoleNames()->values()->all()],
            'after' => ['roles' => [$request->input('role')]],
            'result' => 'denied',
        ], $request);

        abort(403);
    }
}
