# Group 5 — Finance, Fees and Accounting (`SSE-LARAVEL-v1.3`)

> Student charges, payments, receipts, expenses, budgets, debts & reports. **10 teacher modules** (9 Core · 1 Optional). All money `DECIMAL(12,2)` ETB.

- **API Prefix:** `/api/v1/finance`
- **Database Prefix:** `fin_` (`0005_fin_*` — runs after G1, G2, G4)
- **React Folder:** `frontend/src/modules/finance`
- **Git Branch:** `group-5/finance`

## 1. Finance Modules
### Core MVP (9)
1. Fee Structure Management
2. Student Billing and Invoicing
3. Fee Collection and Receipts
4. Scholarship and Financial Aid
5. Expense and Purchase Management
6. Budget Management
7. Accounting and Financial Reports
8. Debt and Outstanding Fee Management
9. Refund and Adjustment Management

### Optional (Post-MVP) (1)
10. Payment Gateway Integration *(Telebirr / CBE Birr / Chapa, optional)*

## 2. MySQL 8.0 Tables (`0005_fin_*`)
| Table | Key Columns |
| :--- | :--- |
| `fin_fee_structures` | `id`, `school_id`, `code` (UQ), `academic_year`, `grade_level`, `tuition/reg/exam/lab/sports/transport`, `total_base` `DECIMAL(12,2)`, `status` |
| `fin_scholarships` | `id`, `school_id`, `code` (UQ), `student_id` (FK), `type`, `discount_type` (`percent`\|`fixed`), `value` `DECIMAL(12,2)`, `status`, `approved_by` |
| `fin_invoices` | `id`, `school_id`, `invoice_no` (UQ), `student_id` (FK), `subtotal`, `discount`, `total`, `paid`, `balance_due` `DECIMAL(12,2)`, `due_date`, `status`, `source_ref_id` (UQ) |
| `fin_invoice_items` | `id`, `invoice_id` (FK), `description`, `item_type` (`charge`\|`discount`), `amount` `DECIMAL(12,2)` |
| `fin_payments` | `id`, `school_id`, `invoice_id` (FK), `student_id` (FK), `amount_paid` `DECIMAL(12,2)`, `payment_method`, `reference_no` (UQ), `payment_date` |
| `fin_receipts` | `id`, `receipt_no` (UQ), `payment_id` (FK, UQ), `verification_hash` (SHA-256), `issued_at` |
| `fin_payment_plans` | `id`, `code` (UQ), `invoice_id` (FK), `total_due` `DECIMAL(12,2)`, `installments_json`, `status` |
| `fin_budgets` | `id`, `school_id`, `academic_year`, `department_id` (FK), `planned_amount`, `actual_amount` `DECIMAL(12,2)`, `warning=80`, `limit=100` |
| `fin_vendors` · `fin_expenses` | Vendor TIN/phone; unique `voucher_no`, `department_id`, `source` (`manual`\|`payroll`\|`purchase_order`), `source_ref_id` (UQ), `status` |
| `fin_adjustments` | `id`, `memo_no` (UQ), `invoice_id` (FK), `type` (`refund`\|`credit_memo`\|`debit_memo`), `amount` `DECIMAL(12,2)`, `status` |
| `fin_daily_reconciliations` | `id`, `cashier_id`, `reconcile_date`, `system_cash`, `system_digital`, `counted_cash`, `discrepancy` `DECIMAL(12,2)`, `status` |
| `fin_audit_logs` | Local append-only financial mutation log inside `DB::transaction()` (actor, role, action, before, after) |

## 3. Laravel REST Endpoints (`/api/v1/finance`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET/POST` | `/fee-structures` | Tuition & mandatory fees by grade |
| `GET` | `/invoices` · `/invoices/{id}` | List & itemized invoice details |
| `POST` | `/invoices/batch-generate` | Atomic batch billing + discounts |
| `GET/POST` | `/payments` | Locked payment + sequential receipt |
| `GET` | `/receipts/{receiptNo}` | Receipt record (PDF via G8) |
| `GET/POST` | `/scholarships` · `/{id}/decide` | Aid, waivers & approval queue |
| `GET/POST` | `/expenses` · `/{id}/approve` | POs & budget 80%/100% check |
| `GET/PUT` | `/budgets` | Departmental planned vs actual |
| `GET` | `/debts` · `POST /payment-plans` | 30/60/90+ aging & installments |
| `GET/POST` | `/adjustments` · `/{id}/decide` | Refunds, credit & debit memos |
| `POST` | `/reconciliations/close-day` | End-of-day cashier drawer closing |
| `GET` | `/reports/summary` · `/cashbook` | Income/expense, cashbook, aging |
| `GET` | `/audit-logs` | Read-only local financial log |
| `POST` | `/gateway/webhook` *(opt)* | HMAC SHA-256 verified callback |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/finance/external/dashboard-summary` — G1 (total collected, outstanding & overdue KPIs)
- `GET /api/v1/finance/external/students/{id}/clearance` — G2/G3 (zero-balance graduation check)
- `GET /api/v1/finance/external/students/{id}/statement` — G6 (linked child/own statement only)
- `GET /api/v1/finance/external/receipts/{receiptNo}` — G6 (verifiable receipt info)
- `GET /api/v1/finance/external/payroll-expenses/{runId}` — G4 (confirm payroll posted + `voucher_no`)
- `GET /api/v1/finance/external/items/{refId}/status` — G7 (PO / library fine billing status)
- `GET /api/v1/finance/external/reports/summary` — G8 (aggregate income/expense/aging)

## 4. React 18 Screens
Dashboard (Fee Donut + Cash Flow) · Fee Structures · Invoices & Batch Modal · Payments & Receipts · Printable Receipt · Scholarships · Expenses & POs · Budgets (80%/100%) · Debts & Payment Plans · Refunds & Memos · Daily Closing · Reports & CSV · Audit Trail · *(optional)* Gateway Sandbox · Parent Statement

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `finance:read`, `finance:invoice`, `finance:collect`, `finance:expense`, `finance:report`, `finance:refund`
- **Emits:** `finance.invoice.issued` · `finance.payment.received` (via `DB::afterCommit()`)
- **Listens to:** `students.student.enrolled` *(optional auto-bill)* · `hr.payroll.posted` (creates `source=payroll` expense)
- **Rules:** Use `DB::transaction()` + `lockForUpdate()` on all payments & balances. Unique `reference_no` returns `409 CONFLICT`. Budget `>=80%` warning (`warning=80`); `>100%` hard block (`422 VALIDATION_ERROR`, `limit=100`). No hard deletes. `school_auditor` strictly read-only (`403` on mutations). Local `fin_audit_logs` is **never** mutated by G8.

## 6. Dependencies & Handoffs
Depends on G1 (`school_id`, users, roles, years), G2 (students, guardians, grades — **NO** health/discipline), and G4 (departments & aggregate payroll totals — **NO** payslips). Migration `0005`.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0005_fin_*`), fee structures, RBAC & seed data
- **Week 2:** Batch invoicing, lifecycle states (`draft` → `voided`) & detail drawer
- **Week 3:** Atomic payments, receipts, EOD closing & duplicate `409` guard
- **Week 4:** Scholarships, 30/60/90+ day aging & installment payment plans
- **Week 5:** Vendors, expenses, 80%/100% budgets & `hr.payroll.posted` listener
- **Week 6:** Refunds/memos, reports/CSV, `/external/*` routes, optional webhook & tests
