# Route Map — Barangay Resident Information & Certificate Issuance System

Generated as part of Task 15.1 — Session Guard Verification  
Requirements verified: **10.1** (restrict all data access to authenticated sessions), **10.3** (sensitive tags accessible to authenticated admins only)

---

## Session Guard Mechanism

Authentication is enforced at **two independent layers**:

### Layer 1 — Global guard in `index.php`
```php
// index.php (lines ~30–37)
$publicPages = ['auth'];

if (!in_array($page, $publicPages, true) && file_exists($authModelPath)) {
    require_once $authModelPath;
    Auth::requireAuth();
}
```
Any request where `?page=` is not `auth` is intercepted here before the controller is even instantiated. If no valid session exists, the user is redirected to the login page immediately.

### Layer 2 — Per-method guard inside every protected controller
Every public method of every protected controller calls `Auth::requireAuth()` as its first statement, providing defense-in-depth in case the router or autoload path is ever bypassed.

### `Auth::requireAuth()` behavior (`models/Auth.php`)
1. Checks session inactivity timeout (30 minutes). If expired → destroys session → redirects to `?page=auth&action=loginForm`.
2. Checks `$_SESSION['admin_id']` is set and non-empty. If missing → redirects to `?page=auth&action=loginForm`.
3. On pass → refreshes `$_SESSION['last_active']` timestamp.

---

## Public Routes (no authentication required)

| URL | Controller | Method | Notes |
|-----|-----------|--------|-------|
| `?page=auth&action=loginForm` | `AuthController` | `loginForm()` | Redirects to dashboard if already logged in |
| `?page=auth&action=login` | `AuthController` | `login()` | POST only; validates CSRF token |
| `?page=auth&action=logout` | `AuthController` | `logout()` | Destroys session; redirects to login |

> `AuthController` does **not** call `Auth::requireAuth()` on its public methods (`loginForm`, `login`, `logout`). This is correct by design — these are the entry points for unauthenticated users.

---

## Protected Routes (require valid session)

All routes below are guarded by **both** the global `index.php` auth check and `Auth::requireAuth()` at the top of the controller method. Accessing any of these without a session redirects to `?page=auth&action=loginForm`.

### AuthController — Authenticated actions

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=auth&action=changePasswordForm` | `AuthController` | `changePasswordForm()` | ✅ Yes |
| `?page=auth&action=changePassword` | `AuthController` | `changePassword()` | ✅ Yes |

> Note: These two methods live in `AuthController` but do require authentication. The global guard in `index.php` covers `page=auth` as a public page, so these methods correctly call `Auth::requireAuth()` themselves as a compensating control.

---

### DashboardController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=dashboard&action=index` | `DashboardController` | `index()` | ✅ Yes |

---

### ResidentController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=residents&action=index` | `ResidentController` | `index()` | ✅ Yes |
| `?page=residents&action=add` | `ResidentController` | `add()` | ✅ Yes |
| `?page=residents&action=store` | `ResidentController` | `store()` | ✅ Yes |
| `?page=residents&action=edit&id={n}` | `ResidentController` | `edit()` | ✅ Yes |
| `?page=residents&action=update` | `ResidentController` | `update()` | ✅ Yes |
| `?page=residents&action=delete` | `ResidentController` | `delete()` | ✅ Yes |
| `?page=residents&action=view&id={n}` | `ResidentController` | `view()` | ✅ Yes |

---

### HouseholdController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=households&action=index` | `HouseholdController` | `index()` | ✅ Yes |
| `?page=households&action=create` | `HouseholdController` | `create()` | ✅ Yes |
| `?page=households&action=store` | `HouseholdController` | `store()` | ✅ Yes |
| `?page=households&action=view&id={n}` | `HouseholdController` | `view()` | ✅ Yes |
| `?page=households&action=addMember` | `HouseholdController` | `addMember()` | ✅ Yes |
| `?page=households&action=removeMember` | `HouseholdController` | `removeMember()` | ✅ Yes |

---

### CertificateController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=certificates&action=issue` | `CertificateController` | `issue()` | ✅ Yes |
| `?page=certificates&action=preview` (POST) | `CertificateController` | `preview()` | ✅ Yes |
| `?page=certificates&action=finalize` (POST) | `CertificateController` | `finalize()` | ✅ Yes |
| `?page=certificates&action=index` | `CertificateController` | `index()` | ✅ Yes |
| `?page=certificates&action=detail&id={n}` | `CertificateController` | `detail()` | ✅ Yes |
| `?page=certificates&action=reprint&id={n}` | `CertificateController` | `reprint()` | ✅ Yes |
| `?page=certificates&action=reissue&id={n}` | `CertificateController` | `reissue()` | ✅ Yes |

---

### ReportController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=reports&action=index` | `ReportController` | `index()` | ✅ Yes |
| `?page=reports&action=generate&type={t}` | `ReportController` | `generate()` | ✅ Yes |

Report types (`type` param): `residents`, `households`, `senior`, `pwd`, `solo_parent`, `certificates`

---

### BackupController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=backup&action=index` | `BackupController` | `index()` | ✅ Yes |
| `?page=backup&action=download` | `BackupController` | `download()` | ✅ Yes |
| `?page=backup&action=restore` (POST) | `BackupController` | `restore()` | ✅ Yes |

---

### SettingsController

| URL | Controller | Method | requireAuth() call |
|-----|-----------|--------|--------------------|
| `?page=settings&action=index` | `SettingsController` | `index()` | ✅ Yes |
| `?page=settings&action=save` (POST) | `SettingsController` | `save()` | ✅ Yes |

---

## Summary

| Category | Count |
|----------|-------|
| Public routes (no auth needed) | 3 |
| Protected routes (auth required) | 34 |
| **Total routes** | **37** |
| Controllers with unprotected methods | **0** |

### Verification Result: ✅ PASS

- Every non-public controller method calls `Auth::requireAuth()` as its first statement.
- `index.php` provides a global auth gate as a second layer for all `$page` values not in `$publicPages`.
- `AuthController::loginForm()`, `login()`, and `logout()` are intentionally public — they are the authentication entry points.
- `AuthController::changePasswordForm()` and `changePassword()` call `Auth::requireAuth()` directly (compensating for being in the otherwise-public `auth` page namespace).
- `Auth::requireAuth()` enforces both session existence and inactivity timeout (30 min), redirecting to login on failure.
- No routes expose resident data, PWD/Solo Parent tags, certificates, reports, or backup/restore without a valid session. Requirements **10.1** and **10.3** are satisfied.
