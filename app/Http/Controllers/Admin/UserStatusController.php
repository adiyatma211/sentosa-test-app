<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserStatusUpdateRequest;
use App\Models\User;
use App\Models\UserStatusHistory;
use App\Support\AdminAudit;
use App\Support\AdminUserGuardrails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserStatusController extends Controller
{
    public function update(AdminUserStatusUpdateRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        $this->ensureCanUpdateStatus($request, $user);

        $beforeStatus = $user->status;
        $afterStatus = $request->string('status')->toString();
        $reason = $request->string('reason')->trim()->toString();

        if ($beforeStatus === $afterStatus) {
            throw ValidationException::withMessages([
                'status' => 'Status baru harus berbeda dari status saat ini.',
            ]);
        }

        if (AdminUserGuardrails::wouldRemoveLastActiveSuperadmin($user, nextStatus: $afterStatus)) {
            AdminAudit::log('admin.users.status_update', [
                'actor_id' => $actor?->id,
                'target_type' => User::class,
                'target_id' => (string) $user->getKey(),
                'reason' => $reason,
                'before' => ['status' => $beforeStatus],
                'after' => ['status' => $afterStatus],
                'result' => 'denied',
            ], $request);

            throw ValidationException::withMessages([
                'status' => 'Superadmin aktif terakhir tidak boleh dinonaktifkan.',
            ]);
        }

        DB::transaction(function () use ($actor, $afterStatus, $beforeStatus, $reason, $request, $user): void {
            $user->forceFill([
                'status' => $afterStatus,
                'updated_by' => $actor?->id,
            ])->save();

            UserStatusHistory::query()->create([
                'user_id' => $user->id,
                'before_status' => $beforeStatus,
                'after_status' => $afterStatus,
                'reason' => $reason,
                'reference_type' => 'admin.users.status_update',
                'reference_id' => (string) $user->id,
                'changed_by' => $actor?->id,
                'created_at' => now(),
            ]);

            AdminAudit::log('admin.users.status_update', [
                'actor_id' => $actor?->id,
                'target_type' => User::class,
                'target_id' => (string) $user->getKey(),
                'reason' => $reason,
                'before' => ['status' => $beforeStatus],
                'after' => ['status' => $afterStatus],
            ], $request);
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Status user berhasil diperbarui.');
    }

    public static function canUpdateStatus(?User $actor, User $target): bool
    {
        return AdminUserGuardrails::canUpdateStatus($actor, $target);
    }

    protected function ensureCanUpdateStatus(AdminUserStatusUpdateRequest $request, User $target): void
    {
        $actor = $request->user();

        if (self::canUpdateStatus($actor, $target)) {
            return;
        }

        AdminAudit::log('admin.users.status_update', [
            'actor_id' => $actor?->id,
            'target_type' => User::class,
            'target_id' => (string) $target->getKey(),
            'reason' => 'Guardrail blocked status update attempt.',
            'before' => ['status' => $target->status],
            'after' => ['status' => $request->input('status')],
            'result' => 'denied',
        ], $request);

        abort(403);
    }
}
