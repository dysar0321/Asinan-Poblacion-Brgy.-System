# Requirements Document

## Introduction

A web-based Barangay Resident Information and Certificate Issuance System designed to replace manual record-keeping at the barangay office. The system digitalizes resident and household records, automates certificate generation, and provides administrative tools including reporting, backups, and configurable barangay settings. It runs locally on a single office computer using PHP, MySQL, and a standard web browser.

## Glossary

- **System**: The Barangay Resident Information and Certificate Issuance System
- **Administrator**: An authorized barangay personnel who logs into the system to manage records and issue certificates
- **Resident**: An individual registered in the barangay's records with personal demographic information
- **Household**: A group of residents sharing the same dwelling, with a designated household head and members
- **Certificate**: An official barangay document issued to a resident (Barangay Clearance, Certificate of Residency, Certificate of Indigency)
- **Certificate Number**: A sequential identifier assigned to each certificate, unique per certificate type, reset annually
- **PWD**: Person with Disability — a resident tagged as having a disability
- **Senior Citizen**: A resident aged 60 years or older
- **Solo Parent**: A resident tagged as a solo parent
- **Dashboard**: The main summary view displaying key statistics after login
- **Report**: A generated list or summary of resident, household, or certificate data intended for printing or review
- **Backup**: A full SQL dump export of the database used for disaster recovery
- **Barangay Settings**: Configurable information about the barangay displayed on certificates and reports (name, logo, captain, secretary)
- **XAMPP**: A local server software stack (Apache + MySQL + PHP) used to run the system offline

---

## Requirements

### Requirement 1: User Authentication

**User Story:** As an administrator, I want to securely log in and manage my credentials, so that only authorized personnel can access the system.

#### Acceptance Criteria

1. WHEN a user submits a valid username and password, THE System SHALL grant access and redirect to the Dashboard.
2. WHEN a user submits an invalid username or password, THE System SHALL reject the login attempt and display an error message.
3. WHEN an authenticated administrator submits a new password through the change password form, THE System SHALL update the stored password using a secure hash.
4. WHEN an authenticated administrator clicks logout, THE System SHALL terminate the session and redirect to the login page.
5. WHILE a session is inactive beyond the configured timeout period, THE System SHALL automatically invalidate the session and require re-authentication.

---

### Requirement 2: Dashboard

**User Story:** As an administrator, I want to see a summary of key barangay statistics on the dashboard, so that I can quickly assess the current state of residents and recent activity.

#### Acceptance Criteria

1. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display the total number of registered residents.
2. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display the total number of registered households.
3. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display a breakdown of the resident population by sex (male and female counts).
4. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display the count of residents tagged as Senior Citizens.
5. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display the count of residents tagged as PWD.
6. WHEN an authenticated administrator accesses the Dashboard, THE System SHALL display a list of the most recent certificate issuances.

---

### Requirement 3: Resident Management

**User Story:** As an administrator, I want to add, edit, delete, search, and view residents, so that the barangay maintains accurate and up-to-date personal records.

#### Acceptance Criteria

1. WHEN an administrator submits a new resident form with all required fields, THE System SHALL create and persist a new resident record.
2. WHEN an administrator submits an edited resident form, THE System SHALL update the existing resident record with the new values.
3. WHEN an administrator confirms deletion of a resident, THE System SHALL permanently remove the resident record and any associated household membership.
4. WHEN an administrator submits a search query, THE System SHALL return all residents whose names or addresses match the query.
5. WHEN an administrator views a resident profile, THE System SHALL display all stored fields including full name, birthdate, automatically calculated age, sex, civil status, address, contact number, occupation, citizenship, voter status, Senior Citizen tag, PWD tag, and Solo Parent tag.
6. WHEN a resident's birthdate is saved, THE System SHALL compute and display the resident's current age based on the difference between the birthdate and the current date.

---

### Requirement 4: Household Management

**User Story:** As an administrator, I want to create household records and assign residents to households, so that the barangay can track family units and their members.

#### Acceptance Criteria

1. WHEN an administrator creates a new household record, THE System SHALL persist the household with a designated household head selected from existing residents.
2. WHEN an administrator adds a resident to a household, THE System SHALL associate that resident as a member of the specified household.
3. WHEN an administrator views the household list, THE System SHALL display all households with their household head and member count.
4. IF a household head resident is deleted, THEN THE System SHALL require the administrator to reassign the household head before the deletion completes.

---

### Requirement 5: Certificate Issuance

**User Story:** As an administrator, I want to generate and print official barangay certificates for residents, so that certificate requests are handled quickly and consistently.

#### Acceptance Criteria

1. WHEN an administrator issues a certificate for a resident, THE System SHALL populate the certificate with the resident's stored information automatically.
2. WHEN a certificate is issued, THE System SHALL assign a certificate number that is sequential per certificate type and resets at the start of each calendar year.
3. WHEN a certificate is issued, THE System SHALL record the date of issuance and the stated purpose provided by the administrator.
4. WHEN an administrator requests to print a certificate, THE System SHALL render a print-ready format suitable for direct browser printing or PDF output.
5. WHEN an administrator selects a previously issued certificate, THE System SHALL allow it to be reprinted with its original certificate number and issuance date.
6. THE System SHALL support issuance of the following certificate types: Barangay Clearance, Certificate of Residency, and Certificate of Indigency.

---

### Requirement 6: Certificate Records

**User Story:** As an administrator, I want to view, search, and review the history of issued certificates, so that I can track and audit all certificate transactions.

#### Acceptance Criteria

1. WHEN an administrator opens the Certificate Records section, THE System SHALL display a list of all previously issued certificates with certificate number, resident name, certificate type, date issued, and purpose.
2. WHEN an administrator searches certificate records by resident name or certificate number, THE System SHALL return all matching records.
3. WHEN an administrator views a specific certificate record, THE System SHALL display the full certificate details and provide a reprint option.

---

### Requirement 7: Reports

**User Story:** As an administrator, I want to generate printable reports of residents, households, and certificate issuances, so that I can provide official summaries to barangay officials.

#### Acceptance Criteria

1. WHEN an administrator generates a report, THE System SHALL produce a printable list based on the selected report type: Resident List, Household List, Senior Citizen List, PWD List, Solo Parent List, or Certificate Issuance Report.
2. WHEN a report is rendered, THE System SHALL include the barangay name, barangay logo, and current date in the report header.
3. WHEN an administrator prints a report, THE System SHALL render the report in a print-ready format suitable for browser printing.

---

### Requirement 8: Database Backup and Restore

**User Story:** As an administrator, I want to export and restore the database, so that resident data is protected against loss or hardware failure.

#### Acceptance Criteria

1. WHEN an administrator initiates a database backup, THE System SHALL generate and deliver a downloadable SQL dump file containing all current data.
2. WHEN an administrator uploads a valid SQL dump file and confirms a restore, THE System SHALL replace the current database contents with the data from the uploaded file.
3. IF an uploaded restore file is invalid or cannot be parsed, THEN THE System SHALL reject the restore operation and display an error message without modifying the existing database.

---

### Requirement 9: Barangay Settings

**User Story:** As an administrator, I want to configure barangay information, so that certificates and reports display accurate and official barangay details.

#### Acceptance Criteria

1. WHEN an administrator saves updated barangay settings, THE System SHALL persist the new values for barangay name, barangay logo, barangay captain name, and barangay secretary name.
2. WHEN a certificate or report is generated, THE System SHALL use the current saved barangay settings to populate the header and signature fields.
3. WHEN an administrator uploads a barangay logo image, THE System SHALL store the image and use it in certificate and report headers.

---

### Requirement 10: Data Privacy and Access Control

**User Story:** As a barangay administrator, I want resident data to be stored and accessed securely, so that the system complies with data privacy obligations under RA 10173.

#### Acceptance Criteria

1. THE System SHALL restrict all data access and modification operations to authenticated sessions only.
2. WHEN storing administrator passwords, THE System SHALL apply a one-way cryptographic hash function before persisting the value.
3. THE System SHALL store sensitive resident tags (PWD, Solo Parent) only for authenticated administrators to view.
