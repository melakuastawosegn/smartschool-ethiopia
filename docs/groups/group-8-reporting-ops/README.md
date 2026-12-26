# Group 8 — Reporting, Integration, Security & Tech Ops (`SSE-LARAVEL-v1.3`)

> Cross-system reports, PDFs, SMS gateway, audit viewer, backups & monitoring. **20 teacher modules** (12 Core · 8 Optional).

- **API Prefix:** `/api/v1/tech`
- **Database Prefix:** `tch_` (`0008_tch_*` — runs **last**)
- **React Folder:** `frontend/src/modules/tech`
- **Git Branch:** `group-8/tech`

## 1. Reporting & Technical Operations Modules
### Core MVP (12)
1. School-Wide Reporting
2. Custom Report Builder
3. Document and Certificate Generation
4. Data Import and Export
5. SMS Gateway Integration
7. Calendar and Reminder Integration
8. Audit Trail and Activity Logs
9. Data Backup and Recovery
10. Security and Privacy Management
11. System Monitoring and Error Logs
12. Help Desk and Support Tickets
13. Data Retention and Archiving

### Optional (Post-MVP) (8)
6. External Education System Integration *(optional)*
14. AI-Based Student Performance Analysis *(optional)*
15. Intelligent Timetable Generation *(optional)*
16. Plagiarism and Academic Integrity Tools *(optional)*
17. QR-Based Attendance *(optional)*
18. Offline Data Entry and Synchronization *(optional)*
19. Mobile Application *(optional)*
20. Biometric Attendance Integration *(optional)*

## 2. MySQL 8.0 Tables (`0008_tch_*`)
| Table | Key Columns |
| :--- | :--- |
| `tch_saved_reports` · `tch_report_runs` | Saved filters, format (`pdf`\|`csv`), job status & file path |
| `tch_documents` | Generated PDFs: `student_id`, `enrollment_letter`, `transfer_letter`, `report_card`, `transcript`, `certificate`, `receipt` |
| `tch_import_jobs` · `tch_export_jobs` | CSV/Excel validation logs (`students`, `guardians`, `staff`, `subjects`, `marks` [draft], `fee-structures`) |
| `tch_sms_logs` · `tch_integrations` | Delivery logs (`ConsoleSmsProvider` default) & provider configs |
| `tch_calendar_events` | Unified academic events & scheduled reminder jobs |
| `tch_audit_logs` | Cross-system append-only trail (**NO `UPDATE` or `DELETE`!**) |
| `tch_backups` | Nightly `mysqldump` archive metadata, size & SHA-256 manifest |
| `tch_security_policies` · `tch_error_logs` | Privacy consents, retention rules & app error logs |
| `tch_tickets` · `tch_archives` | Help desk support tickets & read-only year archives |

## 3. Laravel REST Endpoints (`/api/v1/tech`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET` | `/reports/kpis` · `/enrollment` · `/attendance` | Core school-wide summary reports |
| `GET` | `/reports/academic` · `/finance` · `/staffing` | Cross-group reports (calls `/external/*`) |
| `POST/GET` | `/reports/builder` · `/saved` · `/{id}/run` | Custom filter builder & exports |
| `POST/GET` | `/documents/generate` · `/documents/{id}` | PDF: 7 standard document types |
| `POST/GET` | `/imports` · `/templates/{entity}` · `/exports` | Validated CSV/Excel jobs (6 entities) |
| `POST/GET` | `/integrations/sms/send` · `/integrations` | SMS gateway (`ConsoleSmsProvider` demo) |
| `GET/POST` | `/calendar` · `/reminders` | School calendar & reminder jobs |
| `GET/POST` | `/audit-logs` | Cross-system append-only trail |
| `GET/POST` | `/backups` · `/{id}/verify` · `/restore` | `mysqldump` backup, checksum & restore |
| `GET/PUT` | `/security/policies` · `/consents` | Privacy & retention settings |
| `GET` | `/ops/health` *(public)* · `/ops/ready` · `/ops/errors` | Liveness, DB readiness & error logs |
| `GET/POST/PATCH` | `/tickets` · `/archives` | Support tickets & read-only archives |

### Exposed Read-Only / Integration `/external/*` Routes
- `POST /api/v1/tech/external/documents/generate` — G2/G3/G5 (centralized PDF generation)
- `POST /api/v1/tech/external/sms/send` — G6 (single SMS provider gateway)
- `GET /api/v1/tech/external/ops/health` — Monitoring (public liveness check)

## 4. React 18 Screens
Reports Hub · Custom Report Builder · Documents · Import/Export · Integrations & SMS Console · Calendar · Audit Trail Viewer · Backups & Restore · Security Policies · Health & Error Logs · Support Tickets · Year Archives

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `reports:read`, `reports:export`, `documents:generate`, `imports:run`, `audit:read`, `backup:run`, `security:manage`, `tickets:manage`, `ops:read`
- **Emits:** `tech.backup.completed` (via `DB::afterCommit()`)
- **Listens to:** **ALL** domain events (writes cross-system append-only `tch_audit_logs`)
- **Rules:** **Audit boundary:** G5 keeps local `fin_audit_logs` inside financial transactions; G8 maintains cross-system `tch_audit_logs` via event listeners and **never** mutates G5 records. **SMS boundary:** G8 owns the gateway provider (`ConsoleSmsProvider` for local demo); G6 owns triggers/templates. AI flags are advisory only. Student exports exclude health/discipline unless `students:sensitive`. No raw biometric fingerprints stored.

## 6. Dependencies & Handoffs
Reads summary `/external/*` routes from G1–G7 — Migration `0008`. Never executes `UPDATE` or `DELETE` on any other group's tables.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0008_tch_*`), `/ops/health` (public) & `/ops/ready`, envelope
- **Week 2:** Event-driven `tch_audit_logs`, support tickets & error logs
- **Week 3:** Enrollment, attendance, staffing & finance summary reports
- **Week 4:** Report builder, 6 CSV import templates & 7 PDF document types
- **Week 5:** SMS `ConsoleSmsProvider` gateway, calendar & reminder integration
- **Week 6:** `mysqldump` backup/verify cron, security policies & year archiving
