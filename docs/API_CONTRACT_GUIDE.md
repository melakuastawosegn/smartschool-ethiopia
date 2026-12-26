# Inter-Group API Contract Guide (`SSE-LARAVEL-v1.3`)

See [`01-api-and-migration-matrix.md`](./01-api-and-migration-matrix.md) for the complete migration order (`0001_plt_*` → `0008_tch_*`) and full `/external/*` route catalog, and [`03-authentication-and-tokens.md`](./03-authentication-and-tokens.md) for the unified JSON envelope, headers, roles, and error codes.

## Rules for All Eight Groups
1. **API First:** Prefer calling another group's RESTful JSON endpoint under `/api/v1/{group}/...` authenticated via Laravel Sanctum Bearer tokens.
2. **Read-Only Fallback:** If a team has not exposed an API endpoint yet, they may grant **read-only** database access to the required tables temporarily.
3. **No Cross-Group Writes:** Never run `UPDATE` or `DELETE` against another group's tables directly.
4. **Money & Dates:** Format monetary values as exact 2-decimal strings matching `DECIMAL(12,2)` (e.g., `"25800.00"`, `currency: "ETB"`), and dates as ISO 8601 (`YYYY-MM-DD`).
5. **External Route Isolation:** Put read-only endpoints shared with other groups inside `backend/routes/external/{group}_external.php` so internal admin routes stay isolated.
6. **No Silent Forks:** Agree on any shared schema, role, or endpoint change together and bump the canonical version (`SSE-LARAVEL-v1.3`).

## When Requesting an API from Another Group
Send three short details:
1. **Which fields** you need
2. **Who** will be logged in when calling the endpoint (role/permission)
3. **One short use case** (e.g., checking student clearance before graduation)
