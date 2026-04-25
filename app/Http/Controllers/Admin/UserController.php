<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserIndexRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\AdminUserGuardrails;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(AdminUserIndexRequest $request): View
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        $users = User::query()
            ->with('roles:id,name')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nestedQuery) use ($search): void {
                    if (is_numeric($search)) {
                        $nestedQuery->orWhereKey((int) $search);
                    }

                    $nestedQuery
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', $role)))
            ->when(($filters['account_type'] ?? 'all') === 'admin', fn (Builder $query) => $query->role(AdminPermissions::ADMIN_ROLES))
            ->when(($filters['account_type'] ?? 'all') === 'user', fn (Builder $query) => $query->whereDoesntHave('roles', fn (Builder $roleQuery) => $roleQuery->whereIn('name', AdminPermissions::ADMIN_ROLES)))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $availableRoles = Role::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->sort()
            ->values();

        return view('admin.users.index', [
            'availableRoles' => $availableRoles,
            'filters' => [
                'account_type' => $filters['account_type'] ?? 'all',
                'direction' => $direction,
                'q' => $filters['q'] ?? null,
                'role' => $filters['role'] ?? null,
                'sort' => $sort,
                'status' => $filters['status'] ?? null,
            ],
            'statuses' => User::availableStatuses(),
            'users' => $users,
        ]);
    }

    public function show(User $user): View
    {
        $actor = request()->user();

        $user->load('roles:id,name');

        $statusHistories = $user->statusHistories()
            ->latest('created_at')
            ->limit(10)
            ->get();

        $auditLogs = collect();

        if ($actor?->can('users.audit_read')) {
            $auditLogs = AuditLog::query()
                ->where('target_type', User::class)
                ->where('target_id', (string) $user->getKey())
                ->latest('created_at')
                ->limit(10)
                ->get();
        }

        return view('admin.users.show', [
            'adminRoles' => AdminPermissions::ADMIN_ROLES,
            'auditLogs' => $auditLogs,
            'canTriggerPasswordReset' => AdminUserGuardrails::canTriggerPasswordReset($actor, $user),
            'canUpdateRole' => AdminUserGuardrails::canUpdateRole($actor, $user),
            'canUpdateStatus' => UserStatusController::canUpdateStatus($actor, $user),
            'moduleSummaries' => [
                'Payments' => 'Belum ada summary terintegrasi pada wave ini.',
                'Tokens' => 'Belum ada summary terintegrasi pada wave ini.',
                'Attempts' => 'Belum ada summary terintegrasi pada wave ini.',
                'Reports' => 'Belum ada summary terintegrasi pada wave ini.',
            ],
            'statusHistories' => $statusHistories,
            'statuses' => User::availableStatuses(),
            'user' => $user,
        ]);
    }
}
