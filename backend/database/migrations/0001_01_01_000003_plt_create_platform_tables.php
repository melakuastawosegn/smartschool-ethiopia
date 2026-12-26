<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group 1 — Core Platform, School Setup, Auth & Reference Data Spine (plt_*).
     * Runs FIRST (0001_*) so school_id, academic_year_id, term_id, department_id,
     * roles, and permissions exist before all other groups.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'school_id')) {
                    $table->unsignedBigInteger('school_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('users', 'role')) {
                    $table->string('role', 40)->default('support_staff')->after('email');
                }
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 32)->nullable()->after('role');
                }
                if (!Schema::hasColumn('users', 'locale')) {
                    $table->string('locale', 8)->default('en')->after('phone');
                }
                if (!Schema::hasColumn('users', 'linked_student_id')) {
                    $table->unsignedBigInteger('linked_student_id')->nullable()->after('locale');
                }
                if (!Schema::hasColumn('users', 'failed_attempts')) {
                    $table->unsignedTinyInteger('failed_attempts')->default(0)->after('linked_student_id');
                }
                if (!Schema::hasColumn('users', 'locked_until')) {
                    $table->timestamp('locked_until')->nullable()->after('failed_attempts');
                }
                if (!Schema::hasColumn('users', 'mfa_enabled')) {
                    $table->boolean('mfa_enabled')->default(false)->after('locked_until');
                }
                if (!Schema::hasColumn('users', 'mfa_method')) {
                    $table->string('mfa_method', 32)->nullable()->after('mfa_enabled');
                }
                if (!Schema::hasColumn('users', 'status')) {
                    $table->string('status', 20)->default('active')->after('mfa_method');
                }
            });
        }

        // G1 Module 3: School & Branch Management
        Schema::create('plt_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_url')->nullable();
            $table->string('motto')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('woreda', 80)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('tin_number', 40)->nullable();
            $table->string('locale', 8)->default('en');
            $table->string('timezone', 40)->default('Africa/Addis_Ababa');
            $table->string('currency', 10)->default('ETB');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('plt_campuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('address')->nullable();
            $table->boolean('is_main')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // G1 Module 6: System Configuration (replaces stolen `school_settings`)
        Schema::create('plt_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained('plt_schools')->cascadeOnDelete();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->string('current_term', 40)->default('Term 1');
            $table->string('invoice_prefix', 20)->default('INV-2026-');
            $table->string('receipt_prefix', 20)->default('RCPT-2026-');
            $table->string('date_format', 24)->default('YYYY-MM-DD');
            $table->json('grading_defaults_json')->nullable();
            $table->timestamps();
        });

        // Shared reference departments (replaces stolen `departments`; see docs note on plt_departments vs hr_departments)
        Schema::create('plt_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
            $table->unique(['school_id', 'name']);
        });

        // G1 Module 5: Roles & Permissions
        Schema::create('plt_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('key', 40);
            $table->string('name', 80);
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'key']);
        });

        Schema::create('plt_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('group_name', 40);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('plt_role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('plt_roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('plt_permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        // G1 Module 4: Academic Year, Terms & Holidays
        Schema::create('plt_academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('name', 32); // e.g., 2026/2027
            $table->string('ethiopian_year', 20)->nullable(); // e.g., 2019 E.C.
            $table->date('start_date');
            $table->date('end_date');
            $table->date('promotion_start_date')->nullable();
            $table->date('promotion_end_date')->nullable();
            $table->string('status', 20)->default('open'); // planned|open|closed
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('plt_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('plt_academic_years')->cascadeOnDelete();
            $table->string('name', 40); // Term 1, Term 2
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('plt_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('plt_academic_years')->nullOnDelete();
            $table->date('holiday_date');
            $table->string('title', 120);
            $table->string('calendar', 16)->default('gregorian'); // ethiopian|gregorian
            $table->timestamps();
        });

        // G1 Module 1: Hashed API password reset tokens
        Schema::create('plt_password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('token_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plt_password_resets');
        Schema::dropIfExists('plt_holidays');
        Schema::dropIfExists('plt_terms');
        Schema::dropIfExists('plt_academic_years');
        Schema::dropIfExists('plt_role_permissions');
        Schema::dropIfExists('plt_permissions');
        Schema::dropIfExists('plt_roles');
        Schema::dropIfExists('plt_departments');
        Schema::dropIfExists('plt_settings');
        Schema::dropIfExists('plt_campuses');
        Schema::dropIfExists('plt_schools');
    }
};
