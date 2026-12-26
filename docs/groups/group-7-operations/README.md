# Group 7 — Library, Facilities, Inventory and Ops (`SSE-LARAVEL-v1.3`)

> Physical resources and school services. **10 teacher modules** (8 Core · 2 Optional).

- **API Prefix:** `/api/v1/operations`
- **Database Prefix:** `ops_` (`0007_ops_*` — runs after G1, G2, G4)
- **React Folder:** `frontend/src/modules/operations`
- **Git Branch:** `group-7/operations`

## 1. Library, Facilities, Inventory & Operations Modules
### Core MVP (8)
1. Library Management
2. Inventory and Asset Management
3. Procurement and Supplier Management
4. Classroom and Facility Management
5. Maintenance Management
6. School Transport Management
8. School Event Management
10. Alumni Management

### Optional (Post-MVP) (2)
7. Cafeteria and Meal Management *(optional)*
9. Hostel and Boarding Management *(optional)*

## 2. MySQL 8.0 Tables (`0007_ops_*`)
| Table | Key Columns |
| :--- | :--- |
| `ops_books` · `ops_book_copies` | `id`, `school_id`, `isbn`, `title`, `copy_code` (UQ), `status` (`in`\|`out`\|`lost`) |
| `ops_loans` | `id`, `school_id`, `copy_id` (FK), `borrower_id`, `due_on`, `returned_on`, `fine_amount` `DECIMAL(12,2)` |
| `ops_assets` | `id`, `school_id`, `tag` (UQ/school), `name`, `category`, `assigned_to`, `status` |
| `ops_suppliers` · `ops_purchase_orders` | Vendor info; `po_no` (UQ), `department_id`, `estimated_amount` `DECIMAL(12,2)`, `quotation_url`, `status` |
| `ops_rooms` | `id`, `school_id`, `code` (UQ/school), `room_type`, `capacity` (read by G3 timetable) |
| `ops_maintenance_jobs` | `id`, `school_id`, `room_id`/`asset_id`, `fault`, `estimated_cost` `DECIMAL(12,2)`, `status`, `assignee_id` |
| `ops_vehicles` · `ops_routes` | `plate`, `driver_staff_id`, `stops_json`, `student_ids_json` |
| `ops_events` | `id`, `school_id`, `title`, `starts_at`, `venue`, `participant_ids_json` |
| `ops_alumni` | `id`, `school_id`, `student_id` (FK), `graduated_year`, `phone`, `email` |
| `ops_hostel_rooms` *(opt)* | `id`, `school_id`, `room_code`, `student_id`, `fee_code` |

## 3. Laravel REST Endpoints (`/api/v1/operations`)
| Method | Route | Purpose |
| :--- | :--- | :--- |
| `GET/POST` | `/library/books` | Book catalogue & copy management |
| `POST` | `/library/loans` · `/{id}/return` | Borrow & return workflow |
| `GET` | `/library/overdue` | Overdue loans & calculated fines |
| `GET/POST` | `/assets` · `/{id}/assign` | Inventory tracking & assignment |
| `GET/POST` | `/suppliers` · `/purchase-orders` | Procurement & quotations |
| `GET/POST` | `/rooms` | Classrooms & labs (read by G3) |
| `GET/POST` | `/maintenance` | Repair requests & job tracking |
| `GET/POST` | `/transport/routes` · `/assignments` | Bus routes & student list |
| `GET/POST` | `/events` · `/alumni` | School events & graduate contacts |
| `GET/POST` | `/meals` · `/hostel` *(opt)* | Optional cafeteria & boarding |

### Exposed Read-Only `/external/*` Routes
- `GET /api/v1/operations/external/rooms` — G3 (room capacity & availability for timetables)
- `GET /api/v1/operations/external/transport/assignments` — G5 (active bus riders for transport billing)
- `GET /api/v1/operations/external/purchase-orders/pending` — G5 (approved POs awaiting budget/disbursement)

## 4. React 18 Screens
Book Catalogue · Borrow/Return · Overdue · Assets · Suppliers · Purchase Orders · Rooms · Maintenance · Transport Routes & Vehicles · Events · Alumni · *(optional)* Meals · *(optional)* Hostel

Use only central CSS variables from [`frontend/src/styles/tokens.css`](../../../frontend/src/styles/tokens.css) and shared classes from `components.css` — zero hardcoded hex codes.

## 5. Permissions, Domain Rules & Laravel Events
- **Permissions:** `library:manage`, `assets:manage`, `rooms:manage`, `transport:manage`, `events:write`
- **Emits:** `ops.library.overdue` (via `DB::afterCommit()`)
- **Listens to:** `students.student.graduated` (auto-drafts `ops_alumni` record)
- **Rules:** **Scope boundary:** Group 7 owns operational records (routes, POs, fines, meals, hostel); Group 5 owns **all** invoices, payments, budgets & receipts. Pass unique `po_no` / `source_ref_id` to prevent double billing or double paying.

## 6. Dependencies & Handoffs
Depends on G1 (`school_id`), G2 (students), and G4 (drivers as `staff_id`) — Migration `0007`. Feeds rooms to G3, and transport/PO/fine references to G5.

## 7. Six-Week Sprint Plan
- **Week 1:** Migrations (`0007_ops_*`), rooms (needed by G3) & asset inventory
- **Week 2:** Library catalogue, borrow & return workflow
- **Week 3:** Overdue loan tracking, fines & `ops.library.overdue` event
- **Week 4:** Maintenance jobs, suppliers & purchase orders
- **Week 5:** Transport routes, vehicles & student assignments
- **Week 6:** Events, alumni listener, optional meals/hostel & tests
