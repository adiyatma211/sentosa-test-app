<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminAudit
{
    public static function log(string $action, array $payload = [], ?Request $request = null): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        try {
            AuditLog::query()->create([
                'actor_id' => $payload['actor_id'] ?? optional(auth()->user())->id,
                'action' => $action,
                'target_type' => $payload['target_type'] ?? null,
                'target_id' => $payload['target_id'] ?? null,
                'reason' => $payload['reason'] ?? null,
                'before' => $payload['before'] ?? null,
                'after' => $payload['after'] ?? null,
                'result' => $payload['result'] ?? 'success',
                'reference_id' => $payload['reference_id'] ?? null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (QueryException) {
            // Ignore audit persistence failures during early bootstrap.
        }
    }
}
