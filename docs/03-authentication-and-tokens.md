# 03 — Authentication, Tokens & Unified API Envelope (`SSE-LARAVEL-v1.3`)

**Base URL:** `http://127.0.0.1:8000/api/v1`

## Required Request Headers
```http
Authorization: Bearer <sanctum-token>
X-School-Id: 1
X-Request-Id: c2e19a4f-8b1d-4d62-a2c0
Accept-Language: en|am|om
Accept: application/json
```

## Laravel Sanctum Token Flow (Group 1)
1. **Login:** `POST /api/v1/platform/auth/login` (email/phone + password) → returns Sanctum plaintext Bearer token **once** (hashed in `personal_access_tokens`).
2. **Account Lockout:** 5 consecutive failed logins lock the account for **15 minutes** (`429 RATE_LIMITED`). Passwords hashed with **bcrypt cost 12**.
3. **Current User:** `GET /api/v1/platform/auth/me` returns user profile, `school_id`, `role`, and `permissions[]`.
4. **Session Revocation:** `GET /api/v1/platform/sessions` lists active devices; `DELETE /api/v1/platform/sessions/{id}` revokes one; `POST /auth/logout` revokes the current token.
5. **Local Dev Only:** Optional demo role headers (e.g., `X-Demo-Role`) are permitted **only** when `APP_ENV=local` or `testing` and MUST be disabled in production.

## Unified JSON Response Envelope
```json
{
  "success": true,
  "message": "Invoice issued",
  "data": { "id": 411, "invoice_no": "INV-2026-00411", "total_amount": "25800.00", "currency": "ETB" },
  "meta": { "page": 1, "limit": 20, "total": 1, "requestId": "c2e19a4f-8b1d-4d62-a2c0" },
  "error": null
}
```
Error response:
```json
{
  "success": false,
  "message": "Duplicate payment reference number.",
  "data": null,
  "meta": { "requestId": "c2e19a4f-8b1d-4d62-a2c0" },
  "error": { "code": "CONFLICT", "details": {} }
}
```

## Standard List Query Params
`?page=1&limit=20&sort=-createdAt&q=&from=&to=` (max `limit=100`, soft-deleted rows hidden).

## Standard Error Codes
| HTTP | Code | When |
| :- | :--- | :--- |
| `400` | `BAD_REQUEST` | Malformed JSON |
| `401` | `UNAUTHENTICATED` | Missing/expired Sanctum token or invalid webhook HMAC |
| `403` | `FORBIDDEN` | Role lacks permission (e.g., `school_auditor` write) |
| `404` | `NOT_FOUND` | Unknown ID or wrong `school_id` |
| `409` | `CONFLICT` | Duplicate unique reference/code |
| `422` | `VALIDATION_ERROR` | Field or business-rule error (e.g., >100% budget) |
| `429` | `RATE_LIMITED` | Login lockout or SMS throttling |
| `500` | `INTERNAL_ERROR` | Log internally; hide stack trace |

## Exact Role Strings (14 Roles — `student` & `parent` Split)
`super_admin` · `school_admin` · `principal` · `registrar` · `teacher` · `cashier` · `accountant` · `finance_director` · `school_auditor` · `librarian` · `nurse` · `student` · `parent` · `support_staff`

## Standardized Demo Seed School
- **School:** Wachemo Model Secondary & Preparatory School (Hossana, Ethiopia)
- **Academic Year:** 2026/2027 (2019 E.C., Term 1 & Term 2) · **Currency:** `ETB` · **Timezone:** `Africa/Addis_Ababa`
- **Seed Accounts (password only in local `.env.example`):**
  `admin@school.edu.et`, `principal@school.edu.et`, `registrar@school.edu.et`, `teacher@school.edu.et`, `cashier@school.edu.et`, `accountant@school.edu.et`, `director@school.edu.et`, `auditor@school.edu.et`, `librarian@school.edu.et`, `nurse@school.edu.et`, `student@school.edu.et`, `parent@school.edu.et`, `support@school.edu.et`
