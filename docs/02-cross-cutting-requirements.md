# 02 — Cross-Cutting Requirements & Team Sign-Off (`SSE-LARAVEL-v1.3`)

Every module across Groups 1–8 must meet these eight requirements:

1. **Security by Design:** Least-privilege RBAC on every route, bcrypt cost-12 password hashing, FormRequest validation, protected Laravel Sanctum tokens, 5-attempt lockout, HMAC SHA-256 webhook verification, and HTTPS in deployment.
2. **Privacy & Child Protection:** Collect only required personal data. Restrict health & discipline (G2) to `students:sensitive`, payslips (G4) to `hr:payroll`, and parent/student portals strictly to linked children. Never store raw biometric fingerprints.
3. **Localization (Ethiopia Context):** Key all UI copy for **English (`en`)**, **Amharic (`am`)**, and **Afaan Oromo (`om`)** via `Accept-Language: en|am|om`. Store ISO dates / UTC timestamps; display in `Africa/Addis_Ababa`. Ethiopian calendar is UI-only.
4. **Low-Bandwidth Usability:** Lightweight Vanilla CSS, paginated lists (`?page=1&limit=20`, max `limit=100`), minimal JSON payloads, optimized media.
5. **Accessibility & Mobile-Friendly UI:** Clear labels, visible focus rings (Forest Green + Pale Mint), responsive mobile drawer navigation, readable contrast, print stylesheets for receipts/reports.
6. **Data Quality & Migration:** Unique business IDs per school, strict validation, duplicate rejection (`409 CONFLICT`), standardized CSV import templates (G8: `students`, `guardians`, `staff`, `subjects`, `marks [draft]`, `fee-structures`), and non-destructive correction workflows.
7. **Testing & Acceptance:** Role-based tests, calculation unit tests, API success/failure tests, backup-restore checks (G8), and the 10 class acceptance tests.
8. **Auditability:** Record *who*, *role*, *when*, *entity*, *before*, and *after* on every sensitive write. Never log passwords, tokens, or secrets.

## This Week's Sign-Off Ask
Each group replies in the shared class channel with:
1. **Lead name** & contact
2. **Git branch name** (`group-N/<module>`, e.g., `group-5/finance`)
3. **Any extra field, role, or `/external/*` endpoint request** for `v1.4`
