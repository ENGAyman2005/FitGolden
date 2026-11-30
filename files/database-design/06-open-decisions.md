# FitGolden — Design Evaluations, Trade-offs & Open Decisions
**Document ID:** `06-open-decisions`  
**Revision:** 2.0 (Post-Review Alignment) · **Date:** November 2026  
**Target Engine:** MySQL 8.0+ / MariaDB 10.4+  

---

## 1. Deep Critical Evaluation of Key Design Decisions

### Decision A: Coach Profiles Evaluation
We evaluated three structural alternatives for storing Coach-specific information:

| Option | Architectural Structure | Advantages | Disadvantages | Verdict |
|---|---|---|---|---|
| **Option 1: Separate `coach_profiles` Table** | `users` 1:1 `coach_profiles` (`id`, `user_id`, `bio`, `specialties`, `social_links`, etc.) | Fully isolates coach metadata. Matches classic multi-table profile designs. | In the FitGolden MVP, the PRD defines **zero** profile fields for coaches (no bio, no avatar, no specialties). It would result in a redundant 1:1 join for empty rows. | **Not Recommended for MVP** |
| **Option 2: All Coach Data Directly in `users`** | `users` table holds `coach_code`, `storage_quota`, etc. | Single table, zero joins. | Violates Single Responsibility. Cannot support **Coach Code Regeneration** (REL-07) because overwriting the code destroys audit history and code lifecycle tracking. | **Not Recommended** |
| **Option 3: Dedicated `coach_codes` Table Without `coach_profiles` (Recommended)** | `users` stores basic credentials and role. A dedicated `coach_codes` table manages code generation, regeneration, and lifecycle history. | Perfectly normalized, clean, simple, and directly satisfies PRD REL-01, REL-02, and REL-07 without creating an empty profile table. | None for MVP. If coach bios/specialties are introduced post-MVP, `coach_profiles` can be added via a clean migration. | **ADOPTED** |

---

### Decision B: Coach Codes & Regeneration Strategy
- **Requirement:** Unique readable random code per coach (e.g. `FG-7K4M2Q`). Only the Owner can regenerate it. Regenerating immediately invalidates the old code, but pending Join Requests created with it must remain valid and existing relationships unaffected (REL-01, REL-02, REL-07).
- **Architectural Solution:**
  - `coach_codes` table stores every code iteration.
  - An active code has `status = 'active'`. When regenerated, the active row is updated to `status = 'revoked', invalidated_at = NOW()`, and a new active row is inserted.
  - `join_requests.coach_code_id` maintains referential integrity to the specific code row used at creation time.
  - A stored generated column `active_coach_id = IF(status = 'active', coach_id, NULL)` with a `UNIQUE` index guarantees at the database level that a coach can have at most one active code.

---

### Decision C: Client State (Stored Column vs. Dynamically Derived State)
- **Problem Statement:** Storing `client_state ENUM('free', 'with_coach')` on `users` introduces a dangerous dual-source-of-truth. If a relationship terminates or a coach account is deleted, failure to execute an `UPDATE users SET client_state = 'free'` leaves the database in an inconsistent, desynchronized state.
- **Architectural Comparison:**

| Aspect | Storing `client_state` on `users` | Dynamically Derived from `coach_client_relationships` (Adopted) |
|---|---|---|
| **Source of Truth** | Dual (column on `users` + active relationship row). | **Single source of truth** (`coach_client_relationships.status = 'active'`). |
| **Desynchronization Risk** | **High.** Raw SQL updates, unhandled exceptions, or direct deletions can cause state drift. | **Zero.** Mathematically impossible to desynchronize. |
| **Cascade Upon Coach Deletion** | Requires explicit multi-table update logic. | **Instantaneous & Automatic.** When relationship ends, client is Free. |
| **Query Performance** | Direct column lookup. | `LEFT JOIN` on unique index `active_client_id` (executes in $O(1)$). |
| **Eloquent Integration** | `$client->client_state` | Accessor `$client->client_state` & Scope `whereClientState()`. |

- **Verdict:** **Dynamically Derived State is adopted.** It complies fully with the PRD rule that client state changes *only* via relationship events (ROLE-08) while guaranteeing zero state corruption.

---

### Decision D: Conditional Unique Constraints Compatibility (MySQL 8.0 vs. MariaDB 10.4+)
- **Requirement:**
  1. A Client can have at most ONE active Coach relationship (`status = 'active'`).
  2. A Client can have at most ONE pending Join Request (`status = 'pending'`).
  3. A Coach can have at most ONE active Coach Code (`status = 'active'`).
  4. A Client can have at most ONE active workout schedule (`status = 'active'`).
- **Engine Compatibility Analysis:**
  - Both MySQL 8.0+ and MariaDB 10.4+ support `GENERATED ALWAYS AS (...) STORED` columns.
  - Standard SQL rules dictate that `NULL` values are **never equal** in a `UNIQUE` index. Multiple rows with `NULL` are permitted, but duplicate non-null values are strictly rejected.
  - **Adopted Pattern:**
    ```sql
    active_client_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'active', client_id, NULL)) STORED,
    CONSTRAINT uq_active_client_relationship UNIQUE (active_client_id)
    ```
  - **Laravel Migration Implementation:**
    ```php
    $table->unsignedBigInteger('active_client_id')
          ->storedAs("CASE WHEN status = 'active' THEN client_id ELSE NULL END")
          ->nullable();
    $table->unique('active_client_id', 'uq_active_client_relationship');
    ```

---

### Decision E: Coach Deletion, Relationship Termination & Schedule Removal (REL-31)
- **Problem Statement:** In previous drafts, `workout_schedules.coach_id` was set to `ON DELETE SET NULL`. If a coach was deleted, their assigned schedules lingered as orphaned rows with `coach_id = NULL`, directly violating PRD REL-31 ("the Coach-assigned schedule and any schedules it replaced are removed from the Client's account").
- **Architectural Solution:**
  1. `workout_schedules.coach_id` is configured with `ON DELETE CASCADE`. If a Coach is deleted, any schedule assigned by that coach is automatically purged from the database.
  2. Client Free personal schedules have `coach_id = NULL` and `client_id = client.id`, so deleting a coach leaves personal schedules completely untouched.
  3. `workout_sessions.schedule_id` is configured with `ON DELETE SET NULL`. If an assigned schedule is purged upon relationship termination or coach deletion, **historical workout sessions and sets remain 100% preserved**.

---

### Decision F: Resolving `ON DELETE RESTRICT` Deadlocks on Exercise Deletion
- **Problem Statement:** If `workout_schedule_exercises` has `ON DELETE RESTRICT` to `exercises.id`, deleting a Coach would fail with a foreign key constraint violation because MySQL cannot delete the coach's private exercises while referenced by schedule exercises.
- **Architectural Solution:**
  1. `workout_template_exercises.exercise_id`, `workout_schedule_exercises.exercise_id`, and `schedule_override_exercises.exercise_id` are configured with `ON DELETE CASCADE`.
  2. In normal day-to-day operations, **exercises are NEVER hard-deleted**; they are archived (`is_archived = TRUE`, LIB-11). Therefore, line items are never deleted during normal usage.
  3. When a Coach account is deleted, the cascade cleanly removes templates, assigned schedules, and private exercises without encountering restrictive locks.
  4. In `logged_exercises`, `exercise_id` uses `ON DELETE SET NULL`, while `exercise_name_snapshot` and `exercise_type_snapshot` permanently preserve history.

---

### Decision G: Framework & Authentication Technology Choices
- **Authentication:** Laravel Sanctum (`personal_access_tokens`) is recommended as the technical solution for REST API authentication. It is an engineering choice, not a PRD mandate.
- **Password Reset:** The standard Laravel `password_reset_tokens` table is omitted from the MVP domain tables. Account recovery in FitGolden MVP is Owner-assisted: the Owner verifies the user and sets a temporary password (`must_change_password = TRUE`), satisfying AUTH-17 without needing self-service email/SMS reset tokens.
- **Verification:** Phone OTP and Email Verification are strictly **out of scope** for the MVP (AUTH-06). Speculative columns like `phone_verified_at` have been removed to eliminate ambiguity.

---

## 2. Open Decisions Requiring Stakeholder Alignment

The following items from the Master PRD remain open for stakeholder sign-off:

1. **First Owner Account Provisioning (PRD Section 13.2 Question 7 / RN-3):**
   - *Status:* Unresolved in PRD.
   - *Technical Recommendation:* Provide a dedicated Laravel Artisan CLI command: `php artisan fitgolden:create-owner --name=... --phone=...` and an idempotent database seeder (`OwnerUserSeeder`).
   - *Protection Rule:* In `UserPolicy::delete`, permanently disallow deleting the account if `role === 'owner'` (ACCOUNT-18).

2. **Media Storage Provider & Direct Video Uploads (OPEN-11 / MEDIA-07):**
   - *Status:* Open technical decision.
   - *Impact on Schema:* **Zero**. Our design stores abstract disk paths (`exercise_media.file_path`) and external URLs (`exercise_media.external_url`). Whether files reside on local storage, AWS S3, Cloudflare R2, or DigitalOcean Spaces is handled seamlessly by Laravel's Filesystem abstraction (`Storage::disk(...)`).

3. **Dashboard Metrics & Exact Content (OPEN-15):**
   - *Status:* Open UX decision.
   - *Impact on Schema:* **Zero**. The proposed schema provides all underlying data points (total sessions, active clients, pending requests, training days) required to compute any dashboard widget or KPI aggregation efficiently.
