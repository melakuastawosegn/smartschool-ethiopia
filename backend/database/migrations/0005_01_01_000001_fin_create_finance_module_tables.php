<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group 5 — Finance, Fees & Accounting Schema (fin_* ONLY).
     * Does NOT create tables owned by other groups (references plt_* and stu_* FKs).
     * All monetary columns strictly use DECIMAL(12,2).
     * Financial history tables are never hard-deleted (audit/corrections via adjustments).
     */
    public function up(): void
    {
        // 1. Fee Structure Management
        Schema::create('fin_fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('code', 32);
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
            $table->unique(['school_id', 'code']);
        });

        // 4. Scholarship & Financial Aid
        Schema::create('fin_scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('code', 32);
            $table->foreignId('student_id')->constrained('stu_students')->restrictOnDelete();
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
            $table->unique(['school_id', 'code']);
        });

        // 2. Student Billing & Invoicing
        Schema::create('fin_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('invoice_no', 40);
            $table->foreignId('student_id')->constrained('stu_students')->restrictOnDelete();
            $table->foreignId('fee_structure_id')->nullable()->constrained('fin_fee_structures')->nullOnDelete();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->string('term', 40)->default('Term 1');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2);
            $table->date('due_date');
            $table->string('status', 24)->default('issued'); // draft|issued|partially_paid|paid|overdue|voided
            $table->string('void_reason')->nullable();
            $table->string('source_ref_id', 60)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'invoice_no']);
        });

        Schema::create('fin_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('fin_invoices')->cascadeOnDelete();
            $table->string('description');
            $table->string('item_type', 16)->default('charge'); // charge|discount
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        // 3. Fee Collection & Receipts
        Schema::create('fin_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('fin_invoices')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('stu_students')->restrictOnDelete();
            $table->decimal('amount_paid', 12, 2);
            $table->string('payment_method', 32); // Cash|Bank Transfer|POS|Telebirr|CBE Birr|Chapa
            $table->string('reference_no', 100)->unique();
            $table->date('payment_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fin_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 40)->unique();
            $table->foreignId('payment_id')->unique()->constrained('fin_payments')->restrictOnDelete();
            $table->string('verification_hash', 64);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        // 8. Payment Plans (Debt Tracking)
        Schema::create('fin_payment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('code', 32);
            $table->foreignId('invoice_id')->constrained('fin_invoices')->restrictOnDelete();
            $table->decimal('total_due', 12, 2);
            $table->json('installments');
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        // 6. Budget Management (80% warning / 100% hard limit)
        Schema::create('fin_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->foreignId('department_id')->constrained('plt_departments')->restrictOnDelete();
            $table->decimal('planned_amount', 12, 2);
            $table->decimal('actual_amount', 12, 2)->default(0);
            $table->unsignedTinyInteger('warning_pct')->default(80);
            $table->unsignedTinyInteger('limit_pct')->default(100);
            $table->timestamps();
            $table->unique(['school_id', 'academic_year', 'department_id']);
        });

        // 5. Vendors, Purchase Requests & Operating Expenses
        Schema::create('fin_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('tin_number', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('category', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('fin_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('voucher_no', 40)->nullable()->unique();
            $table->foreignId('department_id')->constrained('plt_departments')->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('fin_vendors')->nullOnDelete();
            $table->string('category', 60);
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('quotation_path')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('source', 20)->default('manual'); // manual|payroll|purchase_order
            $table->string('source_ref_id', 60)->nullable()->unique();
            $table->string('status', 20)->default('pending'); // pending|approved|rejected|disbursed
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 9. Refunds & Credit/Debit Adjustments (no hard deletes)
        Schema::create('fin_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
            $table->string('memo_no', 40);
            $table->foreignId('invoice_id')->constrained('fin_invoices')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('fin_payments')->nullOnDelete();
            $table->string('type', 20); // refund|credit_memo|debit_memo
            $table->decimal('amount', 12, 2);
            $table->string('method', 40)->default('Account Credit');
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'memo_no']);
        });

        // End-of-Day Cashier Reconciliation
        Schema::create('fin_daily_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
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

        // Local append-only Financial Audit Logs (committed inside DB::transaction())
        Schema::create('fin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('plt_schools')->cascadeOnDelete();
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
        Schema::dropIfExists('fin_audit_logs');
        Schema::dropIfExists('fin_daily_reconciliations');
        Schema::dropIfExists('fin_adjustments');
        Schema::dropIfExists('fin_expenses');
        Schema::dropIfExists('fin_vendors');
        Schema::dropIfExists('fin_budgets');
        Schema::dropIfExists('fin_payment_plans');
        Schema::dropIfExists('fin_receipts');
        Schema::dropIfExists('fin_payments');
        Schema::dropIfExists('fin_invoice_items');
        Schema::dropIfExists('fin_invoices');
        Schema::dropIfExists('fin_scholarships');
        Schema::dropIfExists('fin_fee_structures');
    }
};
