<?php

namespace App\Services\TechOps;

use Illuminate\Support\Facades\DB;

/**
 * Group 8 Module 8 — Cross-System Append-Only Audit Trail.
 * Records who/when/what across G1–G8 while automatically redacting sensitive
 * fields (passwords, tokens, secrets, health records, discipline records).
 * Never mutates another group's local audit tables (e.g., G5 fin_audit_logs).
 */
class CrossSystemAuditService
{
    /** @var array<int, string> */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'token_hash',
        'remember_token',
        'secret',
        'mfa_secret',
        'webhook_secret',
        'health',
        'health_notes',
        'allergies',
        'blood_group',
        'discipline',
        'discipline_notes',
        'biometric',
        'fingerprint',
        'authorization',
    ];

    public function record(
        string $groupCode,
        string $action,
        string $entityType,
        string|int|null $entityId,
        ?array $before = null,
        ?array $after = null,
        ?object $actor = null,
        ?string $ip = null,
        ?string $requestId = null,
        ?int $schoolId = null
    ): void {
        DB::table('tch_audit_logs')->insert([
            'school_id'     => $schoolId ?? ($actor?->school_id ?? null),
            'actor_user_id' => $actor?->id ?? null,
            'actor_name'    => $actor?->name ?? 'System',
            'actor_role'    => $actor?->role ?? 'system',
            'group_code'    => strtoupper($groupCode),
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => $entityId !== null ? (string) $entityId : null,
            'before_data'   => $before !== null ? json_encode($this->sanitize($before)) : null,
            'after_data'    => $after !== null ? json_encode($this->sanitize($after)) : null,
            'ip_address'    => $ip,
            'request_id'    => $requestId,
            'created_at'    => now(),
        ]);
    }

    /**
     * Recursively drop or redact sensitive keys before persistence.
     */
    public function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $normalized = strtolower((string) $key);
            if ($this->isSensitiveKey($normalized)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }
        return $clean;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::REDACTED_KEYS as $needle) {
            if ($key === $needle || str_contains($key, $needle)) {
                return true;
            }
        }
        return false;
    }
}
