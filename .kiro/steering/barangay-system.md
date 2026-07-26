# Barangay Resident Information & Certificate Issuance System — Project Steering

## Project Overview

A locally-hosted, offline PHP/MySQL web application for the Barangay Asinan Poblacion office.
All code lives in the `barangay-system/` directory at the workspace root.
The spec files are in `.kiro/specs/barangay-resident-system/`.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.x, no framework — plain MVC-like structure |
| Database | MySQL 8.x via PDO (never use mysqli or raw queries outside models) |
| Frontend | HTML, Tailwind CSS (`assets/css/tailwind.css` — bundled, no CDN) |
| Rich Text Editor | Quill.js 1.3.7 (`assets/js/quill.min.js` — bundled, no CDN) |
| Local Server | MAMP (Apache + MySQL + PHP) — fully offline, macOS |
| Version Control | Git → `https://github.com/dysar0321/Asinan-Poblacion-Brgy.-System.git` |

**No external CDN links anywhere in the codebase. All assets must be served from `assets/`.**

---

## Directory Structure

```
barangay-system/
├── index.php              ← front controller / router
├── config/database.php    ← PDO singleton
├── controllers/           ← one file per controller
├── models/                ← one file per model, all DB access here
├── templates/             ← hardcoded certificate master templates (developer-only)
├── views/                 ← PHP HTML views, grouped by module
├── assets/css/            ← tailwind.css, quill.snow.css
├── assets/js/             ← quill.min.js
├── assets/uploads/        ← user-uploaded images (logo, seal, signatures, photos)
└── sql/schema.sql         ← full DB schema with seed data
```

---

## Coding Conventions

- **PHP**: PSR-12 style. 4-space indentation. Strict types preferred (`declare(strict_types=1)`).
- **Models**: All database queries go in model files only. Controllers call models, never write SQL.
- **Views**: Pure PHP templates — no business logic. Use `htmlspecialchars()` on every echoed variable.
- **Controllers**: Validate input → call model → load view. Keep thin.
- **Routing**: `index.php` dispatches via `$_GET['page']` and `$_GET['action']`.
- **Session guard**: Every controller (except `AuthController`) must call `Auth::requireAuth()` at the top.
- **Flash messages**: Use the `Flash` helper for all user-facing feedback. Never echo errors directly.

---

## Security Rules — Always Enforce

1. **Passwords**: Always store with `password_hash($pass, PASSWORD_BCRYPT)`. Never store plaintext. Verify with `password_verify()`.
2. **SQL**: Always use PDO prepared statements with bound parameters. Never interpolate user input into SQL strings.
3. **XSS**: Always wrap echoed user data in `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`.
4. **CSRF**: Include a CSRF token in every POST form. Validate it server-side before processing.
5. **File uploads**: Validate MIME type using `finfo_file()`, not just extension. Only allow image types for photo/logo/seal/signature uploads. Save to `assets/uploads/` with a randomized filename.
6. **Session**: Call `session_regenerate_id(true)` after login. Implement a session timeout (default 30 minutes of inactivity).
7. **Auth gate**: No protected data should ever be accessible without a valid session — including AJAX endpoints.
8. **Error messages**: Never expose raw PHP errors or stack traces to the browser in production. Use `Flash` messages only.

---

## Database Rules

- Place `barangay-system/` inside `/Applications/MAMP/htdocs/` and access at `http://localhost:8888/barangay-system/`
- Default MAMP MySQL credentials: host `localhost`, user `root`, password `root`, port `8889`
- Use `barangay_test` as the test database name (never run tests against `barangay_db`).
- All schema changes go into `sql/schema.sql` — keep it the single source of truth.
- Use transactions for any multi-statement write operations (e.g. issue certificate + archive).

---

## Certificate Template Rules

- Master templates live in `templates/` as PHP files (`clearance.php`, `residency.php`, `indigency.php`).
- **Only the developer modifies template files.** No admin UI touches them.
- Templates use `{{PLACEHOLDER}}` tokens. Supported tokens are defined in the design doc.
- `TemplateEngine::render($type, $data)` handles all token replacement.
- Unrecognized tokens are replaced with an empty string and logged — never crash.
- Image tokens (`{{PHOTO}}`, `{{BARANGAY_LOGO}}`, `{{OFFICIAL_SEAL}}`, `{{CHAIRMAN_SIGNATURE}}`) are replaced with `<img>` tags referencing stored paths.

---

## Certificate Issuance Workflow (3 Steps)

1. **Issue form** (`?page=certificates&action=issue`) — select resident, enter request-specific fields.
2. **Editor** (`?page=certificates&action=preview` POST) — TemplateEngine renders working document, Quill.js loads it for in-app editing. Working document stored in session.
3. **Finalize** (`?page=certificates&action=finalize` POST) — edited HTML saved to `document_archives`, certificate record saved to `certificates`, print view rendered.

The master template is never modified during this flow.

---

## UI / Styling Rules

- Primary color: Tailwind `blue-400` / `blue-500` for nav, buttons, badges, card headers.
- Background: white (`bg-white`) with `gray-50` page backgrounds.
- Print layouts: use `print:` Tailwind variants to strip nav/sidebar and apply neutral black-on-white styling.
- Buttons: `bg-blue-500 hover:bg-blue-600 text-white` for primary actions. `bg-gray-200` for secondary.
- Tables: `divide-y divide-gray-200` rows, `bg-gray-50` header.
- Forms: `border border-gray-300 rounded px-3 py-2 w-full` inputs.

---

## Git Rules

- Always push to a new branch — never directly to `main` — unless explicitly instructed.
- Commit message format: `Task N: Short description of what was done`
- Stage specific files — never `git add .` blindly.
- Never commit `assets/uploads/` contents (user data). Add to `.gitignore`.
- Never commit `.env` files or credentials.

---

## Testing Rules

- Test framework: PHPUnit for unit and property-based tests.
- Test DB: `barangay_test` — seeded fresh before each test run.
- Property tests run minimum 100 iterations.
- Tag every property test: `// Feature: barangay-resident-system, Property N: description`
- Never mock DB calls to make tests pass — test against the real test database.
- Optional test tasks in `tasks.md` are marked with `*` — skip unless the user asks for them.

---

## What Not To Do

- Do not install Composer packages or npm packages without asking first.
- Do not add any CDN links (`cdn.tailwindcss.com`, `cdnjs`, etc.) — everything must work offline.
- Do not modify files in `templates/` as part of any admin-facing feature.
- Do not write SQL in controllers or views.
- Do not echo user input without `htmlspecialchars()`.
- Do not proceed to the next task automatically — stop and wait for user confirmation after each task.
