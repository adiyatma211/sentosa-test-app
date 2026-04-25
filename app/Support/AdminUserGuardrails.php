<?php

namespace App\Support;

use App\Models\User;

class AdminUserGuardrails
{
    public static function canUpdateStatus(?User $actor, User $target): bool
    {
        if (! $actor || ! $actor->can('users.status_update')) {
            return false;
        }

        if ($actor->id === $target->id && $target->isAdmin()) {
            return false;
        }

        if (! $actor->hasRole('superadmin') && $target->isAdmin()) {
            return false;
        }

        return true;
    }

    public static function canUpdateRole(?User $actor, User $target): bool
    {
        if (! $actor || ! $actor->can('users.role_update') || ! $actor->hasRole('superadmin')) {
            return false;
        }

        if (! $target->isAdmin()) {
            return false;
        }

        return $actor->id !== $target->id;
    }

    public static function canTriggerPasswordReset(?User $actor, User $target): bool
    {
        if (! $actor || ! $actor->can('users.password_reset') || ! $actor->hasRole('superadmin')) {
            return false;
        }

        if (! $target->isAdmin()) {
            return false;
        }

        if ($target->status !== User::STATUS_ACTIVE) {
            return false;
        }

        return $actor->id !== $target->id;
    }

    public static function wouldRemoveLastActiveSuperadmin(User $target, ?string $nextStatus = null, ?string $nextPrimaryRole = null): bool
    {
        if (! $target->hasRole('superadmin') || $target->status !== User::STATUS_ACTIVE) {
            return false;
        }

        $willLoseActiveStatus = $nextStatus !== null && $nextStatus !== User::STATUS_ACTIVE;
        $willLoseSuperadminRole = $nextPrimaryRole !== null && $nextPrimaryRole !== 'superadmin';

        if (! $willLoseActiveStatus && ! $willLoseSuperadminRole) {
            return false;
        }

        return User::query()
            ->role('superadmin')
            ->where('status', User::STATUS_ACTIVE)
            ->count() <= 1;
    }
}
