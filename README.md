# AllocEdu — Teacher Subject Allocation Management System

AllocEdu is a complete, local-first PHP 8 + MySQL project for academic departments. It manages teacher registrations, subject preferences, administrator approvals, weekly workload limits, class-subject coverage, academic years, notifications, reports, and printable workload summaries.

It is an independent MCA-ready project. No external CDN, cloud service, framework install, or Composer command is required.

## Quick start

1. Install **XAMPP** (PHP 8.1+ and MySQL/MariaDB) or an equivalent local PHP/MySQL server.
2. Copy this folder into `htdocs` (for example, `C:\xampp\htdocs\teacher-subject-allocation`).
3. Start Apache and MySQL from the XAMPP control panel.
4. Import **`database/schema.sql`** through phpMyAdmin or the MySQL command line. **Warning:** the demo import drops and recreates the application tables.
5. Check `config/database.php`. Defaults are host `127.0.0.1`, port `3306`, database `teacher_allocation`, user `root`, and an empty password. Environment variables can override these values.
6. Open **http://localhost/teacher-subject-allocation/public/**.
7. Run `php scripts/check_requirements.php` if anything does not load.

See **INSTALLATION.md** for Windows, Linux/macOS, PHP built-in server, permissions, virtual-host, and troubleshooting instructions.

## Demo accounts

| Role | Email | Password | Notes |
|---|---|---|---|
| Administrator | `admin@allocedu.local` | `Admin@123` | Full academic management |
| Teacher | `teacher@example.com` | `Teacher@123` | CSE teacher with active and pending sample allocations |
| Second teacher | `faculty@example.com` | `Faculty@123` | ECE teacher with a sample active allocation |
| Mathematics teacher | `math@example.com` | `Faculty@123` | Mathematics department demo |
| Pending teacher | `pending@example.com` | `Faculty@123` | Cannot sign in until an administrator activates the account |

The sign-in page has buttons that fill the three main demo accounts. Change these passwords before using the project beyond a demonstration.

## Main workflows

### Teacher

- Register with employee, department, qualification, address, and password details.
- Wait for administrator account approval.
- View a personal dashboard and notification centre.
- Submit a subject/class preference for the current academic year.
- Track pending, active, rejected, and cancelled records.
- Cancel their own pending request before review.
- View and print a signature-ready weekly workload summary.
- Update contact details, upload a private local profile photo, and change password.

### Administrator

- Review dashboards, pending requests, recent activity, and teacher workload.
- Approve/reject requests or cancel active allocations with notes and history.
- Create direct active allocations with the same conflict checks.
- Manage teachers, departments, subjects, classes, and academic years.
- Filter and search allocation registers; export filtered CSV files.
- Review teacher utilization and class-subject coverage gaps.
- Read public contact messages and track follow-up status.
- Maintain institution/support settings and inspect audit activity.

## Allocation rules

A new or activated allocation must pass all applicable rules:

1. Academic year exists and is not completed; teacher requests use the current year.
2. Teacher, subject, and class are active and belong to the **same department**.
3. Teacher account is active and has a positive workload allowance.
4. No duplicate pending/active teacher-class-subject allocation exists for that year.
5. Assigned periods do not exceed the subject's weekly requirement.
6. Teacher workload stays within the configured weekly maximum. Teacher requests account for relevant active and pending work.
7. Class-subject assignments do not exceed required weekly coverage.
8. Approval locks and revalidates the record so later changes cannot silently create a conflict.

InnoDB transactions and `FOR UPDATE` locks protect the check-and-write sequence. Validation errors roll back the allocation, history, and notification writes together.

## Project structure

```text
teacher-subject-allocation/
├── app/
│   ├── Controllers/          # Public, auth, teacher, admin, and resource workflows
│   ├── Core/                 # PDO, auth, helpers, transactional allocation service
│   └── Views/                # Responsive public, teacher, admin, and error pages
├── config/
│   ├── config.php            # Sessions, timezone, debug, and security headers
│   └── database.php          # PDO/MySQL settings and environment overrides
├── database/
│   └── schema.sql            # Complete schema, constraints, and demo data
├── public/
│   ├── index.php             # All application routes
│   ├── media.php             # Owner/admin-authorized avatar delivery
│   └── assets/               # Local CSS, JavaScript, and SVG logo
├── scripts/                  # Requirement and local-server helpers
├── storage/                  # Protected sessions, logs, and private avatars
├── DOCUMENTATION.md          # Architecture, database, security, and testing guide
├── INSTALLATION.md           # Detailed setup and troubleshooting
└── index.php                 # Convenience redirect when placed in htdocs
```

## Technology

- PHP 8.1+ (tested with PHP 8.4)
- MySQL 8+ or MariaDB 10.4+ (tested with MariaDB 11.8)
- PDO with native prepared statements
- HTML5, responsive local CSS, and vanilla JavaScript
- PHP sessions and password hashing
- Browser print/save-PDF support

## Documentation

- **INSTALLATION.md** — setup, demo import, permissions, local server, and common errors.
- **DOCUMENTATION.md** — modules, database tables, security, project structure, and verification results.
- **database/schema.sql** — commented, executable schema and demo seed data.

## Demonstration limits

Notifications and contact messages are stored locally; no real email/SMS is sent. The system validates weekly subject coverage and workload, but it does not create a day/time timetable or connect to an external ERP. Profile photos and sessions remain on the local installation. Always back up data before reimporting the demo schema.
