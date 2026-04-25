<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserPasswordResetRequest;
use App\Models\User;
use App\Support\AdminAudit;
use App\Support\AdminUserGuardrails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class UserPasswordResetController extends Controller
{
    public function store(AdminUserPasswordResetRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        $this->ensureCanTriggerPasswordReset($request, $user);

        $reason = $request->string('reason')->trim()->toString();
        $referenceId = $request->string('reference_id')->trim()->toString();

        $status = Password::sendResetLink([
            'email' => $user->email,
        ]);

        if ($status !== Password::RESET_LINK_SENT) {
            AdminAudit::log('admin.users.password_reset', [
                'actor_id' => $actor?->id,
                'target_type' => User::class,
                'target_id' => (string) $user->getKey(),
                'reason' => $reason,
                'before' => ['email' => $user->email, 'status' => $user->status],
                'after' => ['delivery_status' => $status],
                'reference_id' => $referenceId,
                'result' => 'failed',
            ], $request);

            throw ValidationException::withMessages([
                'reference_id' => 'Link reset password gagal dikirim ke email terdaftar.',
            ]);
        }

        AdminAudit::log('admin.users.password_reset', [
            'actor_id' => $actor?->id,
            'target_type' => User::class,
            'target_id' => (string) $user->getKey(),
            'reason' => $reason,
            'before' => ['email' => $user->email, 'status' => $user->status],
            'after' => ['delivery_status' => $status],
            'reference_id' => $referenceId,
        ], $request);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Link reset password telah dikirim ke email admin target.');
    }

    protected function ensureCanTriggerPasswordReset(AdminUserPasswordResetRequest $request, User $target): void
    {
        $actor = $request->user();

        if (AdminUserGuardrails::canTriggerPasswordReset($actor, $target)) {
            return;
        }

        AdminAudit::log('admin.users.password_reset', [
            'actor_id' => $actor?->id,
            'target_type' => User::class,
            'target_id' => (string) $target->getKey(),
            'reason' => 'Guardrail blocked password reset attempt.',
            'before' => ['email' => $target->email, 'status' => $target->status],
            'after' => null,
            'reference_id' => $request->input('reference_id'),
            'result' => 'denied',
        ], $request);

        abort(403);
    }
}
