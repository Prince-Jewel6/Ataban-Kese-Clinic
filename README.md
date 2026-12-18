# Clinic Management System

A web-based outpatient Clinic Management System built for the **Clinic Management System –
Project Proposal and Software Requirements Specification (SRS)**. It covers the full first
release: staff accounts and roles, doctors and availability, clinic services and fees,
patients, appointments, check-in, consultations, prescriptions, billing, payments, receipts,
reports, dashboards, audit logs, email notifications and appointment reminders — with a responsive
Bootstrap 5 interface.

## Technology stack
- **Frontend:** HTML5, CSS3, vanilla JavaScript, Bootstrap 5 and Bootstrap Icons (bundled locally in `public/assets/vendor/`)
- **Backend:** PHP 8.0+ with PDO prepared statements (no framework required)
- **Database:** MySQL 5.7+ / MariaDB 10.2+ (tested on the locally installed MySQL/MariaDB server)
- **Local server:** XAMPP (Apache + MySQL) or PHP's built-in web server
- **Database administration:** phpMyAdmin
- **Version control:** Git

## Features (mapped to the SRS)
| Area | Requirement IDs | What is implemented |
|---|---|---|
| Authentication & roles | FR1, FR2 | Secure staff login/logout, bcrypt password hashing, session regeneration, CSRF tokens on every POST, server-side role checks on every route. Roles: Administrator, Receptionist, Doctor, Cashier. |
| Staff & roles | FR5, AT9 | Admin-only staff directory, create/edit accounts, assign multiple roles, activate/deactivate accounts (history preserved). Guards against self-deactivation and removing the last active administrator. |
| Doctors & services | FR6 | Admin maintains doctor profiles (specialization, consultation fee, availability status), weekly availability windows with overlap detection, and the service/fee catalogue (active/inactive). |
| Patients | FR3, FR4, AT1, AT2 | Registration with auto-generated unique patient number (`PAT-YYYY-NNNN`), demographics, contact and emergency contact. Search by patient number, name or phone. Profile shows appointments, bills and (for doctors) clinical history. |
| Appointments | FR7–FR10, FR20, AT3, AT4 | Server-generated 30-minute slots from doctor availability, booking with row-locked overlap prevention, reschedule (with reason), cancel (with reason), check-in on the appointment day, completed / no-show status. |
| Clinical | FR11–FR14, AT5, AT6 | Doctors see only their own schedule, consultations and prescriptions. Consultation notes (symptoms, observations, diagnosis, treatment plan), prescriptions with medicine items, and full patient clinical history. Reception/admin cannot open clinical notes. |
| Billing & payments | FR15–FR17, AT7 | Server-calculated bill totals (subtotal, discount, total), partial and full payments, overpayment prevention, cash/mobile money/bank transfer/card methods with reference rules, printable receipts. |
| Dashboards & reports | FR18 | Role-specific dashboards plus an admin reports page with date, doctor and service filters (visits, statuses, revenue, outstanding balances, top services). |
| Audit logs | FR19 | Immutable audit trail of logins, staff changes, patient changes, appointments, consultations, prescriptions, bills and payments, with filterable admin viewer. |
| Email notifications & reminders | FR20 (reminders), SRS enhancement | Automatic emails for appointment booking, rescheduling, cancellation, payment receipts and day-before appointment reminders. Emails never include clinical notes. A `log` driver (default) captures every message offline in `storage/logs/mail.log`; an `smtp` driver delivers through Mailtrap or any SMTP server. Admin-only **Email & Reminders** outbox with previews, filters, test email, retry and a "send tomorrow's reminders now" button, plus a CLI reminder worker. |

## Setup (XAMPP)
1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy this project folder into `C:\xampp\htdocs\clinic_management_system` (or keep it wherever you like for the built-in PHP server).
3. Configure the database connection in `config/config.php` (copy from `config/config.example.php` if needed):
   ```php
   'database' => [
       'host' => '127.0.0.1',
       'name' => 'clinic_management_system',
       'username' => 'root',
       'password' => 'your-mysql-password',
       'charset' => 'utf8',
   ],
   ```
4. Create the tables by importing `database/schema.sql` in phpMyAdmin (or run `mysql -u root -p < database/schema.sql`). **Importing resets all application tables.**
5. Load the fictional demo data (roles, staff, doctors, availability, services, patients, appointments, consultations, prescriptions, bills and payments):
   ```
   C:\xampp\php\php.exe database\seed.php
   ```
   The seed script removes existing rows in the application tables before inserting demo data, so only run it on a development/demo database.
6. Open `http://localhost/clinic_management_system/public/` (or `http://localhost/clinic_management_system/`, which redirects to `public/`).

### Running with PHP's built-in server (no Apache needed)
```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```
Then open `http://127.0.0.1:8000/?page=login`.

## Email notifications and appointment reminders
Emails are rendered from templates in `resources/views/emails/`, stored in the `notifications`
outbox table and then delivered by the configured mail driver. Delivery problems are recorded on
the outbox row and never block booking, rescheduling, cancellation or payment flows.

### Mail drivers (`config/config.php` → `services.mail`)
| Driver | Behaviour |
|---|---|
| `log` (default) | No external email is sent. The full rendered message is appended to `storage/logs/mail.log` and the outbox row is marked `sent`. Works offline for demonstrations. |
| `smtp` | Delivers through an SMTP server (Mailtrap sandbox by default: `sandbox.smtp.mailtrap.io`, port `2525`, encryption `tls`). Built into the application with PHP streams — no Composer or PHPMailer needed. Supports STARTTLS (`tls`), implicit SSL (`ssl`) and unencrypted (`none`), with `AUTH PLAIN`/`AUTH LOGIN`. |

To send to a Mailtrap sandbox inbox, set the driver and credentials from your Mailtrap SMTP settings:
```php
'services' => [
    'mail' => [
        'driver' => 'smtp',
        'host' => 'sandbox.smtp.mailtrap.io',
        'port' => 2525,
        'username' => 'your-mailtrap-username',
        'password' => 'your-mailtrap-password',
        'encryption' => 'tls', // tls (STARTTLS) | ssl | none
        // ... from_email, from_name, reply_to, toggles and log_file stay unchanged
    ],
],
```
Keep real SMTP credentials only in `config/config.php` (never in `config.example.php` or version
control). Set `send_appointment_emails` or `send_payment_emails` to `false` to switch a category off,
and fill in the `clinic` contact block that appears in every patient email.

### Events
| Event | Trigger | Recipient |
|---|---|---|
| Appointment booked | Receptionist books an appointment | Patient email on file |
| Appointment rescheduled | Receptionist reschedules (shows previous and new slot and the reason) | Patient email on file |
| Appointment cancelled | Receptionist cancels (shows the reason) | Patient email on file |
| Payment received | Cashier records a payment (receipt number, amount paid, paid to date, outstanding balance) | Patient email on file |
| Appointment reminder | Day before the appointment (CLI worker or admin button) | Patient email on file |
| Test email | Admin "Send test email" form on the outbox page | Any address the admin enters |

- Patients without a valid email address do not block any workflow: a `skipped` row with the reason
  is written to the outbox instead.
- Failed sends are recorded as `failed` rows with the error message and can be retried from the
  outbox page after the underlying problem is fixed.
- Reminders are deduplicated per appointment and appointment date (`dedupe_key`), so re-running the
  worker or clicking the button again is safe.
- Emails contain appointment/payment facts and clinic contact details only — never clinical notes,
  diagnoses or prescriptions.

### Admin outbox: **Email & Reminders** (`?page=notifications`)
Sign in as `admin@clinic.local` and open **Email & Reminders** in the sidebar. The page shows mail
driver status, a test-email form, a preview of tomorrow's scheduled reminders, status tabs
(queued / sent / failed / skipped) and filters (event, search, date range). Open any message to see
its sandboxed HTML preview, plain-text version, error (if any) and links to the related patient,
appointment or payment. Failed rows have a **Retry** button.

### Sending reminders
- **From the admin page:** click **Send tomorrow's reminders now**. It sends reminders for
  tomorrow's scheduled appointments and reports sent / failed / skipped / already reminded. The
  button is disabled once every appointment for tomorrow has a reminder recorded.
- **From the command line:**
  ```
  C:\xampp\php\php.exe database\send_reminders.php
  C:\xampp\php\php.exe database\send_reminders.php --dry-run
  C:\xampp\php\php.exe database\send_reminders.php --date=2026-12-18
  C:\xampp\php\php.exe database\send_reminders.php --help
  ```
  The default target date is tomorrow. `--dry-run` only reports what would be sent.
- **Daily automation (Windows Task Scheduler):** create a Basic Task that runs daily (for example
  at 08:00) with program `C:\xampp\php\php.exe` and arguments
  `C:\xampp\htdocs\clinic_management_system\database\send_reminders.php`, starting in
  `C:\xampp\htdocs\clinic_management_system`. Or from an elevated command prompt:
  ```
  schtasks /Create /SC DAILY /ST 08:00 /TN "Clinic Appointment Reminders" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\clinic_management_system\database\send_reminders.php"
  ```
- **Linux/cron equivalent:** `0 8 * * * php /path/to/clinic_management_system/database/send_reminders.php`

### Upgrading an existing database
If the `notifications` table is missing, import `database/migrations/2026_12_17_notifications.sql`
in phpMyAdmin (or run it with PDO), or re-import `database/schema.sql` and re-seed. The reminder
script and outbox page also work after a fresh `database/schema.sql` import.

## Demo accounts
All demo accounts use the password **`Clinic@123`**.

| Role | Email | Name |
|---|---|---|
| Administrator | `admin@clinic.local` | Ama Owusu |
| Receptionist | `reception@clinic.local` | Efua Boateng |
| Doctor | `dr.mensah@clinic.local` | Dr. Kwame Mensah (General Practice) |
| Doctor | `dr.asante@clinic.local` | Dr. Akosua Asante (Paediatrics) |
| Cashier | `cashier@clinic.local` | Yaw Darko |

An inactive account (`former.staff@clinic.local`) is also seeded to demonstrate that
deactivated staff cannot sign in and that their history is preserved. The demo credential
box on the login page is controlled by `app.show_demo_credentials` in `config/config.php`
(set it to `false` before a real deployment).

## Project structure
```
app/
  Controllers/   Route handlers (auth, dashboard, staff, doctor, service, patient,
                 appointment, consultation, prescription, billing, report, audit, notification)
  Database/      PDO connection factory
  Helpers/       Security (session, CSRF, RBAC helpers), View renderer, global functions
  Middleware/    AuthMiddleware (forces login and role checks)
  Models/        PDO data-access classes (prepared statements only)
  Services/      Business logic (Auth, Staff, Patient, Appointment, Clinical, Billing, Audit,
                 Notification, Reminder, Mailer, LogMailer, SmtpMailer, MailerFactory)
config/          Application, database and mail configuration (config.php is git-ignored)
database/        schema.sql (full schema), seed.php (fictional demo data),
                 send_reminders.php (CLI reminder worker) and migrations/
docs/            Project brief, requirements baseline, database design, setup guide, roadmap
public/          Web root: index.php front controller and local CSS/JS/vendor assets
resources/views/ PHP templates (layouts, auth, dashboard, staff, doctors, services, patients,
                 appointments, consultations, prescriptions, bills, reports, audit, notifications,
                 emails, errors)
routes/web.php   Route table (page => method, controller action, allowed roles)
storage/         Logs (app.log, mail.log, PHP error log) and receipts; must be writable
tests/manual/    Manual acceptance test checklist with expected results
```

## Routing and request flow
- Every request enters through `public/index.php` as `?page=<route>` (for example
  `?page=appointment-view&id=12`).
- Unknown pages return **404**; unsupported HTTP methods return **405**.
- Unauthenticated users are redirected to the login page.
- Role checks happen on the server before the controller runs; controllers additionally enforce
  record-level rules (for example, a doctor may only open or edit their own appointments,
  consultations and prescriptions).
- Every POST request must carry a valid CSRF token; invalid or missing tokens return **400**.
- Unhandled exceptions are logged to `storage/logs/app.log` and a generic error page is shown
  (technical details are only shown when `app.debug` is `true`).

## Security highlights
- Passwords are stored with `password_hash()` (bcrypt) and verified with `password_verify()`.
- All database access uses PDO prepared statements; no string interpolation of user input.
- Output is escaped through the `e()` helper (`htmlspecialchars` with `ENT_QUOTES`).
- Sessions use `HttpOnly`, `SameSite=Lax` cookies, strict mode and ID regeneration on login/logout.
- Login failures show a generic message and are timing-resistant; deactivated accounts cannot log in.
- Booking and rescheduling lock the doctor/appointment row (`SELECT ... FOR UPDATE`) and re-validate
  slot availability inside the transaction, so overlapping appointments cannot be created.
- Payments lock the bill row (`SELECT ... FOR UPDATE`), recompute the balance and reject overpayments.
- No public staff registration exists; only administrators can create accounts.
- Deactivation never deletes records. Bills, payments, audit logs and appointments keep their history.
- `.htaccess` rules block web access to everything outside `public/` when hosted under Apache.
- Keep `config/config.php` out of version control and set `app.debug` to `false` outside local use.
- SMTP credentials live only in `config/config.php`; they are never written to the outbox, audit
  log, `mail.log` or error messages.
- Patient emails are delivered through a plain-text + HTML multipart message using base64 transfer
  encoding, and the outbox preview renders message HTML in a sandboxed `iframe` (`srcdoc`, no
  scripts). Email content is treated as untrusted and never includes clinical details.
- Outbox, preview, test-email, retry and reminder actions are administrator-only; the reminder CLI
  refuses to run through a web server.

## Testing
- `tests/manual/ACCEPTANCE_TESTS.md` maps step-by-step checks to the SRS acceptance tests
  AT1–AT10 and functional requirements FR1–FR20.
- Before demonstrating, run `php database/seed.php` so the dashboards, reports and lists show
  fresh, realistic data around the current date.

## Database backup
Use phpMyAdmin → select `clinic_management_system` → Export → SQL, or run `mysqldump`.
Never use real patient data in demonstrations or commit database exports containing personal data.

## Out of scope for this release
Patient mobile app/portal, telemedicine, insurance claims, full laboratory management, pharmacy
stock/dispensing, automated diagnosis, national health exchange integration, online payment
gateway/sandbox and SMS/WhatsApp notifications.
