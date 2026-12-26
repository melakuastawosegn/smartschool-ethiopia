<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group 5 — Finance, Fees & Accounting Schema (MySQL 8.0 InnoDB / SQLite compatible).
     * All monetary columns strictly use DECIMAL(12,2).
     * Financial history tables are never hard-deleted (audit/corrections via adjustments).
     */
    public function up(): void
    {
        // Role & status columns added to shared users table (G1 boundary)
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 40)->default('accountant')->after('email');
                $table->string('phone', 32)->nullable()->after('role');
                $table->unsignedBigInteger('linked_student_id')->nullable()->after('phone');
            });
        }

        // Lightweight reference tables for standalone dev (mirror G1, G2, G4 contracts)
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('school_name');
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('tin_number', 40)->nullable();
            $table->string('currency', 10)->default('ETB');
            $table->string('academic_year', 20)->default('2026/2027');
            $table->string('current_term', 40)->default('Term 1');
            $table->string('invoice_prefix', 20)->default('INV-2026-');
            $table->string('receipt_prefix', 20)->default('RCPT-2026-');
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('admission_no', 40)->unique();
            $table->string('full_name');
            $table->string('grade_level', 40);
            $table->string('section', 20)->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('status', 20)->default('active'); // active|transferred|withdrawn|graduated
            $table->date('enrollment_date')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        // 1. Fee Structure Management
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('academic_year', 20);
            $table->string('grade_level', 60);
            $table->decimal('tuition_fee', 12, 2)->default(0);
            $table->decimal('registration_fee', 12, 2)->default(0);
            $table->decimal('exam_fee', 12, 2)->default(0);
            $table->decimal('lab_fee', 12, 2)->default(0);
            $table->decimal('sports_fee', 12, 2)->default(0);
            $table->decimal('transport_fee', 12, 2)->default(0);
            $table->decimal('total_base', 12, 2)->default(0);
            $table->string('status', 20)->default('active'); // draft|active|archived
            $table->unsignedInteger('student_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. Scholarship & Financial Aid
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->string('type', 40); // merit|sibling|staff_child|subsidy
            $table->string('discount_type', 16); // percent|fixed
            $table->decimal('value', 12, 2);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 2. Student Billing & Invoicing
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->nullOnDelete();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->string('term', 40)->default('Term 1 (2026/27)');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2);
            $table->date('due_date');
            $table->string('status', 24)->default('issued'); // draft|issued|partially_paid|paid|overdue|voided
            $table->string('void_reason')->nullable();
            $table->string('source_ref_id', 60)->nullable()->unique(); // prevents duplicate external billing (e.g. G7 fines)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('description');
            $table->string('item_type', 16)->default('charge'); // charge|discount
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        // 3. Fee Collection & Receipts
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->decimal('amount_paid', 12, 2);
            $table->string('payment_method', 32); // Cash|Bank Transfer|POS|Telebirr|CBE Birr|Chapa
            $table->string('reference_no', 100)->unique(); // idempotency key
            $table->date('payment_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 40)->unique();
            $table->foreignId('payment_id')->unique()->constrained('payments')->restrictOnDelete();
            $table->string('verification_hash', 64);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        // 8. Payment Plans (Debt Tracking)
        Schema::create('payment_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->decimal('total_due', 12, 2);
            $table->json('installments'); // [{label, due_date, amount, paid}]
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 6. Budget Management (80% warning / 100% hard limit)
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->decimal('planned_amount', 12, 2);
            $table->decimal('actual_amount', 12, 2)->default(0);
            $table->unsignedTinyInteger('warning_pct')->default(80);
            $table->unsignedTinyInteger('limit_pct')->default(100);
            $table->timestamps();
            $table->unique(['academic_year', 'department_id']);
        });

        // 5. Vendors, Purchase Requests & Operating Expenses
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tin_number', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('category', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 40)->nullable()->unique();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('category', 60);
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('quotation_path')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('source', 20)->default('manual'); // manual|payroll|purchase_order
            $table->string('source_ref_id', 60)->nullable()->unique(); // e.g., G4 payroll_run_id or G7 po_id
            $table->string('status', 20)->default('pending'); // pending|approved|rejected|disbursed
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 9. Refunds & Credit/Debit Adjustments (no hard deletes!)
        Schema::create('adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('memo_no', 40)->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('type', 20); // refund|credit_memo|debit_memo
            $table->decimal('amount', 12, 2);
            $table->string('method', 40)->default('Account Credit');
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // End-of-Day Cashier Reconciliation
        Schema::create('daily_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reconcile_date');
            $table->decimal('system_cash_total', 12, 2)->default(0);
            $table->decimal('system_digital_total', 12, 2)->default(0);
            $table->decimal('counted_cash_total', 12, 2)->default(0);
            $table->decimal('discrepancy', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('reconciled'); // reconciled|flagged
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Append-only Financial Audit Logs (no update/delete APIs ever exposed)
        Schema::create('financial_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->string('action', 60);
            $table->string('entity_type', 40);
            $table->string('entity_id', 60);
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_audit_logs');
        Schema::dropIfExists('daily_reconciliations');
        Schema::dropIfExists('adjustments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('payment_plans');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_settings');
    }
};
