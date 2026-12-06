# FitGolden — Database Migration Implementation Plan

**Document ID:** `migration-implementation-plan`  
**Revision:** 1.2 (Final Technical Audit & Schema Alignment)  
**Date:** December 2, 2026  
**Target Engine:** MariaDB `10.4.32` / MySQL 8.0+ (`utf8mb4_unicode_ci`)  
**Implementation Phase:** Phase 6 (Database Implementation — Pending Review & Approval)  

---

## 1. Executive Summary & Plan Scope

This document defines the exact migration implementation blueprint for FitGolden under **Option A (20 tables across 19 migration files)**.

### Core Principles & Guarantees:
1. **Strict Foreign-Key Dependency Order:** Parent tables always migrate before child tables referencing them.
2. **Exact Alignment with `02-tables-and-columns.md`:** Corrected column names (`ended_by_user_id`, `ended_reason`, `session_id`, `type`) and the 4 approved exercise types (`weight_reps`, `bodyweight`, `duration`, `distance`) per `BR-TRACK-001`.
3. **Verified Laravel 13 Blueprint Syntax:** Uses `$table->unsignedBigInteger(...)->storedAs(...)->nullable()` + `$table->unique(...)`, verified against host `MariaDB 10.4.32`.
4. **Isolated Disposable Test Database (`fitgolden_test`):** Rollback and idempotency tests are executed **strictly** on `fitgolden_test` — never on `fitgolden`.
5. **Documentation Only:** No migration files have been created or executed in this phase.

---

## 2. Fate of Existing Default Laravel Migrations & Active Drivers

The current `backend/database/migrations/` directory contains 3 default Laravel 13 files, while `backend/.env` configures:
```env
DB_CONNECTION=mysql
DB_DATABASE=fitgolden
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

| Existing Default File | Current Tables | Phase 6 Action | Rationale |
| :--- | :--- | :--- | :--- |
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | **`[APPROVED DECISION]` MODIFY IN PLACE** | Replace default `users` schema (`email`) with FitGolden's phone-based `users` schema (`12` columns + `idx_users_role_status`); **retain `sessions`** (`SESSION_DRIVER=database`); **remove `password_reset_tokens`** (Owner-assisted recovery only, `BR-AUTH-016`). |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | **`[APPROVED DECISION]` REMOVE (Option A)** | Inactive with `CACHE_STORE=file`. Removing keeps MVP at exactly 20 tables. Can be re-published via `php artisan make:cache-table` if cache driver later changes to `database`. |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | **`[APPROVED DECISION]` REMOVE (Option A)** | Inactive with `QUEUE_CONNECTION=sync`. Removing keeps MVP at exactly 20 tables. Can be re-published via `php artisan make:queue-table` / `make:queue-batches-table` if database queues are enabled later. |

> `[APPROVED DECISION]` **Resulting Option A Inventory:** **19 Migration Files** creating **20 Tables** (**18 Core Domain Tables** + `sessions` + `notifications`).

---

## 3. Complete Migration Execution Sequence (Option A — 19 Migrations / 20 Tables)

```mermaid
graph TD
    M1["1. users & sessions"] --> M2["2. notifications (polymorphic)"]
    M1 --> M3["3. coach_codes"]
    M1 --> M4["4. join_requests"]
    M3 --> M4
    M1 --> M5["5. coach_client_relationships"]
    M1 --> M6["6. exercises"]
    M6 --> M7["7. exercise_media"]
    M1 --> M8["8. workout_templates"]
    M8 --> M9["9. workout_template_days"]
    M9 --> M10["10. workout_template_exercises"]
    M6 --> M10
    M1 --> M11["11. workout_schedules"]
    M5 -.->|"relationship_id SET NULL"| M11
    M11 --> M12["12. workout_schedule_days"]
    M12 --> M13["13. workout_schedule_exercises"]
    M6 --> M13
    M11 --> M14["14. schedule_date_overrides"]
    M14 --> M15["15. schedule_override_exercises"]
    M6 --> M15
    M1 --> M16["16. workout_sessions"]
    M11 -.->|"schedule_id SET NULL"| M16
    M16 --> M17["17. logged_exercises"]
    M6 -.->|"exercise_id SET NULL"| M17
    M17 --> M18["18. workout_sets"]
    M1 -.->|"actor_id SET NULL"| M19["19. audit_logs"]
```

| Order | Migration Filename | Table(s) Created | Module | Foreign Keys & Delete/Update Actions |
| :---: | :--- | :--- | :--- | :--- |
| **1** | `0001_01_01_000000_create_users_table.php` *(Modified)* | `users`, `sessions` | Auth & Sessions | None (Root table). `sessions.user_id` indexed (no FK). |
| **2** | `2026_12_01_000001_create_notifications_table.php` | `notifications` | Framework Notifications | Polymorphic `(notifiable_type, notifiable_id)` (no SQL FK; app-level cleanup on user deletion). |
| **3** | `2026_12_01_000002_create_coach_codes_table.php` | `coach_codes` | Codes & Relationships | `coach_id -> users.id` (`CASCADE` / `CASCADE`). |
| **4** | `2026_12_01_000003_create_join_requests_table.php` | `join_requests` | Codes & Relationships | `client_id -> users.id` (`CASCADE`), `coach_id -> users.id` (`CASCADE`), `coach_code_id -> coach_codes.id` (`CASCADE`). |
| **5** | `2026_12_01_000004_create_coach_client_relationships_table.php` | `coach_client_relationships` | Codes & Relationships | `coach_id -> users.id` (`CASCADE`), `client_id -> users.id` (`CASCADE`), `ended_by_user_id -> users.id` (nullable, `SET NULL`). |
| **6** | `2026_12_01_000005_create_exercises_table.php` | `exercises` | Libraries & Media | `coach_id -> users.id` (nullable, `CASCADE`). |
| **7** | `2026_12_01_000006_create_exercise_media_table.php` | `exercise_media` | Libraries & Media | `exercise_id -> exercises.id` (`CASCADE`). |
| **8** | `2026_12_01_000007_create_workout_templates_table.php` | `workout_templates` | Workout Templates | `coach_id -> users.id` (`CASCADE`). |
| **9** | `2026_12_01_000008_create_workout_template_days_table.php` | `workout_template_days` | Workout Templates | `template_id -> workout_templates.id` (`CASCADE`). |
| **10** | `2026_12_01_000009_create_workout_template_exercises_table.php` | `workout_template_exercises` | Workout Templates | `template_day_id -> workout_template_days.id` (`CASCADE`), `exercise_id -> exercises.id` (`CASCADE`). |
| **11** | `2026_12_01_000010_create_workout_schedules_table.php` | `workout_schedules` | Workout Schedules | `client_id -> users.id` (`CASCADE`), `coach_id -> users.id` (nullable, `CASCADE`), `relationship_id -> coach_client_relationships.id` (nullable, `SET NULL`). |
| **12** | `2026_12_01_000011_create_workout_schedule_days_table.php` | `workout_schedule_days` | Workout Schedules | `schedule_id -> workout_schedules.id` (`CASCADE`). |
| **13** | `2026_12_01_000012_create_workout_schedule_exercises_table.php` | `workout_schedule_exercises` | Workout Schedules | `schedule_day_id -> workout_schedule_days.id` (`CASCADE`), `exercise_id -> exercises.id` (`CASCADE`). |
| **14** | `2026_12_01_000013_create_schedule_date_overrides_table.php` | `schedule_date_overrides` | Workout Schedules | `schedule_id -> workout_schedules.id` (`CASCADE`). |
| **15** | `2026_12_01_000014_create_schedule_override_exercises_table.php` | `schedule_override_exercises` | Workout Schedules | `schedule_date_override_id -> schedule_date_overrides.id` (`CASCADE`), `exercise_id -> exercises.id` (`CASCADE`). |
| **16** | `2026_12_01_000015_create_workout_sessions_table.php` | `workout_sessions` | Tracking & History | `client_id -> users.id` (`CASCADE`), `schedule_id -> workout_schedules.id` (nullable, **`SET NULL`**). |
| **17** | `2026_12_01_000016_create_logged_exercises_table.php` | `logged_exercises` | Tracking & History | `session_id -> workout_sessions.id` (`CASCADE`), `exercise_id -> exercises.id` (nullable, **`SET NULL`**). |
| **18** | `2026_12_01_000017_create_workout_sets_table.php` | `workout_sets` | Tracking & History | `logged_exercise_id -> logged_exercises.id` (`CASCADE`). |
| **19** | `2026_12_01_000018_create_audit_logs_table.php` | `audit_logs` | Security & Audit | `actor_id -> users.id` (nullable, **`SET NULL`**). |

---

## 4. Verified Blueprint Migration Specifications

### 4.1 `0001_01_01_000000_create_users_table.php`
```php
public function up(): void
{
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name', 100);
        $table->string('phone', 20)->unique('uq_users_phone');
        $table->string('password', 255);
        $table->enum('role', ['owner', 'coach', 'client']);
        $table->enum('account_status', ['active', 'deactivated'])->default('active');
        $table->boolean('must_change_password')->default(false);
        $table->rememberToken();
        $table->timestamp('deactivated_at')->nullable();
        $table->timestamp('password_changed_at')->nullable();
        $table->timestamps();

        $table->index(['role', 'account_status'], 'idx_users_role_status');
    });

    Schema::create('sessions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable()->index();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity')->index();
    });
}

public function down(): void
{
    Schema::dropIfExists('sessions');
    Schema::dropIfExists('users');
}
```

### 4.2 Generated-Column Constraints (Verified on MariaDB `10.4.32`)
All 4 generated columns use native Laravel 13 Blueprint `storedAs()` + `nullable()` + `unique()`:

1. **`coach_codes`:**
   ```php
   $table->unsignedBigInteger('active_coach_id')
       ->storedAs("CASE WHEN status = 'active' THEN coach_id ELSE NULL END")
       ->nullable();
   $table->unique('active_coach_id', 'uq_active_coach_code');
   ```
2. **`join_requests`:**
   ```php
   $table->unsignedBigInteger('pending_client_id')
       ->storedAs("CASE WHEN status = 'pending' THEN client_id ELSE NULL END")
       ->nullable();
   $table->unique('pending_client_id', 'uq_pending_client_request');
   ```
3. **`coach_client_relationships`:**
   ```php
   $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
   $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
   $table->enum('status', ['active', 'terminated'])->default('active');
   $table->unsignedBigInteger('active_client_id')
       ->storedAs("CASE WHEN status = 'active' THEN client_id ELSE NULL END")
       ->nullable();
   $table->timestamp('started_at')->useCurrent();
   $table->timestamp('ended_at')->nullable();
   $table->foreignId('ended_by_user_id')->nullable()->constrained('users')->nullOnDelete();
   $table->enum('ended_reason', [
       'by_coach', 'by_client', 'by_owner',
       'coach_deactivated', 'coach_deleted',
       'client_deactivated', 'client_deleted',
   ])->nullable();
   $table->timestamps();

   $table->unique('active_client_id', 'uq_active_relationship_client');
   $table->index(['coach_id', 'status'], 'idx_ccr_coach_status');
   $table->index(['client_id', 'status'], 'idx_ccr_client_status');
   ```
4. **`workout_schedules`:**
   ```php
   $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
   $table->foreignId('coach_id')->nullable()->constrained('users')->cascadeOnDelete();
   $table->foreignId('relationship_id')->nullable()->constrained('coach_client_relationships')->nullOnDelete();
   $table->string('name', 150);
   $table->enum('type', ['personal', 'coach_assigned']);
   $table->enum('status', ['active', 'frozen', 'replaced', 'archived'])->default('active');
   $table->unsignedBigInteger('active_client_id')
       ->storedAs("CASE WHEN status = 'active' THEN client_id ELSE NULL END")
       ->nullable();
   $table->timestamps();

   $table->unique('active_client_id', 'uq_active_client_schedule');
   $table->index(['client_id', 'status'], 'idx_ws_client_status');
   ```

### 4.3 Core Tracking Migrations (Aligned to `BR-TRACK-001` & `02-tables-and-columns.md`)
- **`workout_sessions`:**
  ```php
  $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
  $table->foreignId('schedule_id')->nullable()->constrained('workout_schedules')->nullOnDelete();
  $table->date('session_date');
  $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
  $table->timestamp('started_at')->useCurrent();
  $table->timestamp('completed_at')->nullable();
  $table->text('notes')->nullable();
  $table->timestamps();

  $table->index(['client_id', 'session_date'], 'idx_wsess_client_date');
  $table->index('status', 'idx_wsess_status');
  ```
- **`logged_exercises`:**
  ```php
  $table->foreignId('session_id')->constrained('workout_sessions')->cascadeOnDelete();
  $table->foreignId('exercise_id')->nullable()->constrained('exercises')->nullOnDelete();
  $table->string('exercise_name_snapshot', 150);
  $table->enum('exercise_type_snapshot', ['weight_reps', 'bodyweight', 'duration', 'distance']);
  $table->unsignedSmallInteger('sort_order')->default(1);
  $table->text('notes')->nullable();
  $table->timestamps();

  $table->index(['session_id', 'sort_order'], 'idx_lex_session_order');
  ```
- **`workout_sets`:**
  ```php
  $table->foreignId('logged_exercise_id')->constrained('logged_exercises')->cascadeOnDelete();
  $table->unsignedSmallInteger('set_number');
  $table->decimal('weight_kg', 6, 2)->nullable();
  $table->unsignedSmallInteger('reps')->nullable();
  $table->decimal('added_weight_kg', 6, 2)->nullable();
  $table->unsignedInteger('duration_seconds')->nullable();
  $table->decimal('distance_km', 6, 3)->nullable();
  $table->boolean('is_completed')->default(true);
  $table->boolean('is_edited')->default(false);
  $table->timestamp('last_updated_at')->nullable();
  $table->timestamps();

  $table->unique(['logged_exercise_id', 'set_number'], 'uq_set_number');
  ```

---

## 5. Isolated Migration Testing Protocol (Strict Safety Safeguard)

> [!CAUTION]
> **Never rollback `fitgolden` merely to test migration reversibility.** All forward, rollback, and re-migration verification runs exclusively on a separate disposable database: **`fitgolden_test`**.

1. **Author Migrations:** Create/update the 19 migration files in `backend/database/migrations/` (only after Phase 6 begins).
2. **Create Disposable Test Database:**
   ```sql
   CREATE DATABASE fitgolden_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **Run Forward Migration on `fitgolden_test`:** Target `fitgolden_test` (via temporary connection/env override without altering committed `.env`) and run `php artisan migrate`. Verify all 20 tables, foreign keys, and `storedAs` indexes compile cleanly.
4. **Test Full Rollback on `fitgolden_test`:** Execute `php artisan migrate:rollback --step=19` against `fitgolden_test` and confirm every `down()` drops tables cleanly in reverse dependency order with zero FK errors.
5. **Test Re-Migration Idempotency on `fitgolden_test`:** Run `php artisan migrate` again on `fitgolden_test` and confirm identical 20-table output.
6. **Drop Disposable Database:** `DROP DATABASE fitgolden_test;`.
7. **Execute on Main `fitgolden` Database:** Only after Steps 1–6 pass cleanly and Owner approval is confirmed, execute `php artisan migrate` once against `fitgolden`.
