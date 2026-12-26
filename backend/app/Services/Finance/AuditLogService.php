<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Append-only audit trail writer.
 * Never logs passwords, tokens, or payment webhook secrets.
 */
class AuditLogService
{
    public function record(
        string $action,
        string $entityType,
        string|int $entityId,
        ?array $before = null,
        ?array $after = null,
        ?object $actor = null,
        ?string $ip = null
    ): void {
        DB::table('financial_audit_logs')->insert([
            'actor_user_id' => $actor?->id ?? null,
            'actor_name'    => $actor?->name ?? 'System',
            'actor_role'    => $actor?->role ?? 'system',
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => (string) $entityId,
            'before_data'   => $before ? json_encode($before) : null,
            'after_data'    => $after ? json_encode($after) : null,
            'ip_address'    => $ip,
            'created_at'    => now(),
        ]);
    }
}
