<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group 8 — Cross-System Append-Only Audit Trail (tch_*).
     * Runs LAST (0008_*). Never stores passwords, tokens, health, or discipline details.
     * Exposes NO update or delete endpoints.
     */
    public function up(): void
    {
        Schema::create('tch_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('plt_schools')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 160)->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->string('group_code', 16)->index(); // G1..G8
            $table->string('action', 80)->index();
            $table->string('entity_type', 60)->index();
            $table->string('entity_id', 80)->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('request_id', 64)->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tch_audit_logs');
    }
};
