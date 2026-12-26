<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * CI Guardrail against P0-1 regressions:
 * 1) No group migration may create a table without its own group prefix.
 * 2) Migration ordering MUST place platform (plt_) -> students (stu_) -> others.
 */
class MigrationOwnershipAndOrderTest extends TestCase
{
    /** @var array<int, string> */
    private const GROUP_PREFIXES = ['plt_', 'stu_', 'acd_', 'hr_', 'fin_', 'ptl_', 'ops_', 'tch_'];

    /** @var array<int, string> */
    private const FRAMEWORK_TABLES = [
        'users',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'personal_access_tokens',
    ];

    public function test_every_group_migration_creates_only_tables_with_its_own_prefix(): void
    {
        $files = glob(database_path('migrations/*.php'));
        sort($files);

        $this->assertNotEmpty($files, 'No migrations found.');

        $createdTables = [];

        foreach ($files as $file) {
            $name = basename($file);
            $contents = file_get_contents($file);

            preg_match_all("/Schema::create\(\s*['\"]([a-zA-Z0-9_]+)['\"]/", $contents, $matches);
            $tables = $matches[1] ?? [];

            $groupPrefix = null;
            foreach (self::GROUP_PREFIXES as $prefix) {
                if (str_contains($name, "_{$prefix}")) {
                    $groupPrefix = $prefix;
                    break;
                }
            }

            foreach ($tables as $table) {
                $this->assertNotContains(
                    $table,
                    $createdTables,
                    "Duplicate table '{$table}' created in {$name}."
                );
                $createdTables[] = $table;

                if ($groupPrefix !== null) {
                    $this->assertStringStartsWith(
                        $groupPrefix,
                        $table,
                        "Ownership violation in {$name}: table '{$table}' must start with '{$groupPrefix}'."
                    );
                } else {
                    $this->assertContains(
                        $table,
                        self::FRAMEWORK_TABLES,
                        "Unprefixed domain table '{$table}' created in non-group migration {$name}."
                    );
                }
            }
        }
    }

    public function test_migration_order_is_platform_then_students_then_other_groups(): void
    {
        $files = array_map('basename', glob(database_path('migrations/*.php')));
        sort($files);

        $findIndex = function (string $needle) use ($files): ?int {
            foreach ($files as $i => $file) {
                if (str_contains($file, $needle)) {
                    return $i;
                }
            }
            return null;
        };

        $pltIndex = $findIndex('_plt_');
        $stuIndex = $findIndex('_stu_');
        $finIndex = $findIndex('_fin_');
        $tchIndex = $findIndex('_tch_');

        $this->assertNotNull($pltIndex, 'Platform migration (_plt_) is missing.');
        $this->assertNotNull($stuIndex, 'Students migration (_stu_) is missing.');
        $this->assertNotNull($finIndex, 'Finance migration (_fin_) is missing.');
        $this->assertNotNull($tchIndex, 'Tech Ops migration (_tch_) is missing.');

        $this->assertLessThan($stuIndex, $pltIndex, 'Platform migration must run before Students.');
        $this->assertLessThan($finIndex, $stuIndex, 'Students migration must run before Finance.');
        $this->assertLessThan($tchIndex, $finIndex, 'Finance migration must run before Tech Ops.');
    }
}
