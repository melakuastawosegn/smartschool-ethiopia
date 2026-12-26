<?php

namespace Tests\Feature;

use App\Services\TechOps\CrossSystemAuditService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RbacAndChildProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/finance/invoices')->assertUnauthorized();
        $this->getJson('/api/v1/students/profiles')->assertUnauthorized();
        $this->getJson('/api/v1/tech/audit-logs')->assertUnauthorized();
        $this->getJson('/api/v1/platform/auth/me')->assertUnauthorized();
    }

    public function test_role_matrix_access_and_denial_cases(): void
    {
        // Teacher CANNOT view finance invoices or tech audit logs
        $this->withHeader('X-Demo-Role', 'teacher')->getJson('/api/v1/finance/invoices')->assertForbidden();
        $this->withHeader('X-Demo-Role', 'teacher')->getJson('/api/v1/tech/audit-logs')->assertForbidden();

        // Cashier can collect payments but CANNOT approve expenses or view audit logs
        $this->withHeader('X-Demo-Role', 'cashier')->getJson('/api/v1/finance/invoices')->assertOk();
        $this->withHeader('X-Demo-Role', 'cashier')->postJson('/api/v1/finance/expenses/2/approve')->assertForbidden();
        $this->withHeader('X-Demo-Role', 'cashier')->getJson('/api/v1/tech/audit-logs')->assertForbidden();

        // School Auditor can read finance & audit logs, NEVER mutate
        $this->withHeader('X-Demo-Role', 'school_auditor')->getJson('/api/v1/finance/invoices')->assertOk();
        $this->withHeader('X-Demo-Role', 'school_auditor')->getJson('/api/v1/tech/audit-logs')->assertOk();
        $this->withHeader('X-Demo-Role', 'school_auditor')->postJson('/api/v1/finance/fee-structures', [])->assertForbidden();

        // Librarian, support_staff, parent, student cannot read internal finance invoices
        foreach (['librarian', 'support_staff', 'parent', 'student'] as $role) {
            $this->withHeader('X-Demo-Role', $role)
                ->getJson('/api/v1/finance/invoices')
                ->assertForbidden();
        }
    }

    public function test_child_protection_blocks_sensitive_records_from_unauthorized_roles_and_generic_endpoints(): void
    {
        // Generic student directory & external API MUST NOT expose health or discipline
        $generic = $this->withHeader('X-Demo-Role', 'registrar')
            ->getJson('/api/v1/students/profiles')
            ->assertOk();
        $this->assertStringNotContainsString('Penicillin', $generic->getContent());
        $this->assertStringNotContainsString('tardiness', $generic->getContent());

        $external = $this->getJson('/api/v1/students/external/students')->assertOk();
        $this->assertStringNotContainsString('Penicillin', $external->getContent());

        // Nurse CAN access sensitive records
        $this->withHeader('X-Demo-Role', 'nurse')
            ->getJson('/api/v1/students/health/1')
            ->assertOk()
            ->assertJsonPath('data.blood_group', 'O+');

        // Accountant, teacher, cashier, parent, student, registrar MUST be denied (403)
        foreach (['accountant', 'teacher', 'cashier', 'parent', 'student', 'registrar'] as $role) {
            $this->withHeader('X-Demo-Role', $role)
                ->getJson('/api/v1/students/health/1')
                ->assertForbidden();
            $this->withHeader('X-Demo-Role', $role)
                ->getJson('/api/v1/students/discipline/1')
                ->assertForbidden();
        }
    }

    public function test_parent_and_student_cannot_view_other_students_statements(): void
    {
        // Demo parent/student is linked to student_id=1
        $this->withHeader('X-Demo-Role', 'parent')
            ->getJson('/api/v1/finance/external/students/1/statement')
            ->assertOk();

        $this->withHeader('X-Demo-Role', 'parent')
            ->getJson('/api/v1/finance/external/students/2/statement')
            ->assertForbidden();

        $this->withHeader('X-Demo-Role', 'student')
            ->getJson('/api/v1/finance/external/students/2/statement')
            ->assertForbidden();
    }

    public function test_cross_system_audit_service_redacts_sensitive_fields(): void
    {
        $audit = app(CrossSystemAuditService::class);
        $audit->record('G1', 'test.redaction', 'user', 1, null, [
            'email'     => 'a@school.edu.et',
            'password'  => 'super-secret',
            'token'     => 'bearer-xyz',
            'allergies' => 'Penicillin',
            'nested'    => ['health_notes' => 'private'],
        ]);

        $row = DB::table('tch_audit_logs')->where('action', 'test.redaction')->first();
        $this->assertNotNull($row);
        $decoded = json_decode($row->after_data, true);
        $this->assertSame('a@school.edu.et', $decoded['email']);
        $this->assertSame('[REDACTED]', $decoded['password']);
        $this->assertSame('[REDACTED]', $decoded['token']);
        $this->assertSame('[REDACTED]', $decoded['allergies']);
        $this->assertSame('[REDACTED]', $decoded['nested']['health_notes']);
    }

    public function test_public_health_and_readiness_endpoints_respond(): void
    {
        $this->getJson('/api/v1/tech/ops/health')->assertOk()->assertJsonPath('data.status', 'healthy');
        $this->getJson('/api/v1/tech/ops/ready')->assertOk()->assertJsonPath('data.database', 'up');
    }
}
