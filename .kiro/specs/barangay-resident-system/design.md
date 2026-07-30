# Design Document: Barangay Resident Information & Certificate Issuance System

## Overview

A locally-hosted web application built with PHP, MySQL, HTML, Tailwind CSS, and JavaScript, running via XAMPP on a single barangay office computer. The system replaces manual paper-based processes with a structured digital workflow for resident records, household management, certificate issuance, reporting, and database backups.

All features are accessible through a browser at `http://localhost` and require a valid administrator session.

**UI Styling:** Tailwind CSS is used via a locally bundled copy of the Tailwind standalone CLI output (`assets/css/tailwind.css`) — no build step or internet connection required at runtime.

**UI Color Scheme:** The interface uses Tailwind's `blue-400` / `blue-500` range as the primary palette, consistent with the barangay's official colorway. White backgrounds with light blue accents on navigation, buttons, badges, and card headers. Certificate and report print layouts override to a neutral white/gray palette for clean printed output using Tailwind's `print:` variant.

**Repository:** Source code is version-controlled and pushed to `https://github.com/dysar0321/Asinan-Poblacion-Brgy.-System.git`

---

## Architecture

The system follows a traditional server-rendered MVC-like architecture suitable for PHP without a heavy framework.

```
Browser (Chrome/Edge/Firefox)
       |
       | HTTP (localhost)
       v
  Apache (XAMPP)
       |
       v
  PHP Application Layer
  ├── Controllers (handle HTTP requests, validate input)
  ├── Models      (business logic, DB queries via PDO)
  └── Views       (HTML templates, print layouts)
       |
       v
  MySQL (via PDO)
```

**Directory Structure:**
```
/barangay-system/
├── index.php                  (entry point / router)
├── config/
│   └── database.php           (DB connection)
├── controllers/
│   ├── AuthController.php
│   ├── ResidentController.php
│   ├── HouseholdController.php
│   ├── CertificateController.php
│   ├── ReportController.php
│   ├── BackupController.php
│   └── SettingsController.php
├── models/
│   ├── Resident.php
│   ├── Household.php
│   ├── Certificate.php
│   ├── DocumentArchive.php
│   ├── Settings.php
│   └── TemplateEngine.php
├── templates/
│   ├── clearance.php          (master template — developer-maintained)
│   ├── residency.php
│   └── indigency.php
├── views/
│   ├── layout/
│   │   ├── header.php
│   │   └── sidebar.php
│   ├── auth/
│   ├── dashboard/
│   ├── residents/
│   ├── households/
│   ├── certificates/
│   │   ├── issue.php          (step 1: select resident + request fields)
│   │   ├── editor.php         (step 2: in-app Quill editor)
│   │   ├── print.php          (step 3: print-ready layout)
│   │   ├── records.php
│   │   └── detail.php
│   ├── reports/
│   ├── backup/
│   └── settings/
├── assets/
│   ├── css/
│   │   └── tailwind.css       (pre-built Tailwind output, no CDN needed)
│   ├── js/
│   │   └── quill.min.js       (bundled locally for offline use)
│   └── uploads/               (barangay logo, official seal, signatures, resident photos)
└── sql/
    └── schema.sql             (initial DB setup)
```

---

## Components and Interfaces

### Authentication Component
- Login form → `AuthController::login()` → session creation
- Change password form → `AuthController::changePassword()` → hashed update
- Logout → `AuthController::logout()` → `session_destroy()`
- Session guard middleware applied to all protected routes

### Dashboard Component
- `DashboardController::index()` aggregates counts via SQL queries
- Displays: total residents, total households, male/female counts, senior citizen count, PWD count, recent 10 certificate issuances

### Resident Management Component
- CRUD operations via `ResidentController`
- Age auto-calculated in PHP: `(new DateTime($birthdate))->diff(new DateTime('today'))->y`
- Search: SQL `LIKE` query on `first_name`, `last_name`, `address`
- Resident profile view shows all fields

### Household Management Component
- `HouseholdController` manages household records
- Household head is a foreign key to `residents.id`
- Member assignment links residents to a household
- Deletion protection: if household head is being deleted, prompt reassignment first

### Certificate Issuance Component
- `CertificateController::issue()` flow:
  1. Administrator selects resident + certificate type + request-specific fields (purpose, etc.)
  2. `TemplateEngine::render($type, $data)` loads the master template PHP file and replaces all `{{PLACEHOLDER}}` tokens with data from resident, settings, and request fields; image placeholders replaced with `<img>` tags
  3. A working document (populated HTML string) is stored temporarily in the session
  4. Administrator is redirected to the in-app editor view
- **In-App Editor**: Uses [Quill.js](https://quilljs.com/) (bundled locally, no CDN) — a lightweight rich text editor loaded with the working document HTML; allows text edits, paragraph changes, alignment, and spacing; edits apply only to the current working document
- On finalize: edited HTML is submitted via POST, certificate record + archived document are saved, print view rendered
- Certificate number logic: `SELECT MAX(cert_number) FROM certificates WHERE cert_type = ? AND YEAR(issued_at) = YEAR(NOW())`; increments by 1, resets to 1 each new year

### Certificate Records Component
- List view with pagination and multi-field search (name, cert number, type, date range, purpose, issuer)
- Detail view shows metadata + archived HTML rendered in an iframe + download/print/reissue buttons
- Reissue generates a fresh working document from the current master template with a new cert number

### Resident Document History Component
- Accessible from the resident profile view
- Lists all archived documents for that resident: type, date, purpose, issuer, cert number
- Each row links to the archived document detail view

### Reports Component
- Each report type maps to a SQL query
- Report views include a print-ready header with barangay info pulled from settings
- Print triggered via `window.print()` on a dedicated print layout

### Backup / Restore Component
- Backup: PHP executes `mysqldump` via `exec()` or reads all tables via PDO and reconstructs SQL; delivers as `.sql` file download
- Restore: Uploaded `.sql` file is parsed and executed statement-by-statement via PDO within a transaction; invalid files are rejected

### Barangay Settings Component
- Settings stored in a `settings` table as key-value pairs
- Logo uploaded to `assets/uploads/`, path stored in settings
- Settings loaded once per request from DB and passed to certificate/report views

---

## Data Models

### `admins`
| Column | Type | Notes |
|---|---|---|
| id | INT PK AUTO_INCREMENT | |
| username | VARCHAR(50) UNIQUE | |
| password_hash | VARCHAR(255) | bcrypt hash |
| created_at | TIMESTAMP | |

### `residents`
| Column | Type | Notes |
|---|---|---|
| id | INT PK AUTO_INCREMENT | |
| first_name | VARCHAR(100) | |
| middle_name | VARCHAR(100) | nullable |
| last_name | VARCHAR(100) | |
| birthdate | DATE | |
| sex | ENUM('Male','Female') | |
| civil_status | VARCHAR(30) | |
| address | VARCHAR(255) | |
| contact_number | VARCHAR(20) | nullable |
| occupation | VARCHAR(100) | nullable |
| citizenship | VARCHAR(50) | default 'Filipino' |
| voter_status | TINYINT(1) | 0/1 |
| is_senior | TINYINT(1) | auto-tagged if age >= 60 |
| is_pwd | TINYINT(1) | |
| is_solo_parent | TINYINT(1) | |
| photo_path | VARCHAR(255) | nullable — resident photo for {{PHOTO}} |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### `households`
| Column | Type | Notes |
|---|---|---|
| id | INT PK AUTO_INCREMENT | |
| household_head_id | INT FK → residents.id | |
| address | VARCHAR(255) | |
| created_at | TIMESTAMP | |

### `household_members`
| Column | Type | Notes |
|---|---|---|
| household_id | INT FK → households.id | |
| resident_id | INT FK → residents.id | |
| PRIMARY KEY | (household_id, resident_id) | |

### `certificates`
| Column | Type | Notes |
|---|---|---|
| id | INT PK AUTO_INCREMENT | |
| cert_number | INT | sequential per type per year |
| cert_type | ENUM('Clearance','Residency','Indigency') | |
| resident_id | INT FK → residents.id | |
| purpose | VARCHAR(255) | |
| extra_fields | JSON | request-specific fields (business name, remarks, etc.) |
| issued_at | TIMESTAMP | |
| issued_by | INT FK → admins.id | |

### `document_archives`
| Column | Type | Notes |
|---|---|---|
| id | INT PK AUTO_INCREMENT | |
| certificate_id | INT FK → certificates.id | |
| final_html | LONGTEXT | exact final edited HTML of the printed document |
| created_at | TIMESTAMP | |

### `settings`
| Column | Type | Notes |
|---|---|---|
| key | VARCHAR(50) PK | |
| value | TEXT | |

**Default settings keys:** `barangay_name`, `barangay_logo_path`, `captain_name`, `secretary_name`, `official_seal_path`, `chairman_signature_path`

**Supported placeholders in master templates:**

| Placeholder | Source |
|---|---|
| `{{FULL_NAME}}` | residents |
| `{{FIRST_NAME}}` | residents |
| `{{LAST_NAME}}` | residents |
| `{{ADDRESS}}` | residents |
| `{{DATE}}` | current date |
| `{{BARANGAY}}` | settings: barangay_name |
| `{{PURPOSE}}` | request-specific field |
| `{{PHOTO}}` | residents: photo_path |
| `{{BARANGAY_LOGO}}` | settings: barangay_logo_path |
| `{{OFFICIAL_SEAL}}` | settings: official_seal_path |
| `{{CHAIRMAN_SIGNATURE}}` | settings: chairman_signature_path |
| `{{CERT_NUMBER}}` | generated |
| `{{BUSINESS_NAME}}` | request-specific field |
| `{{REMARKS}}` | request-specific field |
| `{{REQUESTED_BY}}` | request-specific field |
| `{{RELATIONSHIP}}` | request-specific field |

---

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

---

**Property 1: Invalid credentials are always rejected**
*For any* pair of (username, password) that does not match a stored admin record, the login function SHALL return a failure result and no session SHALL be created.
**Validates: Requirements 1.2**

---

**Property 2: Password change is a hash round-trip**
*For any* new plaintext password submitted through the change-password flow, the value stored in the database SHALL satisfy `password_verify(plaintext, stored_hash) === true` and the stored value SHALL NOT equal the plaintext string.
**Validates: Requirements 1.3, 10.2**

---

**Property 3: Dashboard counts match the actual data**
*For any* dataset of residents (with known sex, senior, and PWD distributions) and households, the dashboard aggregation function SHALL return total resident count, total household count, male count, female count, senior citizen count, and PWD count that each exactly match the counts computed directly from the dataset.
**Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5**

---

**Property 4: Resident creation is a round-trip**
*For any* valid resident data object, saving it and then retrieving the record by its assigned ID SHALL produce a record where all fields (first name, last name, birthdate, sex, civil status, address, contact number, occupation, citizenship, voter status, is_senior, is_pwd, is_solo_parent) match the original input, and the resident profile view SHALL include all those fields in its rendered output.
**Validates: Requirements 3.1, 3.5**

---

**Property 5: Resident update reflects new values**
*For any* existing resident and any valid updated field values, calling the update function and then retrieving the record SHALL return the new values, not the old ones.
**Validates: Requirements 3.2**

---

**Property 6: Resident deletion removes all traces**
*For any* resident, after deletion, querying the `residents` table by that ID SHALL return no rows, and the `household_members` table SHALL contain no rows referencing that resident ID.
**Validates: Requirements 3.3**

---

**Property 7: Resident search returns all and only matching records**
*For any* search term and any dataset, the search function SHALL return exactly the set of residents whose first name, last name, or address contains the search term (case-insensitive), with no false positives and no false negatives.
**Validates: Requirements 3.4**

---

**Property 8: Age calculation is correct for any birthdate**
*For any* date of birth, the age calculation function SHALL return the number of completed years between the birthdate and today's date, equal to `floor((today - birthdate) in days / 365.25)` within a tolerance of ±1 day at year boundaries.
**Validates: Requirements 3.6**

---

**Property 9: Household creation and membership are round-trips**
*For any* valid household with a designated head and any set of members added, retrieving the household SHALL return the correct head ID, and querying household members SHALL return exactly the set of added member IDs.
**Validates: Requirements 4.1, 4.2**

---

**Property 10: Certificate number sequence is strictly increasing per type per year**
*For any* sequence of N certificates issued for the same type in the same calendar year, the assigned certificate numbers SHALL form a strictly increasing integer sequence starting at 1, with no gaps and no duplicates.
**Validates: Requirements 5.2**

---

**Property 11: Issued certificate data is a round-trip**
*For any* resident and any certificate issuance (with a given purpose and type), retrieving the stored certificate record SHALL return the exact resident ID, certificate type, purpose, and issuance date. Rendering the certificate print view SHALL include the resident's stored name and the certificate number.
**Validates: Requirements 5.1, 5.3**

---

**Property 12: Template placeholder replacement is complete**
*For any* master template and any resident+settings data object, after `TemplateEngine::render()` runs, the rendered HTML string SHALL contain no remaining `{{PLACEHOLDER}}` tokens and SHALL contain the corresponding data values for all recognized placeholders.
**Validates: Requirements 11.2, 11.3**

---

**Property 13: Editor edits apply only to the working document**
*For any* edit made in the in-app editor and any master template, the master template file content SHALL remain byte-for-byte identical before and after the editing session.
**Validates: Requirements 5.4, 11.5**

---

**Property 14: Document archive preserves final content**
*For any* finalized document, the `final_html` stored in `document_archives` SHALL exactly match the HTML that was submitted by the editor at finalization time, and SHALL be retrievable and renderable for that certificate record.
**Validates: Requirements 12.1, 12.3**

---

**Property 15: Reissue creates a new independent record**
*For any* archived document that is reissued, the new certificate record SHALL have a different certificate number and a new issuance timestamp, and the original archive record SHALL remain unchanged.
**Validates: Requirements 12.4**

---

**Property 16: Certificate records search returns all and only matching records**
*For any* search term applied to certificate records, the result SHALL include all records where the resident name, certificate number, document type, purpose, or issuing administrator matches the term, and SHALL exclude all records that do not match.
**Validates: Requirements 6.1, 6.2, 6.3**

---

**Property 17: Report content matches the selected filter**
*For any* report type and any dataset, the generated report SHALL include exactly the records that satisfy the report's filter criterion (e.g. Senior Citizen report includes only residents with `is_senior = 1`), and the rendered output SHALL include the barangay name and current date in the header.
**Validates: Requirements 7.1, 7.2**

---

**Property 18: Backup and restore is a round-trip**
*For any* database state, performing a backup and then a restore from that backup on an empty database SHALL produce a database state that is equivalent to the original (same rows in all tables).
**Validates: Requirements 8.1, 8.2**

---

**Property 19: Invalid restore file leaves the database unchanged**
*For any* malformed or invalid SQL file uploaded as a restore source, the restore operation SHALL return an error, and the database state after the failed restore SHALL be identical to the database state before the attempt.
**Validates: Requirements 8.3**

---

**Property 20: Settings persistence and application**
*For any* set of barangay settings values (name, captain, secretary, logo path, seal path, signature path), saving them and then retrieving them SHALL return the same values. Rendering any certificate or report SHALL include those values in the output.
**Validates: Requirements 9.1, 9.2, 9.3**

---

**Property 21: Unauthenticated access is blocked for all protected routes**
*For any* protected route in the system accessed without a valid session, the system SHALL redirect to the login page or return an HTTP 401/403 response, and SHALL NOT return any resident, household, certificate, or settings data.
**Validates: Requirements 10.1, 10.3**

---

## Error Handling

| Scenario | Behavior |
|---|---|
| Login with wrong credentials | Display inline error, no session created |
| Submitting resident form with missing required fields | PHP validation returns field-level error messages, no DB write |
| Deleting a household head without reassignment | Deletion blocked, user shown reassignment prompt |
| Certificate issuance for non-existent resident | 404 redirect with error message |
| Template placeholder with no matching data value | Placeholder replaced with empty string, missing field logged |
| Image placeholder with missing or invalid file path | `<img>` tag rendered with empty `src`, error logged; does not block issuance |
| Finalizing a document with no edited content submitted | Validation rejects the finalize action and returns the editor with an error |
| Backup `mysqldump` command failure | User shown error, no broken file delivered |
| Restore with invalid/malformed SQL file | Restore aborted within transaction rollback, error displayed |
| Logo/seal/signature upload with non-image file type | File rejected, error message shown, settings unchanged |
| Session timeout on protected page | Redirect to login with "session expired" message |

All user-facing errors use a shared `Flash` helper that stores messages in `$_SESSION['flash']` and renders them once on the next page load.

---

## Testing Strategy

### Framework and Tools
- **Unit / Integration tests**: PHPUnit (standard PHP testing framework)
- **Property-based tests**: [fast-check](https://github.com/dubzzz/fast-check) via a Node.js test harness that calls PHP endpoints through a local HTTP client, OR [php-quickcheck](https://github.com/steos/php-quickcheck) if a pure-PHP approach is preferred. **Recommended: PHPUnit + a custom property runner using PHP generators** to avoid a Node.js dependency, targeting 100 iterations per property.
- Test database: A separate MySQL test database (`barangay_test`) seeded fresh before each test run

### Unit Tests
Unit tests cover:
- `Resident::calculateAge($birthdate)` — specific known dates (born today, born exactly 60 years ago, leap year birthdays)
- `Certificate::nextNumber($type, $year)` — sequence start at 1, increment, year rollover resets to 1
- `Auth::hashPassword()` and `Auth::verifyPassword()` — hash is not plaintext, verify returns true for correct password
- `Settings::get($key)` and `Settings::set($key, $value)` — key-value persistence
- Flash message helper — stores and clears messages correctly

### Property-Based Tests
Each property test runs a minimum of 100 iterations with randomly generated inputs.

Each property-based test MUST be tagged with the following comment format:
`// Feature: barangay-resident-system, Property {N}: {property_text}`

Properties to implement as property-based tests:
- **Property 1** — Generate random (username, password) pairs not matching any admin; assert all return login failure
- **Property 2** — Generate random plaintext passwords; assert stored hash satisfies `password_verify` and is not plaintext
- **Property 3** — Generate random resident lists with known tag distributions; assert all dashboard counts match
- **Property 4** — Generate random valid resident data; assert save→retrieve round-trip equality and profile render completeness
- **Property 5** — Generate random residents and random update payloads; assert post-update retrieval returns new values
- **Property 6** — Generate random residents with household memberships; assert post-deletion absence in both tables
- **Property 7** — Generate random resident datasets and search terms; assert search result set equals expected filter
- **Property 8** — Generate random birthdates; assert `calculateAge` equals floor-year-difference from today
- **Property 9** — Generate random households with members; assert round-trip retrieval equality
- **Property 10** — Generate random sequences of certificate issuances per type; assert number sequence is 1..N with year reset
- **Property 11** — Generate random residents and issue certificates; assert stored record matches input and render contains name and cert number
- **Property 12** — Generate random template strings with known placeholders and random data objects; assert rendered output contains no remaining `{{}}` tokens and contains the data values
- **Property 13** — Generate random working documents and random edits; assert master template file is byte-identical before and after
- **Property 14** — Generate random finalized documents; assert archived `final_html` equals submitted editor HTML and is retrievable
- **Property 15** — Issue a certificate, reissue it; assert new cert number differs and original archive is unchanged
- **Property 16** — Generate random certificate datasets and multi-field search terms; assert certificate search filter correctness
- **Property 17** — Generate random resident datasets; assert each report type returns only qualifying residents and header contains barangay name
- **Property 18** — Populate DB with random data, backup, restore to empty DB; assert final state equals original
- **Property 19** — Generate random invalid SQL strings; assert restore rejects them and DB state is unchanged
- **Property 20** — Generate random settings values; assert save→retrieve round-trip and presence in rendered output
- **Property 21** — For every defined protected route, make a request without a session; assert redirect or 401/403 with no data leaked
