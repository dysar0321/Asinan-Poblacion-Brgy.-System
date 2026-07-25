# Implementation Plan

- [ ] 1. Project setup and database schema
  - Create the directory structure: `config/`, `controllers/`, `models/`, `views/layout/`, `assets/css`, `assets/js`, `assets/uploads/`, `sql/`
  - Write `sql/schema.sql` with all table definitions: `admins`, `residents`, `households`, `household_members`, `certificates`, `settings`
  - Write `config/database.php` with PDO connection singleton
  - Write `index.php` as the front controller / router using `$_GET['page']` and `$_GET['action']`
  - Seed default admin account (username: `admin`, hashed password) and default settings rows in schema
  - _Requirements: 1.1, 10.2_

- [ ] 2. Authentication module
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

- [ ] 3. Shared layout and Flash helper
  - Write `views/layout/header.php` (navbar, session user display) and `views/layout/sidebar.php` (nav links)
  - Write a `Flash` helper class that stores/retrieves one-time messages in `$_SESSION['flash']`
  - Write shared `views/layout/flash.php` partial for rendering flash messages
  - _Requirements: 1.2, 1.4_

- [ ] 4. Resident Management module
- [ ] 4.1 Implement Resident model
  - Write `models/Resident.php` with methods: `create()`, `update()`, `delete()`, `findById()`, `search()`, `getAll()`, `calculateAge($birthdate)`
  - `calculateAge` uses PHP `DateTime::diff()` to return completed years
  - `delete()` also removes rows from `household_members`
  - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6_

- [ ]* 4.2 Write property test for age calculation correctness (Property 8)
  - **Property 8: Age calculation is correct for any birthdate**
  - **Validates: Requirements 3.6**

- [ ] 4.3 Implement ResidentController and views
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

- [ ] 6. Household Management module
- [ ] 6.1 Implement Household model
  - Write `models/Household.php` with `create()`, `addMember()`, `removeMember()`, `findById()`, `getAll()`, `getMemberCount()`, `isHouseholdHead($residentId)`
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [ ] 6.2 Implement HouseholdController and views
  - Write `controllers/HouseholdController.php` handling list, create, view, add-member actions
  - Add deletion guard in `ResidentController::delete()`: call `Household::isHouseholdHead()` and block with reassignment prompt if true
  - Write views: `views/households/list.php`, `create.php`, `view.php`
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [ ]* 6.3 Write property test for household round-trip (Property 9)
  - **Property 9: Household creation and membership are round-trips**
  - **Validates: Requirements 4.1, 4.2**

- [ ] 7. Dashboard module
- [ ] 7.1 Implement Dashboard model and controller
  - Write `models/Dashboard.php` with `getStats()` returning total residents, households, male/female counts, senior count, PWD count
  - Write `controllers/DashboardController.php` fetching stats and recent 10 certificates
  - Write `views/dashboard/index.php` displaying all stats and recent issuances
  - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6_

- [ ]* 7.2 Write property test for dashboard count accuracy (Property 3)
  - **Property 3: Dashboard counts match the actual data**
  - **Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5**

- [ ] 8. Certificate Issuance module
- [ ] 8.1 Implement Certificate model
  - Write `models/Certificate.php` with `issue($residentId, $type, $purpose, $adminId)`, `nextNumber($type)`, `findById()`, `getAll()`, `search()`
  - `nextNumber()` runs `SELECT MAX(cert_number) ... WHERE YEAR(issued_at) = YEAR(NOW())` and returns MAX+1 or 1 if no rows
  - _Requirements: 5.1, 5.2, 5.3, 5.5, 5.6_

- [ ]* 8.2 Write property test for certificate number sequence (Property 10)
  - **Property 10: Certificate number sequence is strictly increasing per type per year**
  - **Validates: Requirements 5.2**

- [ ] 8.3 Implement CertificateController and print views
  - Write `controllers/CertificateController.php` handling issue form (GET/POST), print, and reprint actions
  - Write `views/certificates/issue.php` (resident search + purpose form)
  - Write `views/certificates/print_clearance.php`, `print_residency.php`, `print_indigency.php` — print-ready HTML/CSS layouts with `window.print()` on load
  - Reprint action fetches existing record and renders the matching print view
  - _Requirements: 5.1, 5.3, 5.4, 5.5, 5.6_

- [ ]* 8.4 Write property test for certificate issuance round-trip (Property 11)
  - **Property 11: Issued certificate data is a round-trip**
  - **Validates: Requirements 5.1, 5.3, 5.4**

- [ ]* 8.5 Write property test for reprint preservation (Property 12)
  - **Property 12: Reprint preserves original certificate data**
  - **Validates: Requirements 5.5**

- [ ] 9. Certificate Records module
- [ ] 9.1 Implement Certificate Records view and search
  - Write `controllers/CertificateController.php` list and search actions (add to existing controller)
  - Write `views/certificates/records.php` paginated list and `views/certificates/detail.php` with reprint button
  - Search queries filter by resident name (JOIN on residents) or cert_number
  - _Requirements: 6.1, 6.2, 6.3_

- [ ]* 9.2 Write property test for certificate records search (Property 13)
  - **Property 13: Certificate records search returns all and only matching records**
  - **Validates: Requirements 6.1, 6.2, 6.3**

- [ ] 10. Checkpoint — Ensure all tests pass, ask the user if questions arise.

- [ ] 11. Reports module
- [ ] 11.1 Implement Report model and controller
  - Write `models/Report.php` with methods for each report type: `getResidentList()`, `getHouseholdList()`, `getSeniorList()`, `getPwdList()`, `getSoloParentList()`, `getCertificateIssuanceReport()`
  - Write `controllers/ReportController.php` dispatching to the correct report type
  - Write `views/reports/index.php` (report type selector) and `views/reports/print.php` (print layout with barangay header and `window.print()`)
  - _Requirements: 7.1, 7.2, 7.3_

- [ ]* 11.2 Write property test for report filter correctness (Property 14)
  - **Property 14: Report content matches the selected filter**
  - **Validates: Requirements 7.1, 7.2**

- [ ] 12. Barangay Settings module
- [ ] 12.1 Implement Settings model and controller
  - Write `models/Settings.php` with `get($key)`, `set($key, $value)`, `getAll()`
  - Write `controllers/SettingsController.php` handling settings form GET/POST and logo upload
  - Logo upload: validate MIME type is image, save to `assets/uploads/`, store path in settings
  - Write `views/settings/index.php`
  - _Requirements: 9.1, 9.2, 9.3_

- [ ]* 12.2 Write property test for settings persistence and application (Property 17)
  - **Property 17: Settings persistence and application**
  - **Validates: Requirements 9.1, 9.2, 9.3**

- [ ] 13. Integrate settings into certificates and reports
  - Update all certificate print views and report print view to call `Settings::getAll()` and render barangay name, logo, captain, and secretary in the header/signature block
  - _Requirements: 9.2, 7.2_

- [ ] 14. Backup and Restore module
- [ ] 14.1 Implement Backup model and controller
  - Write `models/Backup.php` with `export()` (generates SQL dump via PDO table-by-table read) and `restore($sqlContent)` (executes within a transaction, rolls back on error)
  - Write `controllers/BackupController.php` handling backup download and restore upload
  - Write `views/backup/index.php` with backup download button and restore file upload form
  - _Requirements: 8.1, 8.2, 8.3_

- [ ]* 14.2 Write property test for backup/restore round-trip (Property 15)
  - **Property 15: Backup and restore is a round-trip**
  - **Validates: Requirements 8.1, 8.2**

- [ ]* 14.3 Write property test for invalid restore rejection (Property 16)
  - **Property 16: Invalid restore file leaves the database unchanged**
  - **Validates: Requirements 8.3**

- [ ] 15. Access control enforcement
- [ ] 15.1 Verify session guard on all routes
  - Confirm `requireAuth()` is called at the top of every controller
  - Add a route map listing all protected URLs and confirm each one redirects to login when accessed without a session
  - _Requirements: 10.1, 10.3_

- [ ]* 15.2 Write property test for unauthenticated access blocking (Property 18)
  - **Property 18: Unauthenticated access is blocked for all protected routes**
  - **Validates: Requirements 10.1, 10.3**

- [ ] 16. Final Checkpoint — Ensure all tests pass, ask the user if questions arise.
