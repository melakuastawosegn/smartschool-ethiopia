# 00 — Project Overview & Scope (`SSE-LARAVEL-v1.3`)

**Institution:** Wachemo University — College of Engineering and Technology, Department of Software Engineering  
**Course:** Software Engineering Tools and Practice  
**Stack:** React 18 (Vite + Vanilla CSS) · Laravel 11 / PHP 8.2+ · MySQL 8.0 (InnoDB)  
**Currency:** ETB stored strictly as `DECIMAL(12,2)` (never `FLOAT`/`DOUBLE`)

> **No Silent Forks:** Share one canonical handbook (`SSE-LARAVEL-v1.3_Shared_Handbook.pdf`) and these docs across all 8 groups. Propose any shared schema, role, or endpoint change together and bump the version once approved.

## Eight Development Groups (87 Teacher Modules: 72 Core · 15 Optional)

| Group | Name | API Prefix | DB Prefix | Modules | React Folder |
| :- | :--- | :--- | :--- | :--- | :--- |
| 1 | Core Platform, School Setup & Access | `/api/v1/platform` | `plt_` | 9 (7 Core / 2 Optional) | `modules/platform` |
| 2 | Student Lifecycle and Welfare | `/api/v1/students` | `stu_` | 8 (8 Core / 0 Optional) | `modules/students` |
| 3 | Teaching, Curriculum & Assessment | `/api/v1/academics` | `acd_` | 12 (11 Core / 1 Optional) | `modules/academics` |
| 4 | Staff, HR and Payroll | `/api/v1/hr` | `hr_` | 8 (8 Core / 0 Optional) | `modules/hr` |
| 5 | Finance, Fees and Accounting | `/api/v1/finance` | `fin_` | 10 (9 Core / 1 Optional) | `modules/finance` |
| 6 | Portals, Communication & Learning | `/api/v1/portals` | `ptl_` | 10 (9 Core / 1 Optional) | `modules/portals` |
| 7 | Library, Facilities, Inventory & Ops | `/api/v1/operations` | `ops_` | 10 (8 Core / 2 Optional) | `modules/operations` |
| 8 | Reporting, Security & Tech Ops | `/api/v1/tech` | `tch_` | 20 (12 Core / 8 Optional) | `modules/tech` |

## Pilot MVP vs. Phase 2 / Optional
- **Pilot MVP (First School Demo):** Auth, roles & lockout (G1) · School, academic year & terms (G1) · Student & staff records (G2, G4) · Classes, subjects & teacher assignment (G2, G3) · Attendance, exams, marks, grading & report cards (G3) · Basic reports, audit logs & nightly backups (G8).
- **Phase 2 & Optional:** Fees, billing, budgets & refunds (G5) · Parent/student portals & SMS (G6) · Library, assets, POs & transport (G7) · Full payroll & appraisals (G4) · Optional modules across G1, G3, G5, G6, G7 & G8.

## Class Build Order
1. **G1** ships auth, roles, school profile & academic year first.
2. **G2** and **G4** ship student and staff identities next.
3. **G3** connects both (`stu_*` and `hr_*`).
4. **G5, G6 & G7** build in parallel with seed data and switch to live APIs (or read-only DB fallback).
5. **G8** anchors reporting, SMS gateway, audit viewer & nightly `mysqldump` backups from Week 1.
