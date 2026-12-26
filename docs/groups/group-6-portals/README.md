# Group 6 — Portals, Communication and Learning (`SSE-LARAVEL-v1.3`)

> Self-service for parents, students, and teachers. **10 teacher modules** (9 Core · 1 Optional). Owns notification triggers & templates.

- **API Prefix:** `/api/v1/portals`
- **Database Prefix:** `ptl_` (`0006_ptl_*` — runs after G1, G2, G3, G5)
- **React Folder:** `frontend/src/modules/portals`
- **Git Branch:** `group-6/portals`

## 1. Portals, Communication & Learning Modules
### Core MVP (9)
1. Parent Portal
2. Student Portal
3. Teacher Portal
4. Announcements and Notices
5. SMS and Email Notifications
6. Messaging and Communication
7. Complaints and Feedback
8. Meetings and Parent Conferences
10. School Survey and Evaluation

### Optional (Post-MVP) (1)
9. E-Learning and Virtual Classroom *(optional)*

## 2. MySQL 8.0 Tables (`0006_ptl_*`)
| Table | Key Columns |
| :--- | :--- |
| `ptl_announcements` | `id`, `school_id`, `title`, `body`, `audience_json`, `category` (`general`\|`important`\|`feature`\|`promotion`), `published_at`, `is_urgent` |
| `ptl_messages` | `id`, `school_id`, `thread_id`, `from_user_id`, `to_user_ids_json`, `body`, `restricted_roles_json` |
| `ptl_notifications` | `id`, `school_id`, `channel` (`sms`\|`email`\|`inapp`), `recipient`, `template_key`, `language`, `status`, `provider_ref` |
| `ptl_complaints` | `id`, `school_id`, `from_user_id`, `category`, `body`, `status`, `assignee_id` |
| `ptl_meetings` | `id`, `school_id`, `title`, `starts_at`, `invitee_ids_json`, `outcome` |
| `ptl_surveys` | `id`, `school_id`, `title`, `questions_json`, `responses_json` |
| `ptl_learning_resources` *(opt)* | `id`, `school_id`, `section_id`, `title`, `url` |

## 3. Laravel REST Endpoints (`/api/v1/portals`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET` | `/parent/overview` | Linked children summary snapshot |
| `GET` | `/parent/students/{id}/results` | Published marks only (calls G3) |
| `GET` | `/parent/students/{id}/fees` | Fee statement (calls G5 `/external`) |
| `GET` | `/student/overview` | Schedule, homework & published results |
| `GET` | `/teacher/overview` | Assigned classes & pending marks |
| `GET/POST` | `/announcements` | School notices & announcements |
| `POST` | `/notifications/sms` · `/email` | Build template → send via G8 SMS gateway |
| `GET/POST` | `/messages` | Controlled parent-teacher threads |
| `GET/POST/PATCH` | `/complaints` | Submit, assign & resolve feedback |
| `GET/POST` | `/meetings` | Schedule parent-teacher conferences |
| `GET/POST` | `/surveys` · `/{id}/responses` | Structured school surveys |
| `GET/POST` | `/learning` *(opt)* | Optional e-learning materials |

### Exposed Read-Only / Integration `/external/*` Routes
- `POST /api/v1/portals/external/notifications/dispatch` — G2/G3/G5 (trigger templated fee/exam/attendance alerts)
- `GET /api/v1/portals/external/announcements/active` — G1 dashboard (latest school notices)

## 4. React 18 Screens
Parent Home (linked children) · Child Results · Child Fees · Student Home · Teacher Home · Announcements · Notifications Queue · Inbox · Complaints · Meetings · Surveys · *(optional)* E-Learning

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `portal:parent`, `portal:student`, `portal:teacher`, `announce:write`, `message:write`
- **Emits:** `portals.announcement.published` (via `DB::afterCommit()`)
- **Listens to:** `academics.marks.published` · `finance.invoice.issued` · `finance.payment.received` · `ops.library.overdue`
- **Rules:** **SMS boundary:** Group 6 owns notification triggers, templates (`en`/`am`/`om`), and `ptl_notifications` history; Group 8 owns the SMS gateway provider (`POST /api/v1/tech/integrations/sms/send`). `parent` tokens must **only** read linked `student_id`s; `student` tokens read **only** their own data.

## 6. Dependencies & Handoffs
Depends on G1 (auth), G2 (guardian links), G3 (published marks — **never** draft), G5 (statements/receipts), and G8 (SMS gateway) — Migration `0006`.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0006_ptl_*`), announcements CRUD & role home shells
- **Week 2:** Parent portal overview using G2 guardian links
- **Week 3:** Student & teacher overview screens (calls G3/G5)
- **Week 4:** Controlled messaging & complaints resolution queue
- **Week 5:** Meetings, notification templates → G8 SMS gateway hook
- **Week 6:** Surveys, optional e-learning, `/external/*` & RBAC tests
