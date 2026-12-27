# SmartSchool Ethiopia SMIS

**Wachemo University** — College of Engineering and Technology, Department of Software Engineering  
**Course:** Software Engineering Tools and Practice

**Shared Stack (Three-Tier Architecture):**
- **Presentation Tier (`frontend/`):** React 18 + Vite + **Vanilla CSS** (centralized variables in `src/styles/tokens.css` & shared components in `src/styles/components.css`)
- **Application / API Tier (`backend/`):** Laravel 11 / PHP 8.2+ REST API (`/api/v1/{group}` + isolated `routes/external/`)
- **Data Tier (`MySQL 8.0`):** Relational InnoDB schema with `DECIMAL(12,2)` for all monetary columns

See the single authoritative shared handbook: [`docs/SSE-LARAVEL-v1.3_Shared_Handbook.pdf`](./docs/SSE-LARAVEL-v1.3_Shared_Handbook.pdf) *(earlier v1.2 removed as superseded).*

---

## Eight Development Groups

| Group | Folder | API Prefix | DB Prefix |
| :- | :--- | :--- | :--- |
| 1 | `platform` | `/api/v1/platform` | `plt_` |
| 2 | `students` | `/api/v1/students` | `stu_` |
| 3 | `academics` | `/api/v1/academics` | `acd_` |
| 4 | `hr` | `/api/v1/hr` | `hr_` |
| 5 | `finance` | `/api/v1/finance` | `fin_` |
| 6 | `portals` | `/api/v1/portals` | `ptl_` |
| 7 | `operations` | `/api/v1/operations` | `ops_` |
| 8 | `tech` | `/api/v1/tech` | `tch_` |

## Using the Central CSS (All Groups)
Import the shared CSS **once** in `frontend/src/main.jsx` (already wired):
```css
@import './styles/tokens.css';
@import './styles/base.css';
@import './styles/components.css';
```
Inside any group's component or stylesheet, **call CSS variables** (`var(--color-dark-emerald)`, `var(--color-forest-green)`, `var(--color-pale-mint)`, etc.) and shared classes (`.btn`, `.btn--primary`, `.btn--accent`, `.btn--secondary`, `.btn--danger`, `.card`, `.table`, `.pill`) — never hardcode hex colors.

## Quick Setup
```powershell
# Backend (Laravel 11)
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Frontend (React 18 + Vite)
cd frontend
npm.cmd install
npm.cmd run dev
```

## Collaboration Rules
- Edit **only your group's folder** under `backend/`, `frontend/src/modules/`, and `docs/groups/`.
- Never `UPDATE` or `DELETE` another group's database table directly — prefer REST APIs under `/api/v1/{group}` (or read-only DB access as a temporary fallback).
- Use Git branches: `main` · `fix/audit-remediation` · `group-N/<name>`. See [`docs/07-git-branch-guide.md`](./docs/07-git-branch-guide.md) for step-by-step instructions.
