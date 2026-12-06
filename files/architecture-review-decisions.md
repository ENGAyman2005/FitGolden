# FitGolden — Architecture Review Decisions & Revision Log

**Document ID:** `architecture-review-decisions`  
**Revision:** 1.2 (Final Technical Audit Complete)  
**Date:** December 2, 2026  
**Status:** Revision 1.2 Complete · Awaiting Owner Approval Before Phase 6  
**Governing Context:** Master PRD, Approved Business Rules, Database Design (`files/database-design/`), Laravel `v13.44.1`, MariaDB `10.4.32`  

---

## 1. Executive Summary

Revision 1.2 audited the Revision 1.1 architecture and migration documents directly against the installed Laravel 13 framework source (`backend/vendor/laravel/framework`), `backend/composer.lock`, host `MariaDB 10.4.32`, Master PRD, approved Business Rules, and `files/database-design/02-tables-and-columns.md`.

All remaining inaccuracies—covering `SessionGuard::logout()`, Laravel 13 `PreventRequestForgery` vs. Sanctum middleware internals, Coach Code governance under `REL-07`, relationship termination vs. deletion, Client account deletion cascades, database session garbage collection, and exact column/enum alignment across all 18 domain tables—have been corrected.

---

## 2. Issues Found & Corrections Completed (Revision 1.1 → Revision 1.2)

| # | Area | Issue Found in Revision 1.1 | Exact Correction Applied in Revision 1.2 |
| :---: | :--- | :--- | :--- |
| **1** | **Normal Logout & Remember Me** | Claimed normal logout only clears the current device while leaving Remember Me cookies valid on other devices, and described the password-hash HMAC loosely. | Verified `SessionGuard::logout()` (`SessionGuard.php:672-693`): normal logout terminates the current session, clears the current recaller cookie, and calls `cycleRememberToken($user)`, rotating `users.remember_token` globally (invalidating old recallers on other devices without deleting other devices' active `sessions` rows). Clarified `{user_id}\|{remember_token}\|{password_hash_hmac}` cookie composition and documented 4 Remember Me verification test cases. |
| **2** | **Sanctum Middleware & Laravel 13 CSRF** | Presented an 8-step pipeline naming `ValidateCsrfToken` without inspecting `composer.lock`, `bootstrap/app.php`, `Middleware.php`, or `AddQueuedCookiesToResponse`. | Inspected `composer.lock` and `vendor/laravel/` (`laravel/framework v13.44.1`; `laravel/sanctum` not yet installed; `v4.5.0` compatible). Documented exact Laravel 13 global stack + `statefulApi()` `api` group + `EnsureFrontendRequestsAreStateful` internal pipeline (`EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, CSRF middleware, `AuthenticateSession`) + `auth:sanctum` + `EnsureAccountIsActive` + `EnsureUserHasRole`. Documented `PreventRequestForgery` (`validate_csrf_token` vs `prevent_request_forgery` key compatibility). |
| **3** | **Coach Code Governance** | Contradictory sentence in `database-design-final-review.md` ("remains permanent until the Coach is deleted") conflicted with `REL-07` / `BR-REL-003`. | Corrected unambiguously per Master PRD 12.4.1 (`REL-01`, `REL-02`, `REL-07`), `ACCOUNT-14`, `SEC-08`, and `BR-REL-002`/`003`: codes stay fixed during normal operation; Coaches cannot change/regenerate them; Owner may regenerate as an exceptional response to misuse; revoked rows remain in `coach_codes` (`status='revoked'`, `invalidated_at`) so pending Join Requests stay valid. |
| **4** | **Relationship Termination vs. Deletion** | Associated `ON DELETE SET NULL` with terminating a relationship. | Separated SQL `UPDATE status='terminated'` (triggers NO foreign-key `ON DELETE`; requires app-layer transaction to delete `coach_assigned` schedules and restore `frozen` personal schedules) from physical `DELETE` (`ON DELETE SET NULL` triggers only on row deletion). |
| **5** | **Data Retention Scope** | Risks of reading zero-data-loss as universal across all deletions; unaddressed polymorphic notifications cleanup; exercise `CASCADE` nuance. | Clarified that Client account deletion (`workout_sessions.client_id ON DELETE CASCADE`) deletes the Client's own workout history per `BR-ACCOUNT-003`; workout-history preservation applies to Coach deletion, relationship termination, schedule removal, and exercise archival/deletion. Documented app-level exercise delete guard (`BR-LIB-009`) and explicit `notifications` deletion on user hard-delete. |
| **6** | **Session Expiration & GC** | Implied `sessions` rows are deleted immediately at the 120-minute mark. | Verified `StartSession.php` & `DatabaseSessionHandler.php`: `read()` rejects sessions logically once `last_activity < now() - 120m`, whereas physical row pruning (`gc()`) runs probabilistically via `config('session.lottery')` (`[2, 100]` = 2% per request). Preserved `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_EXPIRE_ON_CLOSE=false`, Remember = `43200`. |
| **7** | **Migration Schema Drift (`02-tables-and-columns.md`)** | `migration-implementation-plan.md` Rev 1.1 had drifted on column names/enums (`termination_reason` instead of `ended_by_user_id`/`ended_reason`, 6 invented exercise types instead of 4 approved types in `BR-TRACK-001`, `workout_session_id` instead of `session_id`) and only showed 1 of 4 `storedAs` columns. | Realigned all migration specifications in `migration-implementation-plan.md` to exact names/types in `02-tables-and-columns.md`, added all 4 MariaDB-compatible `storedAs()` constraints, and locked **Option A (20 tables / 19 migrations)**. |
| **8** | **DB vs. Application Rules Boundary** | Needed explicit separation of DB-enforceable vs. app-enforced business rules. | Added explicit matrix in `database-design-final-review.md` Section 7.2 classifying 14-day expiry, 7-day cooldown, 3/day rate limit, `Client With Coach` request blocking, phone normalization, locked dates, and notification cleanup as application-layer rules. |

---

## 3. Reconciled Final Database Inventory (Option A — 20 Tables)

`[APPROVED DECISION]` Option A is retained: **18 Core Domain Tables + 2 Required Framework Tables = 20 Tables** (omitting default `cache` and `jobs` migrations because `CACHE_STORE=file` and `QUEUE_CONNECTION=sync`).

### Core Application Domain Tables (18 Tables)
1. `users` — Shared identity for `owner`, `coach`, `client` (canonical `+201...` phone, no email).
2. `coach_codes` — Unique random Coach Codes; `active_coach_id` generated `STORED` + `UNIQUE` allows historical `'revoked'` rows alongside 1 `'active'` code.
3. `join_requests` — Free Client connection requests; `pending_client_id` generated `STORED` + `UNIQUE` enforces max 1 `'pending'` request per Client.
4. `coach_client_relationships` — Coaching link & single source of truth for Client State; `active_client_id` generated `STORED` + `UNIQUE` enforces max 1 `'active'` Coach per Client.
5. `exercises` — Public (`coach_id IS NULL`) & Coach Private Libraries; 4 types (`weight_reps`, `bodyweight`, `duration`, `distance`).
6. `exercise_media` — Direct image/video uploads & validated HTTPS links.
7. `workout_templates` — Reusable Coach-owned program templates.
8. `workout_template_days` — Template weekly split days (`1`–`7`, Saturday–Friday).
9. `workout_template_exercises` — Prescribed exercises & targets per template day.
10. `workout_schedules` — Concrete `personal` or `coach_assigned` schedules; `active_client_id` generated `STORED` + `UNIQUE` enforces max 1 `'active'` schedule per Client.
11. `workout_schedule_days` — Recurring weekly days (`1`–`7`) of a schedule.
12. `workout_schedule_exercises` — Prescribed exercises & targets per schedule day.
13. `schedule_date_overrides` — Concrete `Africa/Cairo` calendar date overrides (`UNIQUE(schedule_id, override_date)`).
14. `schedule_override_exercises` — Prescribed exercises for a date-specific override.
15. `workout_sessions` — Logged workout sessions (`schedule_id ON DELETE SET NULL`; `client_id ON DELETE CASCADE`).
16. `logged_exercises` — Performed exercises with immutable `exercise_name_snapshot` and `exercise_type_snapshot` (`exercise_id ON DELETE SET NULL`).
17. `workout_sets` — Autosaved per-set logs (`UNIQUE(logged_exercise_id, set_number)`).
18. `audit_logs` — Administrative audit log (`actor_id ON DELETE SET NULL`).

### Required Laravel Framework Tables (2 Tables)
19. `sessions` — Sanctum Stateful SPA database session store (`SESSION_DRIVER=database`).
20. `notifications` — Laravel database notifications (`PRD 12.10`, polymorphic).

---

## 4. Final Migration Execution Sequence (19 Files / 20 Tables)

1. `0001_01_01_000000_create_users_table.php` *(Modified in-place: `users`, `sessions`; omits `password_reset_tokens`)*
   *(Default `0001_01_01_000001_create_cache_table.php` & `0001_01_01_000002_create_jobs_table.php` omitted in Option A)*
2. `2026_12_01_000001_create_notifications_table.php` (`notifications`)
3. `2026_12_01_000002_create_coach_codes_table.php` (`coach_codes`)
4. `2026_12_01_000003_create_join_requests_table.php` (`join_requests`)
5. `2026_12_01_000004_create_coach_client_relationships_table.php` (`coach_client_relationships`)
6. `2026_12_01_000005_create_exercises_table.php` (`exercises`)
7. `2026_12_01_000006_create_exercise_media_table.php` (`exercise_media`)
8. `2026_12_01_000007_create_workout_templates_table.php` (`workout_templates`)
9. `2026_12_01_000008_create_workout_template_days_table.php` (`workout_template_days`)
10. `2026_12_01_000009_create_workout_template_exercises_table.php` (`workout_template_exercises`)
11. `2026_12_01_000010_create_workout_schedules_table.php` (`workout_schedules`)
12. `2026_12_01_000011_create_workout_schedule_days_table.php` (`workout_schedule_days`)
13. `2026_12_01_000012_create_workout_schedule_exercises_table.php` (`workout_schedule_exercises`)
14. `2026_12_01_000013_create_schedule_date_overrides_table.php` (`schedule_date_overrides`)
15. `2026_12_01_000014_create_schedule_override_exercises_table.php` (`schedule_override_exercises`)
16. `2026_12_01_000015_create_workout_sessions_table.php` (`workout_sessions`)
17. `2026_12_01_000016_create_logged_exercises_table.php` (`logged_exercises`)
18. `2026_12_01_000017_create_workout_sets_table.php` (`workout_sets`)
19. `2026_12_01_000018_create_audit_logs_table.php` (`audit_logs`)

---

## 5. Decisions Still Pending Owner Approval

While core architecture decisions (Sanctum SPA Cookies, no PATs, 30-day Remember Me, Option A 20 tables, Turnstile, `fitgolden_test`) are settled in Revision 1.2, the following **existing PRD/Design ambiguities** still require Owner clarification before business-logic/Phase 6+ implementation:

| # | Decision / Ambiguity | Reference | Why Clarification Matters |
| :---: | :--- | :--- | :--- |
| **1** | **Phase 6 Migration Execution Sign-Off** | `migration-implementation-plan.md` | Formal approval to create the 19 migrations, test on `fitgolden_test`, and migrate `fitgolden`. |
| **2** | **Whether `logged_exercises` History Blocks Standalone Exercise Hard Deletion** | `BR-LIB-009` | Determines whether the application deletion guard checks only active templates/schedules/overrides, or also `logged_exercises` (`ON DELETE SET NULL` preserves snapshots either way). |
| **3** | **Initial Owner Provisioning & Owner Account Count** | `BR-AUTH-019`, `ACCOUNT-18` | Needed before building Owner seeding/CLI provisioning (1 fixed Owner vs multiple Owners). |
| **4** | **"Day" Boundary for 3-Per-Day Join Request Limit & Whether "Today" Is Editable** | `BR-REL-013`, `BR-SCHEDULE-007` | Rolling 24h vs `Africa/Cairo` calendar day; whether same-day unlogged schedule edits are permitted. |
| **5** | **Retention/Visibility of `'replaced'` & `'archived'` Workout Schedules** | `BR-SCHEDULE-010`, `BR-SCHEDULE-013` | Clarifies whether historical replaced/archived schedules have a UI/API read endpoint or are purely internal records. |
