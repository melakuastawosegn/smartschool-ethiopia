<?php

namespace App\Services\Finance;

use App\Services\TechOps\CrossSystemAuditService;
use Illuminate\Support\Facades\DB;

/**
 * Group 5 local append-only financial audit trail writer (fin_audit_logs).
 * Also mirrors sanitized financial mutation summaries to Group 8 tch_audit_logs
 * without ever mutating fin_audit_logs from outside G5.
 */
class AuditLogService
{
    public function __construct(private CrossSystemAuditService $crossAudit) {}

    public function record(
        string $action,
        string $entityType,
        string|int $entityId,
        ?array $before = null,
        ?array $after = null,
        ?object $actor = null,
        ?string $ip = null,
        ?int $schoolId = null,
        ?string $requestId = null
    ): void {
        $resolvedSchoolId = $schoolId ?? ($actor?->school_id ?? (int) (DB::table('plt_schools')->value('id') ?? 1));

        DB::table('fin_audit_logs')->insert([
            'school_id'     => $resolvedSchoolId,
            'actor_user_id' => $actor?->id ?? null,
            'actor_name'    => $actor?->name ?? 'System',
            'actor_role'    => $actor?->role ?? 'system',
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => (string) $entityId,
            'before_data'   => $before !== null ? json_encode($before) : null,
            'after_data'    => $after !== null ? json_encode($after) : null,
            'ip_address'    => $ip,
            'created_at'    => now(),
        ]);

        // Mirror append-only event to cross-system G8 audit trail
        $this->crossAudit->record(
            'G5',
            $action,
            $entityType,
            $entityId,
            $before,
            $after,
            $actor,
            $ip,
            $requestId,
            $resolvedSchoolId
        );
    }
}
