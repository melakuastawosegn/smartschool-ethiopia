# 01 — API, Dependency & Migration Order Matrix (`SSE-LARAVEL-v1.3`)

Run Laravel migrations strictly in this order so `php artisan migrate:fresh --seed` succeeds on **MySQL 8.0 InnoDB** with zero foreign-key failures:

| Order / Prefix | Group | Depends On (FKs) | Provides Primary IDs | Rule |
| :--- | :--- | :--- | :--- | :--- |
| `0001_plt_*` | **G1** | None | `school_id`, `user_id`, `academic_year_id`, `term_id` | Runs first; creates users & Sanctum tables |
| `0002_stu_*` | **G2** | G1 | `student_id`, `grade_level_id`, `section_id`, `guardian_id` | Independent of HR; student master data |
| `0003_hr_*` | **G4** | G1 | `staff_id`, `department_id`, `payroll_run_id` | **Runs BEFORE G3** so `staff_id` FKs resolve |
| `0004_acd_*` | **G3** | G1, G2, G4 | `subject_id`, `assessment_id` | Connects students, sections & teachers |
| `0005_fin_*` | **G5** | G1, G2, G4 | `invoice_id`, `receipt_no`, `voucher_no` | All money `DECIMAL(12,2)`; unique refs |
| `0006_ptl_*` | **G6** | G1, G2, G3, G5 | `announcement_id`, `notification_id` | Reads published marks & statements only |
| `0007_ops_*` | **G7** | G1, G2, G4 | `room_id`, `po_no`, `route_id` | Unique `po_no` / `source_ref_id` for G5 |
| `0008_tch_*` | **G8** | G1–G7 (read-only) | `document_id`, `backup_id`, `audit_id` | Runs last; append-only logs & archives |

## Read-Only `/external/*` Endpoints Across All Eight Groups

| Owner | Route | Consumers | Purpose |
| :--- | :--- | :--- | :--- |
| **G1** | `GET /api/v1/platform/external/school-profile` | All | School name, logo, TIN, contacts |
| **G1** | `GET /api/v1/platform/external/academic-years/current` | All | Active academic year & current term |
| **G1** | `GET /api/v1/platform/external/users/{id}` | All | Basic actor name & role |
| **G2** | `GET /api/v1/students/external/students` & `/enrollments` | G3, G5, G7 | Active rosters *(NO health/discipline)* |
| **G2** | `GET /api/v1/students/external/guardians/{userId}/students` | G5, G6 | Parent → linked `student_id` authorization |
| **G3** | `GET /api/v1/academics/external/students/{id}/published-results` | G5, G6, G8 | Published marks ONLY *(never draft)* |
| **G3** | `GET /api/v1/academics/external/teacher-assignments` | G4 | Teaching hours for workload |
| **G4** | `GET /api/v1/hr/external/departments` & `/staff` | G3, G5, G7 | Departments & staff *(NO salaries)* |
| **G4** | `GET /api/v1/hr/external/payroll-runs/{runId}/summary` | G5 | Aggregate period/dept totals *(NO payslips)* |
| **G5** | `GET /api/v1/finance/external/dashboard-summary` | G1 | Collected, outstanding & overdue KPIs |
| **G5** | `GET /api/v1/finance/external/students/{id}/clearance` | G2, G3 | Zero-balance graduation check |
| **G5** | `GET /api/v1/finance/external/students/{id}/statement` | G6 | Own / linked child statement |
| **G5** | `GET /api/v1/finance/external/receipts/{receiptNo}` | G6 | Verifiable receipt info & hash |
| **G5** | `GET /api/v1/finance/external/payroll-expenses/{runId}` | G4 | Payroll posted confirmation + `voucher_no` |
| **G5** | `GET /api/v1/finance/external/items/{refId}/status` | G7 | PO / library fine status |
| **G5** | `GET /api/v1/finance/external/reports/summary` | G8 | Aggregate income/expense/aging |
| **G6** | `POST /api/v1/portals/external/notifications/dispatch` | G2, G3, G5 | Templated alert trigger (calls G8 SMS) |
| **G7** | `GET /api/v1/operations/external/rooms` & `/transport/assignments` | G3, G5 | Rooms & bus rider billing list |
| **G7** | `GET /api/v1/operations/external/purchase-orders/pending` | G5 | Approved POs awaiting disbursement |
| **G8** | `POST /api/v1/tech/external/documents/generate` & `/sms/send` | G2, G3, G5, G6 | Central PDFs & SMS gateway |
| **G8** | `GET /api/v1/tech/external/ops/health` | Monitoring | Public liveness probe |

## Clarified Overlaps
1. **SMS:** **Group 6** owns notification triggers, message templates (`en`/`am`/`om`), and `ptl_notifications` logs. **Group 8** owns the SMS gateway provider (`POST /api/v1/tech/integrations/sms/send`, using `ConsoleSmsProvider` for local demo). Group 6 calls Group 8.
2. **Audit Logs:** **Group 5** keeps local `fin_audit_logs` committed inside the same `DB::transaction()` as financial writes. **Group 8** maintains cross-system append-only `tch_audit_logs` (with automatic sensitive-field redaction) and **never mutates Group 5's records**.

## Frozen Shared Reference Spines (Implemented in Repo)

### Group 1 (`0001_01_01_000003_plt_create_platform_tables.php`)
- `plt_schools`: `id` (`school_id`), `name`, `logo_url`, `motto`, `address`, `city`, `woreda`, `phone`, `email`, `tin_number`, `locale`, `timezone`, `currency` (`ETB`)
- `plt_campuses`: `id`, `school_id` (FK), `name`, `address`, `is_main`
- `plt_settings`: `id`, `school_id` (UQ FK), `academic_year`, `current_term`, `invoice_prefix`, `receipt_prefix`, `date_format`, `grading_defaults_json`
- `plt_departments`: `id`, `school_id` (FK), `code`, `name` — **Ambiguity Note:** shared reference spine currently uses `plt_departments`; Group 4 README lists `hr_departments`. Final decision required before G4 migration lands (either G4 consumes `plt_departments` or syncs from it).
- `plt_roles` (`id`, `school_id`, `key`, `name`, `description`, `is_system`), `plt_permissions` (`id`, `key`, `group_name`, `description`), `plt_role_permissions` (`role_id`, `permission_id`)
- `plt_academic_years`: `id` (`academic_year_id`), `school_id` (FK), `name`, `ethiopian_year`, `start_date`, `end_date`, `promotion_start_date`, `promotion_end_date`, `status`, `is_active`
- `plt_terms`: `id` (`term_id`), `school_id` (FK), `academic_year_id` (FK), `name`, `start_date`, `end_date`, `is_current`
- `plt_holidays`: `id`, `school_id` (FK), `academic_year_id`, `holiday_date`, `title`, `calendar` (`ethiopian|gregorian`)
- `plt_password_resets`: `id`, `email`, `token_hash`, `expires_at`, `used_at`, `created_at`
- Laravel framework tables (`users` extended with `school_id`, `role`, `phone`, `locale`, `linked_student_id`, `failed_attempts`, `locked_until`, `mfa_enabled`, `mfa_method`, `status`; plus Sanctum `personal_access_tokens` with `ip_address`/`user_agent`).

### Group 2 (`0002_01_01_000001_stu_create_student_tables.php`)
- `stu_students`: `id` (`student_id`), `school_id` (FK), `user_id` (nullable FK), `admission_no` (UQ/school), `first_name`, `middle_name`, `last_name`, `full_name`, `sex`, `dob`, `grade_level`, `section`, `photo_url`, `status`, `enrollment_date`, `deleted_at`
- `stu_guardians`: `id`, `school_id` (FK), `user_id` (nullable FK), `full_name`, `relation`, `phone`, `email`
- `stu_guardian_student`: `guardian_id` (FK), `student_id` (FK), `is_primary_billing`
- `stu_health_records` & `stu_discipline_incidents`: **RESTRICTED (`students:sensitive` only)** — never returned on generic student routes or sent to Finance.
