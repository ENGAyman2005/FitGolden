# FitGolden — Authentication Architecture Specification

**Document ID:** `authentication-architecture`  
**Revision:** 1.2 (Final Technical Audit & Laravel 13 Alignment)  
**Date:** December 2, 2026  
**Target Environment:** Laravel 13 (`v13.44.1`) + React 19 (`^19.3.1`) + MariaDB `10.4.32` / MySQL 8.0+  
**Scope:** Browser-based Web Application MVP (No mobile application in MVP)  

---

## 1. Executive Summary & Architectural Selection

### 1.1 Confirmed Architectural Direction
FitGolden is an independent fitness platform consisting of a decoupled React 19 Single Page Application (SPA) frontend and a Laravel 13 REST API backend. For the MVP, there is no native mobile client or third-party public API.

To protect credentials against XSS exfiltration, simplify browser session management, and natively support optional Remember Me persistence without storing bearer tokens in `localStorage` or `sessionStorage`, the platform architecture mandates:

> `[APPROVED DECISION]` **Laravel Sanctum — Stateful SPA Cookie Authentication**  
> Authentication uses Laravel's `web` session guard (`SessionGuard`) backed by database-stored sessions (`SESSION_DRIVER=database`), encrypted `HttpOnly` cookies, `SameSite=lax`, and CSRF header/cookie validation.

### 1.2 Governance Classification
Every item in this document is explicitly labeled as:
1. `[APPROVED DECISION]`: Established in the Master PRD, approved Business Rules, or confirmed project decisions.
2. `[TECHNICAL RECOMMENDATION]`: Verified engineering recommendation compatible with the installed Laravel 13 runtime and approved constraints.
3. `[PENDING APPROVAL]`: Items still requiring explicit Owner sign-off before implementation.

---

## 2. Comparison: Sanctum SPA Cookies vs. Personal Access Tokens

`[APPROVED DECISION]` **Personal Access Tokens (PAT) are strictly excluded from the FitGolden MVP.** `personal_access_tokens` will not be created or migrated.

| Architectural Dimension | Sanctum Stateful SPA Cookies (Selected) | Personal Access Tokens (Excluded from MVP) |
| :--- | :--- | :--- |
| **Primary Client Type** | First-party browser SPA (React 19). | Native mobile apps or third-party machine clients. |
| **Credential Storage** | Encrypted `HttpOnly` browser cookies (inaccessible to JS). | `localStorage`, `sessionStorage`, or JS memory. |
| **XSS Token Theft** | **Mitigated:** JS cannot read `HttpOnly` session or recaller cookies. | **High Risk:** Any XSS allows token exfiltration. |
| **CSRF Defense** | **Required & Built-In:** Protected via `XSRF-TOKEN` cookie + `X-XSRF-TOKEN` header. | Not applicable for `Authorization: Bearer`. |
| **Backend State** | Laravel `SessionGuard` (`web`) + MySQL `sessions` table. | `personal_access_tokens` lookup per request. |
| **Remember Me Support** | **Native:** Built into `SessionGuard` via `users.remember_token` + encrypted recaller cookie. | Requires custom refresh-token or long-lived token machinery. |

---

## 3. Local Development & Production Hostname Configuration

### 3.1 Strict Hostname Consistency (`localhost`)
`[TECHNICAL RECOMMENDATION]` To allow first-party cookie sharing between the React SPA and Laravel API during local development, **both applications must use `localhost` consistently**:

- **Frontend Origin:** `http://localhost:5173`
- **Backend Origin:** `http://localhost:8000`

> [!CAUTION]
> **Never mix `localhost` and `127.0.0.1`:** Browsers treat `localhost` and `127.0.0.1` as distinct hostnames/origins and do **not** share cookies across them. A session or `XSRF-TOKEN` cookie set by `http://127.0.0.1:8000` will not be stored/sent for requests from `http://localhost:5173` (or vice versa), breaking Sanctum SPA authentication and CSRF validation. Note that the initial Phase 5 scaffolding used `127.0.0.1:8000` for `VITE_API_BASE_URL` and `APP_URL`; those must be aligned to `localhost` when Phase 7 (Authentication Implementation) begins.

### 3.2 Target Configuration Parameters
- **`backend/config/cors.php` (Target for Phase 7):**
  ```php
  'paths' => ['api/*', 'sanctum/csrf-cookie'],
  'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
  'allowed_origins' => array_values(array_filter([
      env('FRONTEND_URL', 'http://localhost:5173'),
  ])),
  'allowed_origins_patterns' => [],
  'allowed_headers' => ['*'],
  'exposed_headers' => [],
  'max_age' => 0,
  'supports_credentials' => true, // Mandatory for Sanctum SPA cookies
  ```
  *(Note: In the current pre-auth codebase, `supports_credentials` remains `false` until Sanctum authentication is implemented.)*

- **`backend/.env` (Local Development Target):**
  ```env
  APP_URL=http://localhost:8000
  FRONTEND_URL=http://localhost:5173
  SANCTUM_STATEFUL_DOMAINS=localhost:5173
  SESSION_DRIVER=database
  SESSION_LIFETIME=120
  SESSION_EXPIRE_ON_CLOSE=false
  SESSION_DOMAIN=null
  SESSION_SECURE_COOKIE=false
  ```

- **`backend/.env` (Future Production Target):**
  Both SPA and API must be deployed under the same registrable parent domain (e.g., `app.fitgolden.com` and `api.fitgolden.com`):
  ```env
  APP_URL=https://api.fitgolden.com
  FRONTEND_URL=https://app.fitgolden.com
  SANCTUM_STATEFUL_DOMAINS=app.fitgolden.com
  SESSION_DRIVER=database
  SESSION_LIFETIME=120
  SESSION_EXPIRE_ON_CLOSE=false
  SESSION_DOMAIN=.fitgolden.com
  SESSION_SECURE_COOKIE=true
  ```

- **Frontend Client Requirement:**
  Every request (`fetch` with `credentials: 'include'`, or Axios with `withCredentials = true` and `withXSRFToken = true`) must include credentials and read `XSRF-TOKEN` to send `X-XSRF-TOKEN` on mutating requests (`POST`, `PUT`, `PATCH`, `DELETE`).

### 3.3 Cookie Security Attributes

| Cookie Attribute | Production Setting | Local Dev Setting | Purpose |
| :--- | :---: | :---: | :--- |
| **`HttpOnly`** | `true` | `true` | Blocks JS access (`document.cookie`) to session & recaller cookies (XSS mitigation). (`XSRF-TOKEN` is intentionally non-`HttpOnly` so the SPA can copy it into `X-XSRF-TOKEN`.) |
| **`Secure`** | `true` | `false` | Forces HTTPS-only cookie transmission in production (`BR-SEC-010`). |
| **`SameSite`** | `'lax'` | `'lax'` | Blocks cross-site state-changing subrequests while preserving top-level navigation. |
| **`Domain`** | `'.fitgolden.com'` | `null` | Shares cookies across `app.` and `api.` subdomains in production; host-only `localhost` in local dev. |
| **`Path`** | `'/'` | `'/'` | Scopes cookies to the full site path. |

---

## 4. End-to-End Sanctum SPA Authentication Lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor User as User (Browser)
    participant SPA as React 19 SPA (http://localhost:5173)
    participant API as Laravel 13 API (http://localhost:8000)
    participant DB as MariaDB (sessions & users)

    Note over SPA,API: 1. CSRF Cookie Initialization
    SPA->>API: GET /sanctum/csrf-cookie (credentials: include)
    API-->>SPA: 204 No Content + Set-Cookie: XSRF-TOKEN & session cookie

    Note over SPA,API: 2. Login
    User->>SPA: Enters Egyptian phone, password, optional Remember Me
    SPA->>API: POST /api/auth/login (Header: X-XSRF-TOKEN, credentials: include)
    API->>API: Normalize phone (+201...) & check 3-tier Rate Limiter / Turnstile
    API->>DB: Verify hash + account_status == 'active'
    API->>DB: Regenerate session ID; write row in `sessions`<br/>If remember=true: set `users.remember_token` (60-char plaintext)
    API-->>SPA: 200 OK + Set-Cookie: session cookie (HttpOnly)<br/>+ optional encrypted `remember_web_*` cookie (43,200 mins)

    Note over SPA,API: 3. Authenticated SPA Requests
    SPA->>API: GET /api/client/workouts/today (credentials: include)
    API->>DB: Read `sessions` row -> load `user` -> check `EnsureAccountIsActive` + role
    API-->>SPA: 200 OK

    Note over SPA,API: 4. Normal Logout
    SPA->>API: POST /api/auth/logout (Header: X-XSRF-TOKEN)
    API->>DB: Auth::guard('web')->logout() rotates `users.remember_token`,<br/>clears current session & queues forget for recaller cookie;<br/>$request->session()->invalidate() deletes current `sessions` row
    API-->>SPA: 200 OK (Expired session & recaller cookies on current browser)
```

---

## 5. Primary Credential, Phone Normalization & Password Policy

### 5.1 Phone Number Validation & Normalization (`BR-AUTH-002`, `BR-AUTH-003`)
- `[APPROVED DECISION]` **Canonical Egyptian Mobile Format:**
  - All roles (`owner`, `coach`, `client`) log in with phone number and password (no email login in MVP).
  - Before validation, uniqueness checks, or credential lookup:
    1. Convert Arabic-Indic (`٠-٩`) and Eastern Arabic-Indic numerals to ASCII `0-9`.
    2. Strip spaces, hyphens, and formatting characters (preserving leading `+`).
    3. Normalize local format `01[0125]XXXXXXXX` or `201[0125]XXXXXXXX` to canonical `+201[0125]XXXXXXXX`.
    4. Validate strictly against `/^\+201[0125][0-9]{8}$/`.
  - `users.phone` enforces global uniqueness across all roles via `UNIQUE KEY uq_users_phone (phone)`.
- `[APPROVED DECISION]` **Generic Login Errors (`BR-AUTH-011`):**
  - Failed login attempts return a uniform generic error without disclosing whether the phone number is registered (registration duplicate checks remain the single documented exception under `BR-AUTH-003`).

### 5.2 Password Storage & Validation (`BR-AUTH-014`, `BR-AUTH-015`)
- `[APPROVED DECISION]` Passwords are hashed using Bcrypt (`BCRYPT_ROUNDS=12`) or Argon2id and never stored in plaintext.
- `[TECHNICAL RECOMMENDATION]` Minimum 8 characters and rejection of compromised passwords (`Password::min(8)->uncompromised()`).
- `[APPROVED DECISION]` Password changes by an authenticated user require verifying the current password (`BR-AUTH-012`).

---

## 6. Verified Remember Me & `SessionGuard` Behavior (Laravel `v13.44.1`)

Verified directly against `backend/vendor/laravel/framework/src/Illuminate/Auth/SessionGuard.php` and `AuthManager.php`.

### 6.1 Recaller Storage & Cookie Security
- **Database Column (`users.remember_token`):**
  - When logging in with `$remember = true`, Laravel generates a cryptographically random 60-character string (`Str::random(60)`) and stores that **plaintext token** in `users.remember_token`. It is **not** hashed in the database.
- **Recaller Cookie (`remember_web_{hash}`):**
  - Constructed by `SessionGuard::queueRecallerCookie()` (`SessionGuard.php:632-639`) as:
    $$\texttt{\{user\_id\}|\{remember\_token\}|\{password\_hash\_hmac\}}$$
  - Here, `{password_hash_hmac}` is an integrity HMAC (`hash_hmac('sha256', $passwordHash, $hashKey)`) produced by `SessionGuard::hashPasswordForCookie()` using `app.key` (`AuthManager.php:135`). It is a password-hash integrity check — **not** the remember token itself.
  - Laravel's `EncryptCookies` middleware encrypts and authenticates (MACs) the entire `remember_web_*` cookie value using `APP_KEY`, so the browser never receives plaintext tokens or user IDs.

### 6.2 Customizing Remember Me Lifetime (30 Days)
- In `SessionGuard.php` (line 62), the default `$rememberDuration` is `576000` minutes (400 days, commonly referred to as Laravel's 5-year/multi-year legacy recaller window).
- Verified in `AuthManager::createSessionDriver()` (`AuthManager.php:147-149`), Laravel 13 officially supports configuring this per guard via `config/auth.php`:
  ```php
  // backend/config/auth.php
  'guards' => [
      'web' => [
          'driver' => 'session',
          'provider' => 'users',
          'remember' => (int) env('AUTH_REMEMBER_DURATION', 43200), // 30 days = 43,200 minutes
      ],
  ],
  ```
- `[APPROVED DECISION]` FitGolden adopts **30 days (`43200` minutes)** using this native Laravel 13 guard setting (no invented config keys or custom guard subclasses).

### 6.3 Exact Behavior of `SessionGuard::logout()` (Normal Logout)
Inspected in `SessionGuard::logout()` (`SessionGuard.php:672-693`):
1. **Current Session Termination:** `$this->clearUserDataFromStorage()` removes the auth session key, and `$request->session()->invalidate()` regenerates/destroys the current session row in `sessions`.
2. **Current Browser Recaller Clearing:** `clearUserDataFromStorage()` unqueues and queues an expired cookie (`forget()`) for `remember_web_*` on the current browser.
3. **Global Remember-Token Rotation:** Lines 678–680 execute:
   ```php
   if (! is_null($this->user) && ! empty($user->getRememberToken())) {
       $this->cycleRememberToken($user);
   }
   ```
   This writes a **new** random string to `users.remember_token` in MySQL.
4. **Effect on Other Devices:**
   - Active `sessions` rows belonging to **other browsers/devices are NOT deleted** by normal logout; those devices continue operating until their existing session expires or is invalidated.
   - However, because `users.remember_token` was globally rotated in the database, **old Remember Me (`remember_web_*`) cookies on all other devices are invalidated** and will fail `hash_equals()` once their current session expires.
   - *(Note: `SessionGuard::logoutCurrentDevice()` exists in Laravel if a multi-device UX were ever requested without rotating `remember_token`, whereas standard `logout()` always rotates `remember_token` globally.)*

### 6.4 Required Remember Me Verification Tests (To Be Written in Phase 7)
Do not create or run tests now; Phase 7 test suite must verify:
1. **Configuration & Lifetime Check:** Assert `config('auth.guards.web.remember') === 43200` and the `remember_web_*` cookie returned on login with `remember: true` has `Max-Age` / `Expires` matching `43200` minutes (~30 days).
2. **Session Restoration via Valid Recaller:** Authenticate with `remember: true`, delete or expire the server-side `sessions` row (and/or simulate > 120 minutes idle session expiry) while keeping the encrypted `remember_web_*` cookie, send a protected GET request, and assert `200 OK`, fresh session creation, and `Auth::guard('web')->viaRemember() === true`.
3. **Global Recaller Invalidation on Normal Logout:** Capture the `remember_web_*` cookie on Device A, call `POST /api/auth/logout` from Device B (with active `remember_token`), expire Device A's session, replay Device A's old `remember_web_*` cookie without session, and assert `401 Unauthenticated`.
4. **Password Change & Deactivation Recaller Invalidation:** Confirm rotating `remember_token` on password change and deactivation also rejects previously issued `remember_web_*` cookies with `401` / `403`.

---

## 7. Session Expiration & Garbage Collection Behavior

Verified directly in `StartSession.php` (`lines 118, 169-190`), `DatabaseSessionHandler.php` (`lines 115-144, 299-302`), and `backend/config/session.php`.

```env
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_EXPIRE_ON_CLOSE=false
```

### 7.1 Browser Cookie Expiration vs. Server-Side Expiration & Garbage Collection
- **Browser Session Cookie (`SESSION_EXPIRE_ON_CLOSE=false`):**
  - Laravel issues the session cookie with an explicit `Expires` timestamp `now() + 120 minutes` (`config('session.lifetime')`).
  - Because `expire_on_close` is `false`, the browser stores the cookie on disk and preserves it across browser restarts until the 120-minute expiration timestamp (or manual clearing).
  - Setting `SESSION_EXPIRE_ON_CLOSE=true` would instead omit `Max-Age`/`Expires`, causing the browser to discard the session cookie immediately upon closing the browser process.
- **Server-Side Logical Expiration (`DatabaseSessionHandler::read()`):**
  - On every request, `DatabaseSessionHandler::expired($session)` compares `$session->last_activity < Carbon::now()->subMinutes(120)->getTimestamp()`.
  - Once 120 minutes have elapsed without activity, `read()` immediately rejects the session logically and returns `''` (empty session), even if the database row still exists.
- **Probabilistic Garbage Collection (`StartSession::collectGarbage()`):**
  - Physical row deletion (`DELETE FROM sessions WHERE last_activity <= ...`) is **NOT guaranteed to occur at the exact 120-minute boundary**.
  - Instead, `StartSession` executes `DatabaseSessionHandler::gc()` only when a request wins the lottery configured in `config/session.php` (`'lottery' => [2, 100]`, i.e., a **2% probability per request**).
  - Thus, an expired `sessions` row may remain physically in MySQL after 120 minutes until a later request hits the 2% sweep lottery, while already being treated as expired by `read()`.

### 7.2 Complete Expiration & Lifecycle Scenario Matrix (`SESSION_LIFETIME=120`, `SESSION_EXPIRE_ON_CLOSE=false`, Remember = `43200` min)

| Scenario | Browser Session Cookie | Browser Recaller Cookie | `sessions` Table Row | Resulting Behavior on Next Request |
| :--- | :--- | :--- | :--- | :--- |
| **1. Normal Login (No Remember Me)** | Present (`Expires = +120m`, refreshed per response). | None. | Present (`last_activity` < 120m). | **200 OK.** Authenticated via `sessions`. |
| **2. Login With Remember Me** | Present (`Expires = +120m`). | Present (`Expires = +30d`, encrypted). | Present (`last_activity` < 120m). | **200 OK.** Authenticated via `sessions`. |
| **3. Browser Restart (Idle < 120m)** | Preserved on disk (`expire_on_close=false`). | Preserved if Remember Me used. | Still valid (`last_activity` < 120m). | **200 OK.** Remains logged in seamlessly. |
| **4. 120m Idle Timeout (No Remember Me)** | Expired/discarded (or rejected if replayed). | None. | Logically expired (`read()` returns `''`; physically deleted on next 2% GC sweep). | **401 Unauthenticated.** User must log in again. |
| **5. 120m Idle Timeout (With Remember Me)** | Expired/absent. | **Valid** (< 30 days & matches `users.remember_token`). | Logically expired (or pruned). | **200 OK (Auto-Restored).** `SessionGuard::userFromRecaller()` verifies recaller cookie, starts a new session row in `sessions`, and issues a fresh session cookie. |
| **6. Expired Session & Expired/Rotated Recaller** | Expired. | Expired (> 30 days) or mismatched after rotation. | Expired / absent. | **401 Unauthenticated.** Full login required. |

---

## 8. Session Termination Lifecycles

| Event | Current Session | Other Active Sessions | `users.remember_token` | `users.account_status` | Required Backend Behavior |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Normal Logout** | **Terminated** | Preserved (until idle expiry) | **Rotated** (`logout()` cycles token, invalidating old recallers on all devices) | `active` | `Auth::guard('web')->logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`. |
| **Logout All Devices** | **Terminated** | **Terminated** | **Rotated** (`Str::random(60)`) | `active` | Delete ALL rows in `sessions` where `user_id = $user->id`, rotate `remember_token`, invalidate current session & clear cookies. |
| **Password Change (`BR-AUTH-013`)** | **Preserved** *(recommended UX; see note)* | **Terminated** | **Rotated** (`Str::random(60)`) & re-queue recaller if active on current device | `active` | Update `password` & `password_changed_at = now()`, rotate `remember_token`, `DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentId)->delete()`. *(Note: `BR-AUTH-013` specifies ending other sessions; preserving current session is recommended).* |
| **Account Deactivation (`BR-AUTH-017`, `BR-ROLE-005`)** | **Terminated** | **Terminated** | **Rotated** (`Str::random(60)`) | **`deactivated`** | Set `account_status = 'deactivated'`, `deactivated_at = now()`, delete ALL `sessions` for `user_id`, rotate `remember_token`. Subsequent logins are refused; active requests fail in `EnsureAccountIsActive` with `403`. |
| **Owner-Assisted Password Reset (`BR-AUTH-016`, `AUTH-11`)** | **Terminated** | **Terminated** | **Rotated** (`Str::random(60)`) | **`active` (UNCHANGED)** | **Do NOT deactivate the account.** Set temporary password hash, `must_change_password = true`, `password_changed_at = now()`, rotate `remember_token`, delete ALL `sessions` for `user_id`, write `audit_logs`. User logs in with temporary password and is forced to change it before accessing dashboards. |

---

## 9. Layered Rate Limiting & CAPTCHA Protection (`BR-SEC-001`, `BR-SEC-003`)

To enforce `BR-SEC-003` (default 5 failed login attempts per 15 minutes, then 15-minute lock) without enabling an attacker to lock out a known user account from a remote IP (Account Lockout DoS):

1. **Tier 1 — Phone + IP Composite Limiter (`login:phone_ip:{sha256(normalized_phone|ip)}`):**
   - Limit: **5 failed attempts per 15 minutes**, triggering a **15-minute lockout** for that `(phone, IP)` pair (`BR-SEC-003`).
   - Result: Protects against targeted password guessing from an IP while leaving the legitimate user able to log in from their own network/IP.
2. **Tier 2 — IP-Level Global Velocity Limiter (`login:ip:{ip}`):**
   - Limit: **20 failed attempts per 15 minutes** per IP across *all* phone numbers.
   - Result: Stops horizontal credential-stuffing / enumeration sweeps from a single source IP.
3. **Tier 3 — Distributed Phone Attack Defense (`login:phone:{sha256(normalized_phone)}`):**
   - Trigger: **10 failed attempts within 15 minutes** across multiple distinct IPs for the same phone number.
   - Action: **Do NOT hard-lock the account.** Instead, require valid backend **Cloudflare Turnstile** verification on login requests for that phone number during the risk window (`BR-SEC-007` temporary suspicious-activity restriction), allowing the legitimate owner to sign in while blocking automated botnets.
4. **Registration (`BR-SEC-001`, `BR-SEC-004`):**
   - Always requires backend-verified Cloudflare Turnstile token + **5 registrations per hour per IP** (configurable).

---

## 10. Sanctum & Laravel 13 Middleware Architecture

### 10.1 Verified Framework State (`backend/composer.lock` & `vendor/laravel/framework`)
- **Installed Framework:** `laravel/framework` `v13.44.1`.
- **Sanctum Status:** `laravel/sanctum` is **not yet installed** in `backend/composer.json`, `backend/composer.lock`, or `backend/vendor/laravel/` (deferred to the authentication implementation phase). `composer show -a` confirms `laravel/sanctum` `v4.5.0` supports `illuminate/support ^12.0|^13.0`.
- **Current `bootstrap/app.php`:** Configures `routes/api.php`, empty `withMiddleware(...)`, and JSON exception rendering for `api/*`. `$middleware->statefulApi()` is not enabled yet.

### 10.2 Exact Laravel 13 + Sanctum Middleware Execution Flow
Inspected in `Illuminate\Foundation\Configuration\Middleware` (`Middleware.php:513-562, 685-688, 789-794`):

```text
Incoming HTTP Request to /api/* or /sanctum/csrf-cookie
 │
 ▼
[1. Global Middleware Stack] (Middleware::getGlobalMiddleware())
   ValidatePathEncoding ─▶ InvokeDeferredCallbacks ─▶ TrustProxies ─▶ HandleCors
   ─▶ PreventRequestsDuringMaintenance ─▶ ValidatePostSize ─▶ TrimStrings ─▶ ConvertEmptyStringsToNull
 │
 ▼
[2. "api" Middleware Group] (when $middleware->statefulApi() is enabled in bootstrap/app.php)
   ├── [A] Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful
   │        Checks if Origin/Referer matches config('sanctum.stateful') (SANCTUM_STATEFUL_DOMAINS).
   │        │
   │        ├── IF STATEFUL FRONTEND REQUEST (Runs Internal Pipeline):
   │        │     1. Sets $request->attributes->set('sanctum', true)
   │        │     2. EncryptCookies (decrypts session & recaller cookies; encrypts outgoing)
   │        │     3. AddQueuedCookiesToResponse (attaches queued recaller/session/XSRF cookies)
   │        │     4. StartSession (reads `sessions` row, runs 2% GC lottery, saves session)
   │        │     5. CSRF Validation Middleware (validates X-XSRF-TOKEN on POST/PUT/PATCH/DELETE)
   │        │     6. AuthenticateSession (if configured in config/sanctum.php)
   │        │
   │        └── IF NOT MATCHING STATEFUL DOMAIN:
   │              Passes straight through without starting sessions or CSRF checks.
   │
   ├── [B] throttle:{apiLimiter} (if $middleware->throttleApi() configured)
   └── [C] Illuminate\Routing\Middleware\SubstituteBindings
 │
 ▼
[3. Route-Level Middleware (Protected SPA API Routes)]
   ├── [D] auth:sanctum
   │        Checks config('sanctum.guard') = ['web'] (SessionGuard: session user_id or recaller cookie).
   │        Aborts with HTTP 401 JSON if unauthenticated.
   ├── [E] App\Http\Middleware\EnsureAccountIsActive (Custom)
   │        Defensive null check (!$request->user() -> 401); verifies account_status === 'active'.
   │        If 'deactivated': logs out, invalidates session, returns HTTP 403 (ACCOUNT_DEACTIVATED).
   └── [F] App\Http\Middleware\EnsureUserHasRole:{owner|coach|client} (Custom)
            Verifies authenticated user's role matches the workspace boundary.
```

### 10.3 Laravel 13 CSRF Middleware & Sanctum Compatibility Note
- In Laravel 13 (`v13.44.1`), the `web` middleware group uses `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` (`Middleware.php:552`). The legacy class `Illuminate\Foundation\Http\Middleware\ValidateCsrfToken` still exists as a `@deprecated` subclass extending `PreventRequestForgery` (`ValidateCsrfToken.php:8`).
- In `laravel/sanctum` `4.x`, `EnsureFrontendRequestsAreStateful::frontendMiddleware()` resolves the CSRF middleware from `config/sanctum.php`:
  - Older `4.x` releases read `config('sanctum.middleware.validate_csrf_token', ValidateCsrfToken::class)`.
  - Newer `4.x` releases (PR #589) updated the key/default to `config('sanctum.middleware.prevent_request_forgery', PreventRequestForgery::class)`.
- **Smallest Safe Solution (Zero Package Modification):**
  1. Never duplicate `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, or `PreventRequestForgery` manually inside the `api` middleware group in `bootstrap/app.php` — `$middleware->statefulApi()` delegates all of those to `EnsureFrontendRequestsAreStateful`.
  2. When installing `laravel/sanctum` in Phase 7 and publishing `config/sanctum.php`, verify the published key in `vendor/laravel/sanctum/src/Http/Middleware/EnsureFrontendRequestsAreStateful.php` and configure `PreventRequestForgery::class` under the matching key (`prevent_request_forgery` or `validate_csrf_token`); even if a release falls back to `ValidateCsrfToken`, it remains binary-compatible in Laravel 13 because `ValidateCsrfToken extends PreventRequestForgery`.

---

## 11. Security Threat Matrix

| Threat Vector | Mitigation in Finalized Architecture |
| :--- | :--- |
| **XSS Token Theft** | Session and recaller cookies are `HttpOnly`; no bearer tokens exist in JS storage. |
| **CSRF Attacks** | `PreventRequestForgery` (via Sanctum stateful pipeline) verifies `X-XSRF-TOKEN`; `SameSite=lax`. |
| **Session Fixation** | `$request->session()->regenerate()` executes on login, issuing a new ID in `sessions`. |
| **Brute-Force / DoS Lockout** | 3-tier rate limiter (`phone+IP` lock, `IP` global limit, `phone` distributed Turnstile challenge). |
| **Remember Me Hijacking** | Recaller cookie encrypted/authenticated with `APP_KEY`, capped at 30 days, and rotated on logout/password change/deactivation. |
| **Deactivated / Reset Ghost Access** | All `sessions` deleted + `remember_token` rotated + `EnsureAccountIsActive` checks `account_status` on every request. |
| **Cross-Role Escalation** | Route-group `EnsureUserHasRole` middleware + Eloquent Policies (`BR-ROLE-003`). |

---

## 12. Decisions & Governance Summary

| Item | Specification | Governance Status |
| :--- | :--- | :--- |
| **Auth Mechanism** | Laravel Sanctum Stateful SPA Cookie Auth (`auth:sanctum`, `guard => ['web']`, no PATs). | `[APPROVED DECISION]` |
| **Login Identifier** | Canonical Egyptian mobile phone `+201[0125]XXXXXXXX` (no email login/recovery). | `[APPROVED DECISION]` |
| **Session Storage & Drivers** | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_EXPIRE_ON_CLOSE=false`. | `[APPROVED DECISION]` |
| **Remember Me Duration** | 30 days (`'remember' => 43200` in `config/auth.php`). | `[APPROVED DECISION]` |
| **Local Hostname Alignment** | Standardize on `http://localhost:5173` & `http://localhost:8000` in Phase 7. | `[TECHNICAL RECOMMENDATION]` |
| **Anti-Bot Verification** | Cloudflare Turnstile for registration & Tier 3 distributed login challenges. | `[APPROVED DECISION]` |
