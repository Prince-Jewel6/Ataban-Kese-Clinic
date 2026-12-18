# Manual Acceptance Test Checklist

Run these checks against a freshly seeded database:

```
C:\xampp\php\php.exe database\seed.php
```

Open the application at `http://localhost/clinic_management_system/public/` (or
`http://127.0.0.1:8000/` when using PHP's built-in server). All demo accounts use the
password `Clinic@123`.

Legend: **AT** = SRS acceptance test, **FR** = functional requirement, **NFR** = non-functional requirement.

## A. Authentication and access control

| # | Test | Steps | Expected result |
|---|---|---|---|
| A1 (FR1, NFR1) | Valid login | Sign in as `admin@clinic.local` / `Clinic@123`. | Redirected to the Administrator dashboard; session cookie is `HttpOnly`. Password in `users.password_hash` is a bcrypt hash, never plain text. |
| A2 (FR1) | Invalid password | Sign in with a valid email and a wrong password. | Login page redisplays with "Email or password is incorrect, or the account is unavailable." No session is created. |
| A3 (FR1) | Logout | Click the logout icon in the top bar. | Redirected to the login page; pressing Back and opening `?page=dashboard` redirects back to login. |
| A4 (FR2, AT8) | Role restriction | Sign in as `cashier@clinic.local`, then open `?page=consultations` and `?page=consultation-view&id=1` directly. | HTTP 403 "Access denied" page. The Cashier sidebar shows only Dashboard and Bills & Payments. |
| A5 (FR2, AT8) | Reception cannot see clinical notes | Sign in as `reception@clinic.local`, open a patient profile. | Profile shows appointments and billing only; consultations and prescriptions are not rendered. Direct URL `?page=consultation-view&id=1` returns 403. |
| A6 (FR2, BR10) | Doctor record-level restriction | Sign in as `dr.mensah@clinic.local`, then open a consultation belonging to Dr. Asante (`?page=consultation-view&id=2`). | HTTP 403 "You can only view ...". The appointment list shows only Dr. Mensah's appointments. |
| A7 (BR9) | No public registration | While logged out, browse to `?page=staff-form`. | Redirected to login. No staff self-registration page exists. |
| A8 (FR1) | Inactive account blocked | Sign in as `former.staff@clinic.local` / `Clinic@123`. | Login rejected with the generic error message. |

## B. Patients

| # | Test | Steps | Expected result |
|---|---|---|---|
| B1 (AT1, FR3) | Register patient | As Receptionist, open **Patients → Register patient**, enter valid details (full name, date of birth, sex, phone) and save. | Patient saved; profile opens with a unique number matching `PAT-YYYY-NNNN` and a success message. |
| B2 (AT10, NFR6) | Invalid patient data | Submit the form with a one-character name, future date of birth, missing phone and invalid email. | HTTP 422; the form redisplays with field-specific error messages and nothing is saved. |
| B3 (AT2, FR4) | Search patients | In **Patients**, search by the new patient number, then by part of the name, then by phone number. | The correct patient row appears in each search. |
| B4 (FR3) | Unique numbers | Register a second patient. | The second patient receives a different patient number. |
| B5 | Patient history | As Doctor, open the patient profile; as Receptionist, open the same profile. | Doctor sees clinical history (consultations and prescriptions); Receptionist does not. |

## C. Appointments

| # | Test | Steps | Expected result |
|---|---|---|---|
| C1 (FR7, AT3) | Book an available slot | As Receptionist, open **Book appointment**, choose patient, doctor and a future weekday, click **Show available slots**, select a slot and confirm. | Appointment saved with status **Scheduled**; view page shows date, 30-minute time range and doctor. |
| C2 (FR7) | Slots follow availability | Choose a doctor and a date with no configured availability (e.g. a Sunday). | Message "There are no available slots..." is shown; confirmation form is not offered. |
| C3 (AT4, FR8, BR2) | Overlapping appointment blocked | Try to book the same doctor, date and slot for another patient (reload the booking form to view slots, or submit the same slot). | HTTP 422 with "That time slot is no longer available...". No second appointment is created. |
| C4 (FR8) | Different doctor, same time | Book the same date/time with the other doctor. | Booking succeeds. |
| C5 (AT10) | Invalid booking | Submit an off-grid time (e.g. `09:10`), a past date, or an inactive patient. | Rejected with validation errors; no appointment created. |
| C6 (FR9) | Reschedule with conflict and reason | Open a scheduled appointment → **Reschedule**. First choose a slot already taken by the same doctor, then a free slot with reason left blank, then a free slot with a reason. | Occupied slot rejected ("not available for rescheduling"); missing reason rejected; valid reschedule succeeds, status returns to Scheduled, reason is stored and the old slot becomes available again. |
| C7 (FR9) | Cancel with reason | Open a scheduled appointment, enter a cancellation reason and confirm. | Status becomes **Cancelled** and the reason is shown. Cancelling twice or without a reason is refused. |
| C8 (FR10) | Check-in rules | On today's schedule, click **Check in** for a scheduled appointment. Then try to check in a future appointment. | Today's appointment becomes **Checked in** with a timestamp; future appointment shows "Patients can only be checked in on the day of their appointment." |
| C9 (FR10, FR20) | Completed / no-show | As the assigned Doctor (or Receptionist), mark an appointment **Completed**; mark another **No-show**. | Status updates and is recorded in the audit log. A Doctor cannot change another doctor's appointment. |

## D. Clinical records

| # | Test | Steps | Expected result |
|---|---|---|---|
| D1 (AT5, FR12) | Save consultation | As `dr.mensah@clinic.local`, open a checked-in appointment for today and choose **Start consultation**. Enter symptoms, observations, diagnosis and treatment plan, save (optionally continue to prescription). | Consultation saved and linked to the patient, appointment and doctor. Editing updates it; a second consultation for the same appointment is refused with "already exists". |
| D2 (AT10) | Consultation validation | Submit with a missing or one-character diagnosis. | HTTP 422 with "Diagnosis is required"; nothing saved. |
| D3 (AT6, FR13) | Create prescription | From the consultation, click **Add prescription**. Add two medicines with dosage, frequency, duration and instructions and save. | Prescription and both items are saved and linked to the consultation, patient and doctor; the view page lists them. |
| D4 (AT10) | Prescription validation | Submit with no medicine rows, or a row with an empty medicine name. | HTTP 422 with a clear message; nothing saved. |
| D5 (FR14) | History | Open the patient's profile as the doctor. | Previous consultations and prescriptions are listed under clinical history. |

## E. Billing, payments and receipts

| # | Test | Steps | Expected result |
|---|---|---|---|
| E1 (FR15) | Generate bill | As Receptionist, open **Bills & Payments → Generate bill**, choose an active patient, add two or more service lines, set quantity and a discount, submit. | Bill saved; subtotal, discount and total are recalculated on the server and status is **Unpaid**. The view shows all line items. |
| E2 (FR15) | Tampered totals ignored | Submit the bill form with modified `total`/`subtotal` values (e.g. via browser developer tools). | Stored totals are computed only from service lines and the discount. |
| E3 (AT10) | Invalid bill input | Try an inactive service, zero quantity, negative discount, discount greater than the subtotal, or no lines. | HTTP 422 with an explanation; no bill is created. |
| E4 (AT7, FR16) | Partial payment | As `cashier@clinic.local`, open an unpaid bill, enter an amount smaller than the balance and method **Cash**. | Payment saved; bill status becomes **Partially paid**; receipt page shows amount paid, total paid to date and remaining balance. |
| E5 (FR16, BR7) | Overpayment blocked | Enter an amount greater than the remaining balance. | Redirected back to the bill with "Payment exceeds the outstanding balance...". No payment row is added. |
| E6 (FR16) | Payment validation | Try zero or negative amount, more than two decimals, an unknown method, or a non-cash method without a reference number. | Rejected with an error message; no payment recorded. |
| E7 (AT7, FR16) | Full payment | Pay the remaining balance with **Mobile money** and a reference number. | Bill status becomes **Paid**; total payments equal the bill total; balance is 0.00. Further payments are refused ("already been paid in full"). |
| E8 (FR17) | Receipt | Open the receipt link for a payment and click **Print receipt**. | Receipt displays clinic header, receipt number, patient, bill number, date, totals, method and reference; print styles hide the navigation. |
| E9 (FR2) | Role separation for money | As Receptionist, try to post a payment; as Cashier, try to open `?page=bill-form`. | Both return HTTP 403. |

## F. Administration

| # | Test | Steps | Expected result |
|---|---|---|---|
| F1 (FR5) | Create staff | As Administrator, open **Staff & Roles → Add staff**, create a Receptionist with a valid password. Sign in as the new user in a private window. | Account is created with a hashed password; the new user can sign in and sees the Receptionist menu. |
| F2 (AT10) | Staff validation | Try a duplicate email, a password shorter than 8 characters without a digit, or no role selected. | HTTP 422 with specific errors; account not created. |
| F3 (FR5) | Edit role | Edit the new account, change role to **Cashier**, leave password blank and save. | Role changes immediately (patient list returns 403, bills page 200) and the password still works. |
| F4 (AT9, BR8) | Deactivate staff | Deactivate the new account. Try signing in with it and use its still-open session. | Login rejected; existing session is redirected to login on the next request. The staff row remains in the database and in the staff list marked Inactive. |
| F5 | Self-protection | As Administrator, try to deactivate your own account or remove your own Administrator role. | Refused with a clear error; the account stays an active Administrator. |
| F6 (FR6) | Services | Create a service with a fee, try a duplicate name, edit the fee, then deactivate it. | Saved with the new fee; duplicate rejected (422); inactive service is kept in the list but cannot be selected for new bills. |
| F7 (FR6) | Doctor profile | Edit a doctor's specialization and consultation fee; try a negative fee. | Valid change saved; invalid value rejected (422). |
| F8 (FR6) | Availability windows | Add an overlapping window, then a window on a free day, then delete it; try deleting a window with a mismatched doctor ID. | Overlap rejected; valid window added and then removed; mismatched delete refused. |
| F9 (FR18) | Reports | As Administrator, open **Reports**; change date range, doctor and service filters. | Figures and tables update for the selected period; invalid dates fall back gracefully without errors. |
| F10 (FR19, NFR10) | Audit trail | Open **Audit Logs** and filter by the actions performed above (e.g. `payment.create`, `staff.deactivate`). | Entries show user, action, entity, timestamp and JSON details including amounts and reasons. Filter dropdowns work. |
| F11 | Outbox & access | As Administrator, open **Email & Reminders**. Sign in as Receptionist, Doctor or Cashier and try `?page=notifications` (and `?page=notification-view&id=1`). | Admin sees driver status, test email form, reminder preview, status tabs/filters and the outbox; other roles get HTTP 403 and no sidebar link. |
| F12 | Event emails | As Receptionist, book, reschedule and cancel an appointment for a patient with an email; repeat for a patient without an email. As Cashier, record a payment for a patient with an email. | Each action succeeds and flashes whether the email was sent or skipped. Outbox rows show `sent` (`log` driver) or `skipped` with "No email address is on file". Messages never contain clinical reasons/notes. Open a message to see its HTML preview, plain text and related records; `storage/logs/mail.log` contains the sent messages. |
| F13 | Reminders | As Administrator, click **Send tomorrow's reminders now**, then reload/click again; run `php database/send_reminders.php --dry-run` and `php database/send_reminders.php`. | First run sends reminders for tomorrow's scheduled appointments with a patient email and records `skipped` rows for those without one; later runs report "already reminded" and create no duplicates. The button disables once nothing is pending. |
| F14 | Test email, Mailtrap & retry | Send a test email to your own address with `driver => 'log'`; then set `driver => 'smtp'` with Mailtrap sandbox credentials and send again. Temporarily set a wrong password/port to force a failure, then restore it and click **Retry** on the failed row. | Test email appears in the outbox and preview. With valid SMTP the row is `sent` (driver `smtp`) and the message arrives in the Mailtrap inbox; with bad settings the row is `failed` with an error message while the app keeps working; Retry marks it `sent` and increments Tries. |
| F15 | Toggles & CLI help | Set `send_payment_emails` or `send_appointment_emails` to `false`, perform the matching action, then restore. Run `php database/send_reminders.php --help`; request `/clinic_management_system/database/send_reminders.php` in the browser. | No outbox row is created while the toggle is off. Help text lists `--date`, `--dry-run` and `--help`; the browser request is refused (403). |

## G. Security and robustness checks

| # | Test | Steps | Expected result |
|---|---|---|---|
| G1 (CSRF) | Missing/invalid CSRF token | Submit any POST with `_csrf` removed or changed (e.g. using browser developer tools or a proxy). | HTTP 400 "Invalid request" page; no data changes. |
| G2 (XSS) | Output escaping | Register a patient whose name contains `<script>alert(1)</script>` and view the profile, list and audit log. | Script text is displayed literally (escaped), never executed. |
| G3 (SQL injection) | Malicious search input | Search patients for `' OR '1'='1`. | Treated as plain text; no error and no unintended rows returned. |
| G4 | Unknown routes/IDs | Open `?page=unknown`, `?page=patient-view&id=999999`, `?page=patient-view` and `?page=patient-view&id=abc`. | 404 for unknown page/record; missing or non-numeric IDs redirect to the dashboard with a message. |
| G5 | HTTP methods | Request `?page=patient-store` with GET and `?page=patients` with POST. | HTTP 405 with `Allow` header. |
| G6 (NFR4) | Responsive layout | Resize the browser to tablet/phone widths or use device emulation. | Sidebar collapses to an off-canvas menu, tables scroll horizontally inside cards, no page-wide horizontal overflow. |
| G7 | Direct file access | With Apache hosting, request `/clinic_management_system/config/config.php`, `/clinic_management_system/storage/logs/app.log`, `/clinic_management_system/storage/logs/mail.log` and `/clinic_management_system/database/schema.sql`. | HTTP 403 (blocked by `.htaccess`). `/clinic_management_system/` redirects to `public/`. |
| G8 | Error logging | If an unexpected error occurs, check `storage/logs/app.log`. | Exception details are written to the log; end users see a generic 500 page when `app.debug` is `false`. |

## H. Result record

| Section | Passed | Failed | Notes / date / tester |
|---|---|---|---|
| A. Authentication & access control | | | |
| B. Patients | | | |
| C. Appointments | | | |
| D. Clinical records | | | |
| E. Billing & payments | | | |
| F. Administration (incl. email & reminders) | | | |
| G. Security & robustness | | | |
