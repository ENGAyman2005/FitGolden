# FitGolden — Database Design Final Review & Architecture Alignment

**Document ID:** `database-design-final-review`  
**Revision:** 1.2 (Final Technical Audit & Schema Alignment)  
**Date:** December 2, 2026  
**Target Engine:** MariaDB `10.4.32` / MySQL 8.0+  
**Governing Documents:** Master PRD, Approved Business Rules, Database Design (`files/database-design/`), Authentication Architecture (`authentication-architecture.md`)  

---

## 1. Executive Summary & Audit Scope

This document provides the Revision 1.2 schema audit for FitGolden under the approved **Laravel Sanctum Stateful SPA Cookie Authentication** architecture (`Option A — 20 tables`).

### Key Finalizations in Revision 1.2:
1. **Confirmed 20-Table MVP Inventory (`Option A`):** **18 Core Application Domain Tables** + **2 Required Framework Tables** (`sessions`, `notifications`). Default `cache` (`cache`, `cache_locks`) and `jobs` (`jobs`, `job_batches`, `failed_jobs`) migrations are omitted because `CACHE_STORE=file` and `QUEUE_CONNECTION=sync`.
2. **Unambiguous Coach Code Governance:** Removed contradictory phrasing ("until Coach deletion") and aligned strictly with Master PRD Section 12.4.1 (`REL-01`, `REL-02`, `REL-07`), `ACCOUNT-14`, `SEC-08`, and Business Rules `BR-REL-002` / `BR-REL-003`.
3. **Relationship Termination vs. Row Deletion Clarity:** Corrected the distinction between `UPDATE status = 'terminated'` (no FK trigger; requires application-layer transaction) and physical `DELETE` (`ON DELETE SET NULL` on `workout_schedules.relationship_id`).
4. **Scoped Data Retention & Zero-Data-Loss Boundaries:** Explicitly distinguished Coach deletion, Client deletion (`BR-ACCOUNT-003` cascades workout sessions), Exercise soft archival vs. hard deletion (`BR-LIB-007`, `BR-LIB-009`), and polymorphic `notifications` cleanup.
5. **DB Constraints vs. Application-Level Business Logic:** Audited all 18 domain tables against `files/database-design/02-tables-and-columns.md`, distinguishing database-enforced constraints (including all 4 `STORED` generated-column unique indexes verified on MariaDB `10.4.32`) from rules that must be enforced in application code.

---

## 2. Reconciled Database Table Inventory (Option A — 20 Tables)

`[APPROVED DECISION]` **MVP Target = 20 Tables across 19 Migration Files:**

| Group | Tables | Count | Migration & Driver Alignment |
| :--- | :--- | :---: | :--- |
| **Core Application Domain Tables** | `users`, `coach_codes`, `join_requests`, `coach_client_relationships`, `exercises`, `exercise_media`, `workout_templates`, `workout_template_days`, `workout_template_exercises`, `workout_schedules`, `workout_schedule_days`, `workout_schedule_exercises`, `schedule_date_overrides`, `schedule_override_exercises`, `workout_sessions`, `logged_exercises`, `workout_sets`, `audit_logs` | **18** | Defined in `0001_01_01_000000_create_users_table.php` (`users`) + 17 domain migrations (`2026_12_01_000002`–`000018`). |
| **Required Framework Tables (MVP)** | `sessions`, `notifications` | **2** | `sessions` created in `0001_01_01_000000` (`SESSION_DRIVER=database`); `notifications` created in `2026_12_01_000001` (`PRD 12.10`). |
| **Optional Framework Tables (Omitted)** | *`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`* | **0 (5 omitted)** | Default `0001_01_01_000001` & `0001_01_01_000002` removed for MVP; `.env` uses `CACHE_STORE=file` and `QUEUE_CONNECTION=sync`. |
| **Excluded Auth Tables** | *`personal_access_tokens`, `password_reset_tokens`* | **0** | No PATs in web MVP; recovery is Owner-assisted (`BR-AUTH-016`). |
| **Total Resulting MVP Tables** | **18 Domain + 2 Framework** | **20** | **19 Migration Files total.** |

---

## 3. Audit of Authentication & Session Tables

### 3.1 `users` (Verified Against `02-tables-and-columns.md`)
- `[APPROVED DECISION]` **Exact Schema Compliance:** Contains `id`, `name VARCHAR(100)`, `phone VARCHAR(20) UNIQUE`, `password VARCHAR(255)`, `role ENUM('owner','coach','client')`, `account_status ENUM('active','deactivated') DEFAULT 'active'`, `must_change_password BOOLEAN DEFAULT FALSE`, `remember_token VARCHAR(100) NULL`, `deactivated_at TIMESTAMP NULL`, `password_changed_at TIMESTAMP NULL`, `created_at`, `updated_at`, plus `INDEX idx_users_role_status (role, account_status)`.
- `[APPROVED DECISION]` **No Email Column:** Phone is the sole login identifier (`BR-AUTH-002`, `BR-AUTH-003`).
- `[APPROVED DECISION]` **Client State Not Stored on `users`:** `Client Free` vs. `Client With Coach` is dynamically derived from active rows in `coach_client_relationships`, eliminating state drift.

### 3.2 `sessions`
- Standard Laravel 13 database session table (`id VARCHAR(255) PK`, `user_id BIGINT UNSIGNED NULL INDEX`, `ip_address VARCHAR(45) NULL`, `user_agent TEXT NULL`, `payload LONGTEXT`, `last_activity INT INDEX`).
- `user_id` intentionally uses a non-FK `INDEX` to prevent lock contention on concurrent session writes and allow immediate bulk purge via `DB::table('sessions')->where('user_id', ...)->delete()`.

### 3.3 Omission of `password_reset_tokens` & `personal_access_tokens`
- `[APPROVED DECISION]` Account recovery uses Owner-assisted temporary passwords (`BR-AUTH-016`, `AUTH-11`) rather than email/OTP reset tokens; `password_reset_tokens` is removed from `0001_01_01_000000_create_users_table.php`.
- `[APPROVED DECISION]` `personal_access_tokens` is excluded because the MVP uses Sanctum Stateful SPA Cookie Authentication (`guard => ['web']`) exclusively.

---

## 4. Coach Code Governance (`coach_codes`)

Aligned unambiguously with **Master PRD Section 12.4.1 (`REL-01`, `REL-02`, `REL-07`)**, **`ACCOUNT-14`**, **`SEC-08`**, and **Business Rules Section 4.3 (`BR-REL-002`, `BR-REL-003`, `BR-REL-006`)**:

1. **Fixed During Normal Operation:** Every Coach has a unique, random, readable Coach Code (`FG-7K4M2Q`) generated by an Owner action (`REL-01`). During normal operation, the code **stays fixed** (`REL-02`, `BR-REL-002`).
2. **Coaches Cannot Edit or Regenerate:** Coaches have zero permission to modify or regenerate their Coach Code (`BR-REL-002`).
3. **Owner-Only Exceptional Regeneration (`REL-07`, `BR-REL-003`, `SEC-08`):**
   - The Owner may regenerate a Coach's code as an **exceptional administrative action in response to misuse**.
   - **Historical Preservation Without Row Deletion:** When regenerated, the previous `coach_codes` row is **not deleted**; it is updated to `status = 'revoked'` and `invalidated_at = NOW()`. Its generated column `active_coach_id` automatically evaluates to `NULL`, freeing the `UNIQUE KEY uq_active_coach_code` slot so a new `'active'` `coach_codes` row can be inserted for the Coach.
   - The old code immediately stops accepting **new** Join Requests (`BR-REL-003`).
   - **Existing pending Join Requests** created with the old code (`join_requests.coach_code_id`) remain valid (`REL-07`, `BR-REL-003`).
   - Existing active coaching relationships remain unaffected (`REL-07`).
   - The Coach sees the new code on their dashboard, and every regeneration is recorded in `audit_logs` (`BR-AUDIT-001`).
4. **Deactivation vs. Deletion (`ACCOUNT-14`, `ACCOUNT-05`, `BR-REL-006`):**
   - While a Coach is deactivated, the Coach Code stays fixed in `coach_codes` (`status = 'active'`) but validation refuses new requests while `users.account_status = 'deactivated'`.
   - On permanent Coach deletion, `coach_codes` rows are physically removed via `coach_id ON DELETE CASCADE`.

---

## 5. Relationship Termination vs. Relationship Deletion

A critical distinction must be maintained between **terminating** a relationship (normal lifecycle) and **deleting** a relationship row:

| Operation | SQL Event | Does `ON DELETE SET NULL` Trigger? | Required Behavior & Governing Rules |
| :--- | :--- | :---: | :--- |
| **Relationship Termination** *(by Coach, Client, Owner, or Coach/Client Deactivation)* | `UPDATE coach_client_relationships SET status = 'terminated', ended_at = NOW(), ended_by_user_id = ?, ended_reason = ?` | **NO.** The row is updated, not deleted. | Must be executed inside an application-layer `DB::transaction()`.<br>1. `coach_client_relationships.active_client_id` automatically flips to `NULL`, dynamically returning Client to `Client Free` (`BR-REL-026`).<br>2. Former Coach loses access on the next request (`BR-REL-027`, `BR-ROLE-005`).<br>3. Application explicitly deletes `workout_schedules` where `client_id = ?` and `type = 'coach_assigned'` (removing active and any `'replaced'` coach-assigned schedules per `BR-REL-029` / `BR-SCHEDULE-010`, triggering `workout_sessions.schedule_id ON DELETE SET NULL`).<br>4. Application restores the Client's `'frozen'` `'personal'` schedule to `'active'` (`BR-SCHEDULE-015`).<br>5. Notifications dispatched per `BR-NOTIF-006`–`008`. |
| **Relationship Row Physical Deletion** *(only occurs via user hard-delete `CASCADE`)* | `DELETE FROM coach_client_relationships` *(cascaded from `users.id`)* | **YES.** `workout_schedules.relationship_id` becomes `NULL`. | When a **Coach** is hard-deleted, `workout_schedules.coach_id ON DELETE CASCADE` also deletes all schedules assigned by that Coach, while `workout_sessions.schedule_id ON DELETE SET NULL` keeps the Client's historical workout sessions intact (`BR-ACCOUNT-010`). When a **Client** is hard-deleted, `workout_sessions.client_id ON DELETE CASCADE` deletes the Client's own sessions (`BR-ACCOUNT-003`). |

> `[REQUIRES OWNER CLARIFICATION]` **Unresolved PRD Details Around Schedules During/After Termination:**
> - `BR-SCHEDULE-010` notes that when a Coach assigns a new template replacing an existing one, the `'replaced'` schedule is kept as a reference while the relationship lasts and removed when it ends, without specifying UI/API visibility of replaced schedules.
> - `BR-SCHEDULE-013` notes that retention/visibility of `'archived'` personal schedules is unspecified. No invented behavior is added in the schema; `workout_schedules.status` supports `'active'`, `'frozen'`, `'replaced'`, and `'archived'` as already designed.

---

## 6. Data Retention, Cascade Scope & Zero-Data-Loss Boundaries

Workout-history retention is **not** a blanket "nothing is ever deleted" rule; it follows exact governing boundaries:

### 6.1 Coach Deletion (`BR-ACCOUNT-009`, `BR-ACCOUNT-010`, `ACCOUNT-04` to `07`)
- **Deleted by `ON DELETE CASCADE`:** Coach's `users` row, `coach_codes`, pending `join_requests`, `coach_client_relationships`, Private Library `exercises` (`coach_id = Coach`) + `exercise_media`, `workout_templates` (+ days/exercises), and all `coach_assigned` `workout_schedules` (+ days, exercises, `schedule_date_overrides`, `schedule_override_exercises`).
- **Preserved:** Client accounts become `Client Free`; frozen `'personal'` schedules are restored (`BR-SCHEDULE-015` — executed in the Coach deletion transaction before deleting the Coach user); Client `workout_sessions` (`schedule_id -> NULL` via `ON DELETE SET NULL`), `logged_exercises` (`exercise_id -> NULL` via `ON DELETE SET NULL` with `exercise_name_snapshot` and `exercise_type_snapshot`), and `workout_sets` remain intact.

### 6.2 Client Account Deletion (`BR-ACCOUNT-002` to `BR-ACCOUNT-005`, `ACCOUNT-01` to `03`)
- **Explicit Scope Warning:** `workout_sessions.client_id -> users.id` uses `ON DELETE CASCADE` (along with `workout_schedules.client_id`, `join_requests.client_id`, and `coach_client_relationships.client_id`).
- Permanently deleting a **Client account** permanently deletes that Client's profile, personal schedules, workout sessions, logged exercises, and workout sets — matching `BR-ACCOUNT-003`. Zero-data-loss for workout history applies to **Coach deletion, relationship termination, schedule removal, and exercise archival/deletion**, **NOT** Client account deletion.

### 6.3 Exercise Archival vs. Physical Exercise Deletion (`BR-LIB-007`, `BR-LIB-009`, `LIB-11`, `LIB-13`)
- **Soft Archival (Normal Operation — `BR-LIB-007`):** Setting `exercises.is_archived = TRUE` (`archived_at = NOW()`) hides the exercise from new library pickers while keeping it linked inside existing `workout_template_exercises`, `workout_schedule_exercises`, `schedule_override_exercises`, and `logged_exercises`.
- **Hard Deletion (`BR-LIB-009`):** Permitted *only* when (a) nothing references the exercise, or (b) the owning Coach account is permanently deleted.
  - Because `workout_template_exercises.exercise_id`, `workout_schedule_exercises.exercise_id`, and `schedule_override_exercises.exercise_id` use **`ON DELETE CASCADE`** (specifically chosen to avoid `MySQL Error 1451` `RESTRICT` deadlocks during Coach account deletion), **an unguarded hard `DELETE` on `exercises` would cascade-delete planned template/schedule/override items!**
  - `logged_exercises.exercise_id` uses **`ON DELETE SET NULL`** so historical workout logs survive with immutable `exercise_name_snapshot` and `exercise_type_snapshot` (`BR-TRACK-017`).
  - Therefore, an **application-level deletion guard** (`BR-LIB-009`) MUST block standalone physical `DELETE` of an `Exercise` whenever any template, schedule, or override row references it (and `[REQUIRES OWNER CLARIFICATION]` whether historical `logged_exercises` references also block standalone physical deletion per `BR-LIB-009`'s noted exception).

### 6.4 Polymorphic `notifications` Behavior on User Deletion
- Laravel's `notifications` table uses a polymorphic pair (`notifiable_type VARCHAR(255)`, `notifiable_id BIGINT UNSIGNED`) with **no SQL foreign key**.
- Deleting a `users` row does **not** automatically cascade-delete rows in `notifications`.
- `[TECHNICAL RECOMMENDATION]` Every user deletion path (`ACCOUNT-02`, `ACCOUNT-04`, `ACCOUNT-17`) — or a `User::deleting` model observer — must explicitly execute `DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $user->id)->delete()` inside the deletion transaction so orphaned notification payloads are not left behind.

---

## 7. Complete Schema Audit: DB Constraints vs. Application Logic

### 7.1 Generated Columns Compatibility (MariaDB `10.4.32` & Laravel 13)
All 4 single-active-entity invariants from `files/database-design/02-tables-and-columns.md` use `STORED` generated columns + `UNIQUE` indexes:

| Table | Generated Column | Expression (ANSI SQL `CASE WHEN`) | Unique Index Enforced |
| :--- | :--- | :--- | :--- |
| `coach_codes` | `active_coach_id` | `CASE WHEN status = 'active' THEN coach_id ELSE NULL END` | Max 1 `'active'` code per Coach |
| `join_requests` | `pending_client_id` | `CASE WHEN status = 'pending' THEN client_id ELSE NULL END` | Max 1 `'pending'` Join Request per Client |
| `coach_client_relationships` | `active_client_id` | `CASE WHEN status = 'active' THEN client_id ELSE NULL END` | Max 1 `'active'` Coach relationship per Client |
| `workout_schedules` | `active_client_id` | `CASE WHEN status = 'active' THEN client_id ELSE NULL END` | Max 1 `'active'` Schedule per Client |

- **Verified Live on Host MariaDB `10.4.32` + Laravel 13:** Using Blueprint `$table->unsignedBigInteger(...)->storedAs("CASE WHEN ... THEN ... ELSE NULL END")->nullable()` + `$table->unique(...)` compiles cleanly without raw SQL statements. (Note: `CASE WHEN ...` is preferred over `IF(...)` in `02-tables-and-columns.md` for standard ANSI SQL compatibility across MySQL 8.0 and MariaDB 10.4.32.)

### 7.2 Strict Boundary: Database-Enforced Constraints vs. Application-Level Rules

| Rule / Requirement | Enforced in Migration (SQL)? | Where & How Enforced |
| :--- | :---: | :--- |
| Global phone uniqueness (`BR-AUTH-003`) | **YES** | `UNIQUE KEY uq_users_phone (phone)` on `users`. |
| Max 1 active Coach Code per Coach (`BR-REL-001`) | **YES** | `coach_codes.active_coach_id` (`STORED` + `UNIQUE`). |
| Max 1 pending Join Request per Client (`BR-REL-008`) | **YES** | `join_requests.pending_client_id` (`STORED` + `UNIQUE`). |
| Max 1 active Coach relationship per Client (`BR-REL-020`) | **YES** | `coach_client_relationships.active_client_id` (`STORED` + `UNIQUE`). |
| Max 1 active workout schedule per Client (`BR-SCHEDULE-010`, `013`) | **YES** | `workout_schedules.active_client_id` (`STORED` + `UNIQUE`). |
| Unique weekday slot in templates/schedules; unique date override; unique set number | **YES** | Composite `UNIQUE` keys on `(template_id, day_of_week)`, `(schedule_id, day_of_week)`, `(schedule_id, override_date)`, `(logged_exercise_id, set_number)`. |
| Egyptian phone format validation & `+201...` normalization (`BR-AUTH-002`) | **NO** | Application Service + Laravel `FormRequest` prior to DB write/lookup. |
| 14-day Join Request auto-expiry (`BR-REL-012`) | **NO** *(column `expires_at` only)* | Scheduled command transitioning expired `'pending'` -> `'expired'` + notifications, plus query-time `expires_at > now()` check. |
| 7-day post-rejection cooldown to same Coach (`BR-REL-014`) | **NO** *(index only)* | Application query against `join_requests` (`client_id`, `coach_id`, `status='rejected'`, `status_updated_at >= now()->subDays(7)`). |
| Max 3 Join Requests per Client per day (`BR-REL-013`) | **NO** | Application rate limiter / daily query check (`[REQUIRES OWNER CLARIFICATION]` on rolling 24h vs Cairo calendar day). |
| Blocking `Client With Coach` from creating a Join Request (`BR-REL-007`) | **NO** | Application check + atomic `DB::transaction()` with `lockForUpdate()` on acceptance (`BR-REL-018`). *(DB `uq_active_relationship_client` prevents 2 active relationships, not creating a request while already active.)* |
| Role-based ownership, Private Library isolation, read-only client schedules | **NO** | `EnsureUserHasRole` middleware + Eloquent Policies + scoped queries. |
| Locked workout dates / no past-date edits (`BR-SCHEDULE-006`, `007`) | **NO** | Schedule Service validation in `Africa/Cairo` timezone. |
| Polymorphic `notifications` cleanup & frozen schedule restoration on deletion | **NO** | Explicit transactional service logic / model hooks on user deletion & relationship termination. |
