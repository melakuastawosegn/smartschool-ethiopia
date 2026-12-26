# 06 — Git Workflow, Definition of Done & Acceptance Tests (`SSE-LARAVEL-v1.3`)

## Git Branch Workflow
- `main` — protected, presentation-ready releases
- `develop` — shared integration branch
- `group-N/<module>` — group branch (e.g., `group-1/platform`, `group-5/finance`)
- `feature/<group>-<topic>` — individual PR branches
- Commit prefixes: `feat:`, `fix:`, `docs:`, `test:`
- Touch **only your group's folders** in each pull request.

## Definition of Done (Every Endpoint)
- Unified JSON envelope (`success`, `message`, `data`, `meta`, `error`)
- Scoped by `school_id` and echoes `X-Request-Id` inside `meta`
- Sanctum auth + role permission declared (`403 FORBIDDEN` otherwise)
- Laravel FormRequest validation (`422 VALIDATION_ERROR`)
- `DECIMAL(12,2)` exact math & `DB::transaction()` on balances
- Soft deletes / append-only audit logs on sensitive writes
- At least 1 success + 1 failure PHPUnit test
- Frontend uses only central `tokens.css` variables & shared classes

## Ten Class Acceptance Tests
1. Five wrong passwords lock the account (`429 RATE_LIMITED`, G1)
2. Teacher cannot open payroll payslips or full audit log (`403 FORBIDDEN`)
3. Parent cannot view another family's invoice or marks (`403 FORBIDDEN`)
4. Unpublished marks never appear on report cards or portals (G3/G6)
5. Student exports exclude health & discipline records (G2/G8)
6. Backup manifest count matches live `stu_students` (G8)
7. Every screen uses only the central `tokens.css` palette
8. Login & one report title exist in English + Amharic/Afaan Oromo
9. Money displays ETB with 2 decimals (`DECIMAL(12,2)`)
10. Sidebar shows only modules permitted for the signed-in role

## Quick Run Commands (MySQL 8.0 Only)
```powershell
# Backend (Laravel 11)
cd backend
composer install
Copy-Item .env.example .env   # Configure DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=smartschool_ethiopia
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
php artisan serve

# Frontend (React 18 + Vite)
cd frontend
npm.cmd install
npm.cmd run dev
npm.cmd run build
```
