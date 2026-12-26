# 04 — Shared Domain Events (`SSE-LARAVEL-v1.3`)

Implemented as **Laravel Events & Listeners**. Always dispatch after commit (`DB::afterCommit()`) so listeners never react to rolled-back transactions. Do not rename these event names.

| Event Name | Emitter | Listeners | Key Payload Summary |
| :--- | :--- | :--- | :--- |
| `platform.user.created` | **G1** | G8 | `school_id`, `user_id`, `role` |
| `students.student.enrolled` | **G2** | G5 (opt), G8 | `student_id`, `academic_year_id`, `grade_level_id`, `section_id` |
| `students.student.graduated` | **G2** | G7, G8 | `student_id`, `graduated_year` (auto-drafts `ops_alumni`) |
| `academics.marks.published` | **G3** | G6, G8 | `student_id`, `term_id`, `assessment_id` |
| `academics.attendance.marked` | **G3** | G6, G8 | `student_id`, `date`, `status` |
| `hr.staff.created` | **G4** | G1, G8 | `staff_id`, `user_id`, `department_id` |
| `hr.leave.approved` | **G4** | G3, G8 | `staff_id`, `start_date`, `end_date` |
| `hr.payroll.posted` | **G4** | G5, G8 | `run_no`, `period_start`, `period_end`, dept totals (`DECIMAL(12,2)`, NO payslips) |
| `finance.invoice.issued` | **G5** | G6, G8 | `invoice_no`, `student_id`, `total_amount` |
| `finance.payment.received` | **G5** | G6, G8 | `receipt_no`, `invoice_no`, `amount_paid` |
| `portals.announcement.published` | **G6** | G8 | `announcement_id`, `category`, `audience` |
| `ops.library.overdue` | **G7** | G6, G8 | `loan_id`, `borrower_id`, `fine_amount` |
| `tech.backup.completed` | **G8** | G8 (Ops) | `backup_id`, checksum, file size |

## Audit Ownership Reminder
- **Group 5** writes `fin_audit_logs` inside its local `DB::transaction()`.
- **Group 8** listens to all events above and appends to `tch_audit_logs` — never mutating another group's tables.
