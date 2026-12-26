<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;

class AdminAuditService
{
    /**
     * Persist an immutable audit trail entry for an admin mutation.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $action,
        string $auditableType,
        ?int $auditableId = null,
        ?string $summary = null,
        array $metadata = [],
        ?Request $request = null,
    ): AdminAuditLog {
        $req = $request ?? request();

        return AdminAuditLog::create([
            'user_id' => $req?->user()?->id,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'summary' => $summary,
            'metadata' => $metadata === [] ? null : $metadata,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }
}
