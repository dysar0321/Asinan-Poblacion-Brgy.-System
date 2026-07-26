# Implementation Plan

- [x] 1. Project setup and database schema
  - Create the directory structure: `config/`, `controllers/`, `models/`, `templates/`, `views/layout/`, `assets/css`, `assets/js`, `assets/uploads/`, `sql/`
  - Write `sql/schema.sql` with all table definitions: `admins`, `residents` (with `photo_path`), `households`, `household_members`, `certificates` (with `extra_fields` JSON), `document_archives`, `settings`
  - Write `config/database.php` with PDO connection singleton
  - Write `index.php` as the front controller / router using `$_GET['page']` and `$_GET['action']`
  - Seed default admin account (username: `admin`, hashed password) and default settings rows including `official_seal_path` and `chairman_signature_path`
  - Download and bundle `quill.min.js` locally into `assets/js/`
  - _Requirements: 1.1, 10.2, 11.1_

- [x] 2. Authentication module
- [ ] 2.1 Implement Auth model and controller
  - Write `models/Auth.php` with `login($username, $password)`, `changePassword($adminId, $newPassword)`, `logout()`, and session guard helper `requireAuth()`
  - Write `controllers/AuthController.php` handling login POST, change-password POST, logout GET
  - Write `views/auth/login.php` (login form) and `views/auth/change_password.php`
  - Apply `requireAuth()` at the top of every controller except AuthController
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 10.1_

- [ ]* 2.2 Write property test for invalid credential rejection (Property 1)
  - **Property 1: Invalid credentials are always rejected**
  - **Validates: Requirements 1.2**

- [ ]* 2.3 Write property test for password hash round-trip (Property 2)
  - **Property 2: Password change is a hash round-trip**
  - **Validates: Requirements 1.3, 10.2**

- [ ]* 2.4 Write unit tests for Auth model
  - Test valid login creates session, invalid login returns false, logout destroys session, session timeout invalidates session
  - _Requirements: 1.1, 1.2, 1.4, 1.5_

- [x] 3. Shared layout and Flash helper
  - Write `views/layout/header.php` (navbar, session user display) and `views/layout/sidebar.php` (nav links)
  - Write a `Flash` helper class that stores/retrieves one-time messages in `$_SESSION['flash']`
  - Write shared `views/layout/flash.php` partial for rendering flash messages
  - _Requirements: 1.2, 1.4_

- [x] 4. Resident Management module
- [x] 4.1 Implement Resident model
  - Write `models/Resident.php` with methods: `create()`, `update()`, `delete()`, `findById()`, `search()`, `getAll()`, `calculateAge($birthdate)`
  - `calculateAge` uses PHP `DateTime::diff()` to return completed years
  - `delete()` also removes rows from `household_members`
  - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6_

- [ ]* 4.2 Write property test for age calculation correctness (Property 8)
  - **Property 8: Age calculation is correct for any birthdate**
  - **Validates: Requirements 3.6**

- [x] 4.3 Implement ResidentController and views
  - Write `controllers/ResidentController.php` handling list, add, edit, delete, search, view actions
  - Write views: `views/residents/list.php`, `add.php`, `edit.php`, `profile.php`
  - Profile view renders all resident fields including calculated age, senior/PWD/solo parent tags
  - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6_

- [ ]* 4.4 Write property test for resident creation round-trip (Property 4)
  - **Property 4: Resident creation is a round-trip**
  - **Validates: Requirements 3.1, 3.5**

- [ ]* 4.5 Write property test for resident update (Property 5)
  - **Property 5: Resident update reflects new values**
  - **Validates: Requirements 3.2**

- [ ]* 4.6 Write property test for resident deletion (Property 6)
  - **Property 6: Resident deletion removes all traces**
  - **Validates: Requirements 3.3**

- [ ]* 4.7 Write property test for resident search (Property 7)
  - **Property 7: Resident search returns all and only matching records**
  - **Validates: Requirements 3.4**

- [ ] 5. Checkpoint — Ensure all tests pass, ask the user if questions arise.

- [x] 6. Household Management module
- [x] 6.1 Implement Household model
  - Write `models/Household.php` with `create()`, `addMember()`, `removeMember()`, `findById()`, `getAll()`, `getMemberCount()`, `isHouseholdHead($residentId)`
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [x] 6.2 Implement HouseholdController and views
  - Write `controllers/HouseholdController.php` handling list, create, view, add-member actions
  - Add deletion guard in `ResidentController::delete()`: call `Household::isHouseholdHead()` and block with reassignment prompt if true
  - Write views: `views/households/list.php`, `create.php`, `view.php`
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [ ]* 6.3 Write property test for household round-trip (Property 9)
  - **Property 9: Household creation and membership are round-trips**
  - **Validates: Requirements 4.1, 4.2**

- [x] 7. Dashboard module
- [x] 7.1 Implement Dashboard model and controller
  - Write `models/Dashboard.php` with `getStats()` returning total residents, households, male/female counts, senior count, PWD count
  - Write `controllers/DashboardController.php` fetching stats and recent 10 certificates
  - Write `views/dashboard/index.php` displaying all stats and recent issuances
  - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6_

- [ ]* 7.2 Write property test for dashboard count accuracy (Property 3)
  - **Property 3: Dashboard counts match the actual data**
  - **Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5**

- [x] 8. Certificate Issuance module
- [x] 8.1 Implement TemplateEngine and master templates
  - Write `models/TemplateEngine.php` with `render($type, $data)` that loads the master template PHP file and replaces all `{{PLACEHOLDER}}` tokens with data values; image placeholders replaced with `<img>` tags using stored paths; unrecognized placeholders replaced with empty string
  - Write `templates/clearance.php`, `templates/residency.php`, `templates/indigency.php` as hardcoded HTML layouts with placeholder tokens
  - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5_

- [ ]* 8.2 Write property test for template placeholder replacement (Property 12)
  - **Property 12: Template placeholder replacement is complete**
  - **Validates: Requirements 11.2, 11.3**

- [x] 8.3 Implement Certificate model
  - Write `models/Certificate.php` with `issue($residentId, $type, $purpose, $extraFields, $adminId)`, `nextNumber($type)`, `findById()`, `getAll()`, `search()`
  - `nextNumber()` runs `SELECT MAX(cert_number) ... WHERE YEAR(issued_at) = YEAR(NOW())` and returns MAX+1 or 1 if no rows
  - Add `extra_fields` JSON column handling for request-specific fields
  - _Requirements: 5.1, 5.2, 5.3, 5.6_

- [ ]* 8.4 Write property test for certificate number sequence (Property 10)
  - **Property 10: Certificate number sequence is strictly increasing per type per year**
  - **Validates: Requirements 5.2**

- [x] 8.5 Implement DocumentArchive model
  - Write `models/DocumentArchive.php` with `save($certificateId, $finalHtml)`, `findByCertificate($certificateId)`, `findByResident($residentId)`
  - _Requirements: 12.1, 12.2, 12.3_

- [ ]* 8.6 Write property test for document archive round-trip (Property 14)
  - **Property 14: Document archive preserves final content**
  - **Validates: Requirements 12.1, 12.3**

- [x] 8.7 Implement CertificateController issuance flow and views
  - Write `controllers/CertificateController.php` with three-step issuance flow:
    1. `issue()` GET: select resident + enter request-specific fields (purpose, business name, remarks, etc.)
    2. `preview()` POST: run TemplateEngine, store working document in session, load Quill editor with populated HTML
    3. `finalize()` POST: receive edited HTML, save certificate record + document archive, render print view
  - Write `views/certificates/issue.php` (step 1 form), `views/certificates/editor.php` (step 2 with Quill.js), `views/certificates/print.php` (step 3 print layout with `window.print()`)
  - _Requirements: 5.1, 5.3, 5.4, 5.5, 5.6, 11.5_

- [ ]* 8.8 Write property test for certificate issuance round-trip (Property 11)
  - **Property 11: Issued certificate data is a round-trip**
  - **Validates: Requirements 5.1, 5.3**

- [ ]* 8.9 Write property test for editor not modifying master template (Property 13)
  - **Property 13: Editor edits apply only to the working document**
  - **Validates: Requirements 5.4, 11.5**

- [ ] 9. Certificate Records and Resident History module
- [x] 9.1 Implement Certificate Records view and search
  - Add list, search, and detail actions to `CertificateController.php`
  - Write `views/certificates/records.php` (paginated list with multi-field search: name, cert number, type, date range, purpose, issuer)
  - Write `views/certificates/detail.php` showing metadata + archived HTML in iframe + view/download/print/reissue buttons
  - Reissue action generates a new working document from the current master template with a new cert number
  - _Requirements: 6.1, 6.2, 6.3, 12.3, 12.4_

- [ ]* 9.2 Write property test for certificate records search (Property 16)
  - **Property 16: Certificate records search returns all and only matching records**
  - **Validates: Requirements 6.1, 6.2, 6.3**

- [ ]* 9.3 Write property test for reissue independence (Property 15)
  - **Property 15: Reissue creates a new independent record**
  - **Validates: Requirements 12.4**

- [ ] 9.4 Add resident document history to resident profile
  - Update `views/residents/profile.php` to include a document history section listing all archived documents for that resident
  - Each row links to `CertificateController::detail()`
  - _Requirements: 12.2_

- [ ] 10. Checkpoint — Ensure all tests pass, ask the user if questions arise.

- [ ] 11. Reports module
- [ ] 11.1 Implement Report model and controller
  - Write `models/Report.php` with methods for each report type: `getResidentList()`, `getHouseholdList()`, `getSeniorList()`, `getPwdList()`, `getSoloParentList()`, `getCertificateIssuanceReport()`
  - Write `controllers/ReportController.php` dispatching to the correct report type
  - Write `views/reports/index.php` (report type selector) and `views/reports/print.php` (print layout with barangay header and `window.print()`)
  - _Requirements: 7.1, 7.2, 7.3_

- [ ]* 11.2 Write property test for report filter correctness (Property 17)
  - **Property 17: Report content matches the selected filter**
  - **Validates: Requirements 7.1, 7.2**

- [ ] 12. Barangay Settings module
- [ ] 12.1 Implement Settings model and controller
  - Write `models/Settings.php` with `get($key)`, `set($key, $value)`, `getAll()`
  - Write `controllers/SettingsController.php` handling settings form GET/POST and image uploads (logo, official seal, chairman signature)
  - Each image upload: validate MIME type is image, save to `assets/uploads/`, store path in settings
  - Write `views/settings/index.php`
  - _Requirements: 9.1, 9.2, 9.3_

- [ ]* 12.2 Write property test for settings persistence and application (Property 20)
  - **Property 20: Settings persistence and application**
  - **Validates: Requirements 9.1, 9.2, 9.3**

- [ ] 13. Integrate settings into certificates and reports
  - Update all certificate master templates and report print view to call `Settings::getAll()` and render barangay name, logo, captain, secretary, official seal, and chairman signature in the header/signature block
  - _Requirements: 9.2, 7.2_

- [ ] 14. Backup and Restore module
- [ ] 14.1 Implement Backup model and controller
  - Write `models/Backup.php` with `export()` (generates SQL dump via PDO table-by-table read) and `restore($sqlContent)` (executes within a transaction, rolls back on error)
  - Write `controllers/BackupController.php` handling backup download and restore upload
  - Write `views/backup/index.php` with backup download button and restore file upload form
  - _Requirements: 8.1, 8.2, 8.3_

- [ ]* 14.2 Write property test for backup/restore round-trip (Property 18)
  - **Property 18: Backup and restore is a round-trip**
  - **Validates: Requirements 8.1, 8.2**

- [ ]* 14.3 Write property test for invalid restore rejection (Property 19)
  - **Property 19: Invalid restore file leaves the database unchanged**
  - **Validates: Requirements 8.3**

- [ ] 15. Access control enforcement
- [ ] 15.1 Verify session guard on all routes
  - Confirm `requireAuth()` is called at the top of every controller
  - Add a route map listing all protected URLs and confirm each one redirects to login when accessed without a session
  - _Requirements: 10.1, 10.3_

- [ ]* 15.2 Write property test for unauthenticated access blocking (Property 21)
  - **Property 21: Unauthenticated access is blocked for all protected routes**
  - **Validates: Requirements 10.1, 10.3**

- [ ] 16. Final Checkpoint — Ensure all tests pass, ask the user if questions arise.
