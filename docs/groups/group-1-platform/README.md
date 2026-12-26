# Group 1 — Core Platform, School Setup and Access (`SSE-LARAVEL-v1.3`)

> Shared foundation for every group. **9 teacher modules** (7 Core · 2 Optional). Owns authentication, roles, school profile, and academic calendar.

- **API Prefix:** `/api/v1/platform`
- **Database Prefix:** `plt_` (`0001_plt_*` — runs **first**)
- **React Folder:** `frontend/src/modules/platform`
- **Git Branch:** `group-1/platform`

## 1. Core Platform Modules
### Core MVP (7)
1. User Authentication and Access Control
2. Dashboard and Analytics
3. School and Branch Management
4. Academic Year and Term Management
5. User and Role Management
6. System Configuration
8. Session and Device Management

### Optional (Post-MVP) (2)
7. Multi-School and Tenant Management *(optional)*
9. Subscription and License Management *(optional)*

## 2. MySQL 8.0 Tables (`0001_plt_*`)
| Table | Key Columns |
| :--- | :--- |
| `plt_schools` | `id`, `name`, `logo_url`, `motto`, `phone`, `email`, `city`, `woreda`, `locale`, `timezone`, `currency` (`ETB`) |
| `plt_campuses` | `id`, `school_id` (FK), `name`, `address`, `is_main`, `deleted_at` |
| `plt_users` | `id`, `school_id` (FK), `email` (UQ), `phone`, `password` (bcrypt), `role`, `first_name`, `last_name`, `locale`, `failed_attempts`, `locked_until`, `status` |
| `plt_roles` | `id`, `school_id`, `key` (UQ), `name`, `permissions_json` |
| `plt_academic_years` | `id`, `school_id` (FK), `name`, `ethiopian_year`, `start_date`, `end_date`, `status`, `is_active` |
| `plt_terms` | `id`, `school_id`, `academic_year_id` (FK), `name`, `start_date`, `end_date`, `is_current` |
| `plt_holidays` | `id`, `school_id` (FK), `holiday_date`, `title`, `calendar` (`ethiopian`\|`gregorian`) |
| `plt_settings` | `id`, `school_id` (FK), `invoice_prefix`, `receipt_prefix`, `date_format`, `grading_defaults_json` |
| `plt_licenses` *(opt)* | `id`, `school_id` (FK), `plan`, `renews_on`, `status` |
| `personal_access_tokens` | Laravel Sanctum hashed API tokens, abilities & expiration |

## 3. Laravel REST Endpoints (`/api/v1/platform`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `POST` | `/auth/login` | Public. Email/phone + password → Sanctum Bearer token |
| `POST` | `/auth/logout` | Revoke current Sanctum token |
| `POST` | `/auth/forgot-password` | Public password reset request |
| `POST` | `/auth/reset-password` | Public password reset confirmation |
| `GET` | `/auth/me` | Authenticated user, `role` & `permissions[]` |
| `GET` | `/sessions` | List active device tokens |
| `DELETE` | `/sessions/{id}` | Revoke a specific device session |
| `GET/POST` | `/users` | List / create school users |
| `GET/PATCH` | `/users/{id}` | Detail / update role or status |
| `GET` | `/roles` | Role & permission matrix |
| `PUT` | `/roles/{id}/permissions` | Replace role permissions |
| `GET/PATCH` | `/school/profile` | Profile, logo, TIN & contact details |
| `GET/POST` | `/campuses` | List / create school branches |
| `GET/POST` | `/academic-years` | List / create academic years |
| `PATCH` | `/academic-years/{id}` | Open / close / promote window |
| `GET/POST` | `/terms` · `/holidays` | Terms & calendar holidays |
| `GET/PUT` | `/settings` | Currency (`ETB`), timezone, locale, prefixes |
| `GET` | `/dashboard` | Role KPI shell (reads G5/G8 summaries) |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/platform/external/school-profile` — All groups (branding, TIN, contacts)
- `GET /api/v1/platform/external/academic-years/current` — All groups (active year & current term)
- `GET /api/v1/platform/external/users/{id}` — All groups (basic actor display name & role)

## 4. React 18 Screens
Login · Forgot/Reset Password · AppShell · Role Dashboard · Users · Roles & Permissions · School Profile · Campuses · Academic Years & Terms · Holidays · Settings · Active Sessions · *(optional)* Tenants & License

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `users:write`, `roles:manage`, `school:manage`, `year:manage`, `sessions:revoke`
- **Emits:** `platform.user.created` (via `DB::afterCommit()`)
- **Listens to:** None required (triggers lockout internally on 5 failed logins)
- **Rules:** Hash passwords with **bcrypt cost 12**. Lock account for **15 minutes** after 5 consecutive failed logins (`429 RATE_LIMITED`). Never expose password hashes or Sanctum plaintext tokens in logs or responses.

## 6. Dependencies & Handoffs
Depends on nothing (Migration `0001`). Provides `school_id`, `user_id`, `academic_year_id`, `term_id`, Sanctum auth, and central `AppShell` + `tokens.css` to Groups 2–8.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0001_plt_*`), Sanctum auth, users, roles, `AppShell`, `tokens.css`
- **Week 2:** School profile, campuses, sessions, `DELETE /sessions/{id}`, 5-attempt lockout
- **Week 3:** Academic years, terms, holidays, localization & system settings
- **Week 4:** Role KPI dashboard shell, `/external/*` routes, shared seed accounts
- **Week 5:** Multi-school scoping polish & optional Tenant/License screens
- **Week 6:** Feature tests (login, lockout, RBAC), docs & integration freeze
