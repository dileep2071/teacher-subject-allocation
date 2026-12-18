# AllocEdu Technical Documentation

## 1. System overview

AllocEdu is a role-based academic allocation system with three interface areas:

- **Public:** home, about, department directory, contact, login, and teacher registration.
- **Teacher:** dashboard, allocations, preference requests, request tracking, workload printing, notifications, and profile/security.
- **Administrator:** dashboard, allocation review/direct assignment, teachers, subjects, classes, departments, academic years, messages, reports, CSV export, and settings.

The application uses a query-route front controller (`public/index.php?r=...`) so it works on a basic local PHP server without framework installation or URL-rewrite configuration.

## 2. Module guide

| Module | Main behavior |
|---|---|
| Authentication | Password verification, active/pending/blocked states, role checks, session regeneration, logout, five-failure/15-minute login throttling |
| Teacher registration | Validated employee/department/profile details; pending account and administrator notification |
| Allocation requests | Session-bound teacher ID, current-year restriction, department options, reason, weekly periods, duplicate/workload/coverage checks |
| Allocation review | Locked pending record, approve/reject/cancel actions, administrator note, history, teacher notification, approval-time revalidation |
| Direct assignment | Administrator-selected teacher/subject/class/year; immediate active status only after all checks pass |
| Workload | Active periods, configured maximum, remaining capacity, utilization, printable signature summary |
| Coverage reporting | Required versus assigned periods for every active class/subject combination in scope |
| Academic resources | Create/edit teachers, departments, subjects, classes, and years; unsafe changes with open allocations are blocked |
| Notifications | Local allocation/account/registration messages with unread state and mark-all-read |
| Contact inbox | Validated public messages, escaped output, read/replied tracking |
| Reports | Filters, workload and coverage tables, audit activity, print CSS, formula-safe CSV export |
| Profile | Contact details, private local avatar, MIME/size checks, current-password verification |

## 3. Database design

The executable schema is `database/schema.sql`. It uses InnoDB, `utf8mb4`, foreign keys, indexes, and timestamp fields.

| Table | Purpose |
|---|---|
| `departments` | Academic department identity and unique code |
| `academic_years` | Year name, date range, and current-year flag |
| `users` | Administrator/teacher accounts, department, qualification, workload maximum, address, avatar, and account state |
| `subjects` | Department subject, unique code, theory/lab type, required weekly periods, credits, active state |
| `classes` | Department class/section, program, year level, strength, active state |
| `allocations` | Reference, year, teacher, subject, class, periods, status, notes, creator/reviewer, and review timestamp |
| `allocation_history` | Append-only status events with note, actor, and timestamp |
| `notifications` | Local user messages and read state |
| `contact_messages` | Public coordinator queries and follow-up state |
| `activity_logs` | Authentication, allocation, resource, report, and settings audit events |
| `settings` | Institution identity and local support configuration |

Allocation statuses are `pending`, `active`, `rejected`, and `cancelled`. Teacher account statuses are `pending`, `active`, and `blocked`.

### Integrity decisions

- Foreign keys prevent orphaned academic records; historical records are not casually deleted.
- Unique email, employee ID, subject code, department code, class/department name, year name, and allocation reference constraints support application validation.
- Resource edits that would invalidate open allocations are rejected.
- Workload-limit reductions cannot go below existing open yearly assignments.
- Subject period reductions cannot go below open class coverage.
- Exactly one current year is maintained through transactional application updates.

## 4. Application architecture

```text
Browser
   │  same-origin HTML/form/AJAX requests
   ▼
public/index.php  ── route dispatch ──► Controllers
   │                                      │
   │                                      ▼
   │                              AllocationService
   │                              (transactions + rules)
   │                                      │
   ▼                                      ▼
Views / JSON / CSV / media ◄──────── PDO MySQL ──► teacher_allocation
```

- `Database.php`: shared PDO connection, native prepares, fetch/insert helpers.
- `Auth.php`: session user lookup, account state, login/logout, and role gates.
- `AllocationService.php`: transaction boundary and authoritative allocation rules.
- `helpers.php`: escaping, URLs, CSRF, flash/JSON responses, notifications, history, uploads, and formatting.
- `ResourceController.php`: academic resource and account management.
- `AdminController.php` / `AllocationController.php`: role-specific use cases.
- `Views`: server-rendered HTML with escaped output and reusable layout/table partials.
- `public/assets/js/app.js`: mobile navigation, demo fill, dependent options, confirmations, print actions, and same-origin polling.

## 5. Security controls

- PDO prepared statements for variable SQL values; dynamic sort/filter values are allowlisted.
- `password_hash()` / `password_verify()`; no plaintext passwords in application code or docs beyond intentionally public demo credentials.
- Session ID regeneration at login and password change; HttpOnly and SameSite=Lax cookies; Secure cookie when HTTPS is detected.
- Server-side administrator/teacher role checks and teacher record-ownership checks.
- Teacher ID for requests comes from the authenticated session, not a posted hidden field.
- CSRF tokens on every state-changing POST, including logout and AJAX-capable workflows.
- Output escaping with `htmlspecialchars`; stored contact messages are escaped in the admin inbox.
- CSP, `X-Content-Type-Options`, `X-Frame-Options`, and same-origin referrer policy.
- Private avatar delivery through `media.php`; owner or administrator only, basename/realpath/MIME/filename checks.
- Avatar limit 2 MB, server-side MIME detection, random filename, and protected storage.
- Login throttling and generic incorrect-credential feedback.
- Transactions with row locks for allocation check/write and approval revalidation.
- CSV cells beginning with formula-trigger characters are prefixed to reduce spreadsheet formula injection.
- Debug mode is off by default; errors are written to protected local storage.

No system is risk-free. Change demo credentials, use HTTPS and a least-privilege database account outside localhost, keep PHP/MySQL patched, and back up data.

## 6. Local assets and AJAX

CSS, JavaScript, logo, and system fonts are local. The application makes no CDN requests. Admin dashboard statistics poll `admin-live-api` every 20 seconds while visible. Allocation details poll `allocation-status-api` every 15 seconds. Both use same-origin credentials, `Accept: application/json`, and `Cache-Control: no-store`; failures produce a non-blocking status message.

## 7. Print and export

Teacher workload and administrator reports include print-specific CSS. Browser **Print / Save PDF** hides navigation and filters, reveals a document header, and preserves signatures/tables. CSV export respects academic year, department, and status filters and downloads locally.

## 8. Verification record

Verification performed on **2026-12-18** against the exact source and schema:

- Native PHP lint: **51 PHP files passed**.
- JavaScript syntax check: passed.
- Schema import: **11 tables** created with constraints and demo records.
- Requirement checker: PHP 8.4.29, PDO MySQL, fileinfo, sessions, writable storage, database, and schema all passed.
- HTTP/integration suite: **1,762 assertions passed**, covering public pages, login/roles, registration/approval, requests, ownership, approvals/rejections/cancellations, duplicate/workload/coverage rejection, approval-time revalidation, resource safeguards, academic years, private uploads, password changes, contact/XSS escaping, reports, CSV, settings, CSRF, and rate limiting.
- Multi-worker concurrency suite: **3 conflict scenarios passed** using six PHP workers and independent admin sessions. Simultaneous duplicate, class-subject coverage, and teacher workload attempts committed only valid writes; every losing request rolled back without partial history or notifications.
- Chromium suite: **49 checks passed**, covering desktop/mobile rendering, exact 390 px mobile viewport, sidebar/table containment, menu accessibility, form dependencies, create/cancel workflows, timed 20-second admin and 15-second teacher AJAX polls, and print/PDF generation.
- Browser console/page errors and failed requests: none.
- PHP error log after final runtime suites: empty.
- Final ZIP integrity and extracted-copy comparison are performed before delivery.

The temporary PHP/MariaDB/Chromium test runtime and test artifacts are not included in the student source ZIP.

## 9. Demonstration boundaries

This is an academic allocation management system, not a full day/time timetable generator. It does not send real email/SMS, make payments, or synchronize with an external institutional ERP. Demo data is intentionally fictional and local.
