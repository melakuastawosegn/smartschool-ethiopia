# Group 2 — Student Lifecycle and Welfare (`SSE-LARAVEL-v1.3`)

> Application through graduation. **8 teacher modules** (all 8 Core; health & discipline strictly restricted). Owns `student_id`.

- **API Prefix:** `/api/v1/students`
- **Database Prefix:** `stu_` (`0002_stu_*` — runs after G1)
- **React Folder:** `frontend/src/modules/students`
- **Git Branch:** `group-2/students`

## 1. Student Lifecycle & Welfare Modules
### Core MVP (8)
1. Student Admission and Registration
2. Student Profile Management
3. Class, Grade and Section Management
4. Student Enrollment and Promotion
5. Student Health and Welfare *(restricted)*
6. Student ID and Document Management
7. Student Clearance and Graduation
8. Student Discipline Management *(restricted)*

### Optional (Post-MVP) (0)
None.

## 2. MySQL 8.0 Tables (`0002_stu_*`)
| Table | Key Columns |
| :--- | :--- |
| `stu_applications` | `id`, `school_id`, `applicant_name`, `dob`, `sex`, `guardian_phone`, `status` (`applied`\|`accepted`\|`rejected`\|`waitlist`), `documents_json` |
| `stu_students` | `id`, `school_id`, `user_id` (FK), `admission_no` (UQ/school), `first_name`, `middle_name`, `last_name`, `sex`, `dob`, `photo_url`, `status`, `deleted_at` |
| `stu_guardians` | `id`, `school_id`, `user_id` (FK), `full_name`, `relation`, `phone`, `email` |
| `stu_guardian_student` | Pivot: `guardian_id` (FK), `student_id` (FK), `is_primary_billing` |
| `stu_grade_levels` | `id`, `school_id`, `name` (Grade 10), `level_no`, `capacity` |
| `stu_sections` | `id`, `school_id`, `grade_level_id` (FK), `name` (A/B), `capacity`, `room_id` (nullable) |
| `stu_enrollments` | `id`, `school_id`, `student_id` (FK), `academic_year_id` (FK), `grade_level_id` (FK), `section_id` (FK), `enrollment_type`, `status` |
| `stu_promotions` | `id`, `school_id`, `student_id` (FK), `from_year_id`, `to_year_id`, `decision` (`promote`\|`repeat`\|`withdraw`) |
| `stu_documents` | `id`, `school_id`, `student_id` (FK), `doc_type`, `file_url` |
| `stu_clearances` | `id`, `school_id`, `student_id` (FK), `departments_json`, `finance_cleared` (bool), `signed_at` |
| `stu_health_records` | `id`, `school_id`, `student_id` (FK), `emergency_contact`, `notes` (**RESTRICTED**) |
| `stu_discipline_incidents` | `id`, `school_id`, `student_id` (FK), `incident_date`, `summary`, `action` (**RESTRICTED**) |

## 3. Laravel REST Endpoints (`/api/v1/students`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET/POST` | `/applications` | Admission intake queue |
| `PATCH` | `/applications/{id}/decision` | Accept / reject / waitlist |
| `POST` | `/applications/{id}/register` | Create student + unique `admission_no` |
| `GET/PATCH` | `/profiles` · `/profiles/{id}` | Student directory & profile |
| `GET/POST` | `/profiles/{id}/guardians` | Link guardians & billing contact |
| `GET/POST` | `/grade-levels` · `/sections` | Grade levels and class sections |
| `POST` | `/sections/{id}/assign` | Assign student to section (capacity check) |
| `GET/POST` | `/enrollments` | Enroll / transfer / withdraw |
| `POST` | `/promotions` | Bulk promote / repeat batch |
| `GET/POST` | `/documents` | Student document metadata (PDF via G8) |
| `GET/POST` | `/clearances` · `/{id}/signoff` | Graduation clearance (calls G5) |
| `GET/PUT` | `/health/{studentId}` | **RESTRICTED:** `nurse` / `students:sensitive` |
| `GET/POST` | `/discipline` | **RESTRICTED:** `students:sensitive` only |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/students/external/students` — G3, G5, G7 (active student lookup, **NO** health/discipline)
- `GET /api/v1/students/external/enrollments` — G3, G5 (enrolled rosters by year/grade/section)
- `GET /api/v1/students/external/guardians/{userId}/students` — G5, G6 (`parent` → linked `student_id` list)

## 4. React 18 Screens
Applications Inbox · Decision Dialog · Register Student · Student Directory · Profile · Guardians · Grade Levels & Sections · Enrollment · Promotion Batch · Documents · Clearance · Graduation List · Health (`nurse`) · Discipline (restricted)

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `students:read`, `students:write`, `students:admit`, `students:promote`, `students:sensitive`
- **Emits:** `students.student.enrolled` · `students.student.graduated` (via `DB::afterCommit()`)
- **Listens to:** None required (reads G5 `/external/students/{id}/clearance` during graduation)
- **Rules:** **Child protection (STRICT):** Health and discipline tables are **never** returned on generic endpoints, **never** sent to G5, and excluded from G8 exports unless caller holds `students:sensitive`. Unique `admission_no` per `school_id`.

## 6. Dependencies & Handoffs
Depends on G1 (`school_id`, `user_id`, `academic_year_id`, `term_id`) — Migration `0002`. Provides `student_id`, `grade_level_id`, `section_id`, and guardian links to G3, G5, G6, G7, G8.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0002_stu_*`), student + guardian models, directory & profile
- **Week 2:** Grade levels, sections, capacity checks & assignment
- **Week 3:** Applications intake, decision workflow & admission numbers
- **Week 4:** Enrollments, mid-year transfers, promotion batch & documents
- **Week 5:** Clearance workflow (calls G5 check) & graduation list
- **Week 6:** Restricted health/discipline endpoints, `/external/*` & tests
