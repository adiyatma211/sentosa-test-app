<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminTokenPackageStatusUpdateRequest;
use App\Models\TokenPackage;
use App\Support\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TokenPackageStatusController extends Controller
{
    public function update(AdminTokenPackageStatusUpdateRequest $request, TokenPackage $tokenPackage): RedirectResponse
    {
        $actor = $request->user();
        $beforeStatus = $tokenPackage->status;
        $afterStatus = $request->string('status')->toString();
        $reason = $request->string('reason')->trim()->toString();

        if ($beforeStatus === $afterStatus) {
            throw ValidationException::withMessages([
                'status' => 'Status baru harus berbeda dari status saat ini.',
            ]);
        }

        if (! $tokenPackage->canTransitionTo($afterStatus)) {
            throw ValidationException::withMessages([
                'status' => 'Transisi status token package tidak diizinkan.',
            ]);
        }

        $tokenPackage->forceFill([
            'status' => $afterStatus,
            'updated_by' => $actor?->id,
        ])->save();

        AdminAudit::log('admin.token_packages.status_update', [
            'actor_id' => $actor?->id,
            'target_type' => TokenPackage::class,
            'target_id' => (string) $tokenPackage->getKey(),
            'reason' => $reason,
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => $afterStatus],
        ], $request);

        return redirect()
            ->route('admin.token-packages.show', $tokenPackage)
            ->with('success', 'Status token package berhasil diperbarui.');
    }
}
