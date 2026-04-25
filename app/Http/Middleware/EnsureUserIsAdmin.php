<?php

namespace App\Http\Middleware;

use App\Support\AdminAudit;
use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasAnyRole(AdminPermissions::ADMIN_ROLES)) {
            return $next($request);
        }

        AdminAudit::log('admin.access_denied', [
            'actor_id' => $user?->id,
            'target_type' => 'route',
            'target_id' => $request->route()?->getName(),
            'reason' => 'User does not have an admin role.',
            'result' => 'denied',
        ], $request);

        abort(403);
    }
}
