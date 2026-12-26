<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group 2 — Student Lifecycle & Welfare Spine (stu_*).
     * Runs SECOND (0002_*), after Group 1 (0001_plt_*).
     * Owns student_id, guardian records, and restricted health/discipline tables.
     */
    public function up(): void
    {
        Schema::create('stu_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admission_no', 40);
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('full_name', 200);
            $table->string('sex', 16)->nullable();
            $table->date('dob')->nullable();
            $table->string('grade_level', 40);
            $table->string('section', 20)->nullable();
            $table->string('photo_url')->nullable();
            $table->string('status', 20)->default('active'); // active|transferred|withdrawn|graduated
            $table->date('enrollment_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'admission_no']);
        });

        Schema::create('stu_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name', 160);
            $table->string('relation', 40)->default('Parent');
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('stu_guardian_student', function (Blueprint $table) {
            $table->foreignId('guardian_id')->constrained('stu_guardians')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('stu_students')->cascadeOnDelete();
            $table->boolean('is_primary_billing')->default(false);
            $table->primary(['guardian_id', 'student_id']);
        });

        // RESTRICTED — Child protection rule: requires `students:sensitive` permission
        Schema::create('stu_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('student_id')->unique()->constrained('stu_students')->cascadeOnDelete();
            $table->string('blood_group', 8)->nullable();
            $table->text('allergies')->nullable();
            $table->string('emergency_contact', 160)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // RESTRICTED — Child protection rule: requires `students:sensitive` permission
        Schema::create('stu_discipline_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('stu_students')->cascadeOnDelete();
            $table->date('incident_date');
            $table->string('severity', 20)->default('low'); // low|medium|high
            $table->text('summary');
            $table->text('action_taken')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stu_discipline_incidents');
        Schema::dropIfExists('stu_health_records');
        Schema::dropIfExists('stu_guardian_student');
        Schema::dropIfExists('stu_guardians');
        Schema::dropIfExists('stu_students');
    }
};
