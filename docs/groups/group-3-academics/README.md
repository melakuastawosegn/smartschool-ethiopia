# Group 3 — Teaching, Curriculum and Assessment (`SSE-LARAVEL-v1.3`)

> Teaching delivery, attendance, grading & report cards. **12 teacher modules** (11 Core · 1 Optional).

- **API Prefix:** `/api/v1/academics`
- **Database Prefix:** `acd_` (`0004_acd_*` — runs **after** `0003_hr_*`)
- **React Folder:** `frontend/src/modules/academics`
- **Git Branch:** `group-3/academics`

## 1. Teaching, Curriculum & Assessment Modules
### Core MVP (11)
1. Curriculum and Subject Management
2. Teacher Assignment Management
3. Timetable Management
4. Examination Management
5. Assessment and Marks Management
6. Grading and Grade Calculation
7. Report Card and Transcript Management
9. Examination Moderation and Approval
10. Promotion and Graduation Rules
11. Academic Performance Analytics
12. Homework and Assignment Management

### Optional (Post-MVP) (1)
8. Class Ranking and Performance Analysis *(optional)*

## 2. MySQL 8.0 Tables (`0004_acd_*`)
| Table | Key Columns |
| :--- | :--- |
| `acd_subjects` | `id`, `school_id`, `code` (UQ/school), `name`, `grade_level_id` (FK), `contact_hours`, `prerequisites_json` |
| `acd_curricula` | `id`, `school_id`, `name`, `version`, `academic_year_id` (FK), `subject_ids_json` |
| `acd_teacher_assignments` | `id`, `school_id`, `staff_id` (FK→`hr_staff`), `subject_id` (FK), `section_id` (FK), `academic_year_id`, `term_id` |
| `acd_timetables` | `id`, `school_id`, `section_id` (FK), `day`, `start_time`, `end_time`, `subject_id`, `staff_id`, `room_id` |
| `acd_student_attendance` | `id`, `school_id`, `student_id` (FK), `date`, `status` (`present`\|`absent`\|`late`\|`excused`), `marked_by` |
| `acd_exams` | `id`, `school_id`, `name`, `exam_type`, `starts_on`, `room_id`, `invigilator_ids_json` |
| `acd_assessments` | `id`, `school_id`, `subject_id` (FK), `section_id` (FK), `type`, `max_score` `DECIMAL(6,2)`, `weight`, `due_on` |
| `acd_marks` | `id`, `school_id`, `student_id` (FK), `assessment_id` (FK), `score` `DECIMAL(6,2)`, `status` (`draft`\|`submitted`\|`published`), `entered_by`, `approved_by` |
| `acd_grade_scales` | `id`, `school_id`, `name`, `bands_json`, `pass_mark` `DECIMAL(5,2)` |
| `acd_report_cards` | `id`, `school_id`, `student_id` (FK), `term_id` (FK), `average` `DECIMAL(5,2)`, `document_id`, `published_at` |
| `acd_homework` | `id`, `school_id`, `section_id` (FK), `subject_id` (FK), `title`, `due_on`, `submissions_json` |
| `acd_promotion_rules` | `id`, `school_id`, `pass_average` `DECIMAL(5,2)`, `supplementary_allowed` (bool), `max_fails` |

## 3. Laravel REST Endpoints (`/api/v1/academics`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET/POST` | `/subjects` · `/curricula` | Subject catalog & curriculum versions |
| `GET/POST` | `/teacher-assignments` | Assign teachers to subjects & sections |
| `GET/PUT` | `/timetables` | Timetable grid + conflict detection |
| `GET/POST` | `/attendance` | Daily student attendance sheet |
| `GET/POST` | `/exams` · `/assessments` | Exam schedules & assessment setup |
| `GET/PUT` | `/marks` | Draft marks entry grid (assigned sections) |
| `POST` | `/marks/submit` | Submit draft marks for moderation |
| `POST` | `/marks/approve` | Publish marks → fires `academics.marks.published` |
| `GET/PUT` | `/grade-scales` | Weights, bands & pass thresholds |
| `GET/POST` | `/report-cards` · `/generate` | Term cards (PDF generated via G8) |
| `GET` | `/rankings` *(opt)* | Class rankings if school policy allows |
| `GET/PUT` | `/promotion-rules` | Pass / repeat / supplementary rules |
| `GET` | `/analytics/performance` | Subject & term performance trends |
| `GET/POST` | `/homework` · `/{id}/submit` | Homework publishing & submissions |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/academics/external/students/{id}/published-results` — G5 (merit), G6, G8 (**published marks ONLY**, never draft)
- `GET /api/v1/academics/external/students/{id}/attendance-summary` — G6, G8 (term attendance stats)
- `GET /api/v1/academics/external/teacher-assignments` — G4 (workload hours per `staff_id`)

## 4. React 18 Screens
Subjects · Curriculum · Teacher Assignments · Timetable Grid (conflict highlight) · Attendance Sheet · Exams · Assessments · Marks Grid · Moderation Queue · Grade Scales · Report Cards · Homework · Analytics · *(optional)* Rankings

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `subjects:write`, `timetable:write`, `attendance:mark`, `marks:enter`, `marks:publish`, `reportcards:generate`
- **Emits:** `academics.marks.published` · `academics.attendance.marked` (via `DB::afterCommit()`)
- **Listens to:** `hr.leave.approved` (flags substitute needed on timetable)
- **Rules:** Teachers edit **only** their assigned sections. Draft/submitted marks must **never** appear on G6 portals or G8 report cards. Any post-publish mark edit requires before/after entry in G8 `tch_audit_logs`.

## 6. Dependencies & Handoffs
Depends on G1 (years/terms), G2 (students/sections), and G4 (`staff_id`) — Migration `0004` (runs **after** `0003_hr_*`). Provides published marks & attendance to G6 and G8.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0004_acd_*`), subjects, curricula & teacher assignments
- **Week 2:** Timetable grid + room/teacher conflict detection
- **Week 3:** Daily attendance & homework module
- **Week 4:** Assessments, marks entry grid & configurable grade scales
- **Week 5:** Moderation approval, publish event & report card G8 PDF hook
- **Week 6:** Analytics, promotion rules, optional rankings & tests
