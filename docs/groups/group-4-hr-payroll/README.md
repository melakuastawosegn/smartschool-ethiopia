# Group 4 — Staff, HR and Payroll (`SSE-LARAVEL-v1.3`)

> Employee lifecycle through payroll. **8 teacher modules** (all 8 Core). Owns `staff_id` and sends aggregate payroll totals to Finance.

- **API Prefix:** `/api/v1/hr`
- **Database Prefix:** `hr_` (`0003_hr_*` — runs **before** `0004_acd_*`)
- **React Folder:** `frontend/src/modules/hr`
- **Git Branch:** `group-4/hr`

## 1. Staff, HR & Payroll Modules
### Core MVP (8)
1. Teacher and Staff Records
2. Staff Attendance and Leave
3. Staff Workload Management
4. Staff Performance and Appraisal
5. Staff Payroll and Benefits
6. Staff Recruitment and Onboarding
7. Staff Training and Development
8. Payroll Accounting Integration

### Optional (Post-MVP) (0)
None.

## 2. MySQL 8.0 Tables (`0003_hr_*`)
| Table | Key Columns |
| :--- | :--- |
| `hr_departments` | `id`, `school_id`, `code` (UQ/school), `name` |
| `hr_staff` | `id`, `school_id`, `user_id` (FK), `staff_no` (UQ/school), `full_name`, `sex`, `job_title`, `department_id` (FK), `employment_type`, `hired_on`, `status`, `qualifications_json` |
| `hr_attendance_staff` | `id`, `school_id`, `staff_id` (FK), `work_date`, `status` (`present`\|`absent`\|`late`\|`leave`), `source` (`manual`\|`qr`\|`biometric`) |
| `hr_leave_requests` | `id`, `school_id`, `staff_id` (FK), `type` (`annual`\|`sick`\|`maternity`\|`unpaid`), `start_date`, `end_date`, `days`, `status`, `decided_by` |
| `hr_workload` | `id`, `school_id`, `staff_id` (FK), `academic_year_id`, `term_id`, `assigned_hours`, `section_ids_json` |
| `hr_appraisals` | `id`, `school_id`, `staff_id` (FK), `period`, `scores_json`, `comments`, `goals_json`, `reviewer_id` |
| `hr_salary_structures` | `id`, `school_id`, `grade`, `basic_salary` `DECIMAL(12,2)`, `allowances_json`, `deductions_json` |
| `hr_payroll_runs` | `id`, `school_id`, `run_no` (UQ), `period_start`, `period_end`, `total_gross` `DECIMAL(12,2)`, `total_deductions` `DECIMAL(12,2)`, `total_net` `DECIMAL(12,2)`, `status` (`draft`\|`posted`), `posted_at` |
| `hr_payslips` | `id`, `school_id`, `payroll_run_id` (FK), `staff_id` (FK), `gross`, `deductions`, `net` `DECIMAL(12,2)`, `lines_json` (**RESTRICTED**) |
| `hr_vacancies` | `id`, `school_id`, `title`, `department_id` (FK), `status`, `applicants_json` |
| `hr_trainings` | `id`, `school_id`, `title`, `starts_on`, `participant_ids_json`, `hours` |

## 3. Laravel REST Endpoints (`/api/v1/hr`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET/POST` | `/departments` | Official school departments |
| `GET/POST` | `/staff` | Staff directory / create employee |
| `GET/PATCH` | `/staff/{id}` | Profile, qualifications & status |
| `GET/POST` | `/attendance` | Daily staff attendance sheet |
| `GET/POST` | `/leave` | Submit leave request |
| `POST` | `/leave/{id}/decide` | Approve / reject → fires `hr.leave.approved` |
| `GET` | `/workload` | Hours vs G3 teacher assignments |
| `GET/POST` | `/appraisals` | Performance reviews & goals |
| `GET/POST` | `/salary-structures` | Pay grades, allowances & deductions |
| `GET/POST` | `/payroll-runs` | Create monthly payroll period |
| `POST` | `/payroll-runs/{id}/post` | Finalize → fires `hr.payroll.posted` |
| `GET` | `/payslips/{id}` | **RESTRICTED:** self or `hr:payroll` only |
| `GET/POST` | `/vacancies` · `/applicants/{aid}` | Recruitment pipeline & onboarding |
| `GET/POST` | `/trainings` · `/{id}/enroll` | Professional development (CPD) |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/hr/external/departments` — G5 (official department list for budgets)
- `GET /api/v1/hr/external/staff` — G3, G5, G7 (active staff directory, **NO** salaries)
- `GET /api/v1/hr/external/payroll-runs/{runId}/summary` — G5 (aggregate period/dept totals, **NO** payslips)

## 4. React 18 Screens
Staff Directory · Employee Profile · Attendance Sheet · Leave Inbox · Workload vs G3 · Appraisals · Salary Structures · Payroll Run · Payslip (restricted) · Vacancies & Onboarding · Trainings · Post Payroll to Finance

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `hr:read`, `hr:write`, `hr:leave:approve`, `hr:payroll`, `hr:recruit`
- **Emits:** `hr.staff.created` · `hr.leave.approved` · `hr.payroll.posted` (via `DB::afterCommit()`)
- **Listens to:** None required (reads G3 `/external/teacher-assignments` for workload)
- **Rules:** **Salary confidentiality (STRICT):** Individual `hr_payslips` are restricted to the employee or `hr:payroll` role. G5 receives **only** aggregate run totals & department breakdowns with a unique `run_no` for idempotency. All money `DECIMAL(12,2)`.

## 6. Dependencies & Handoffs
Depends on G1 (`user_id`, `school_id`) — Migration `0003` (runs **before** `0004_acd_*`). Provides `staff_id` to G3/G7/G8, and departments & aggregate payroll totals to G5.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0003_hr_*`), departments, staff model & `plt_users` link
- **Week 2:** Staff attendance & leave request/approval + event
- **Week 3:** Workload aggregation reading G3 assignments
- **Week 4:** Salary structures, monthly payroll run & payslips
- **Week 5:** `hr.payroll.posted` event handoff to G5 & appraisals
- **Week 6:** Vacancies, onboarding checklist, trainings & tests
