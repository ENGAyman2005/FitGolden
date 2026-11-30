# FitGolden — Relational Architecture & Constraints Guide
**Document ID:** `03-relationships-and-constraints`  
**Revision:** 2.0 (Post-Review Alignment) · **Date:** November 2026  
**Target Engine:** MySQL 8.0+ / MariaDB 10.4+  

---

## 1. Master Relationship Catalog

This catalog details all 27 inter-table relationships across the 18 domain tables and framework support tables.

| # | Parent Table | Child Table | Cardinality | Foreign Key Column | Nullable? | Deletion Rule | Unique Constraints | Relational Rationale |
|---|---|---|---|---|---|---|---|---|
| 1 | `users` (Coach) | `coach_codes` | 1 : N | `coach_codes.coach_id` | NO | `CASCADE` | `uq_active_coach_code (active_coach_id)` | A coach can have revoked codes, but exactly ONE active code. Deleting coach purges their codes. |
| 2 | `users` (Client) | `join_requests` | 1 : N | `join_requests.client_id` | NO | `CASCADE` | `uq_pending_client_request (pending_client_id)` | A client can have multiple historical requests (rejected/cancelled), but at most ONE pending request. |
| 3 | `users` (Coach) | `join_requests` | 1 : N | `join_requests.coach_id` | NO | `CASCADE` | None | A coach receives multiple join requests directed to their code. |
| 4 | `coach_codes` | `join_requests` | 1 : N | `join_requests.coach_code_id` | NO | `CASCADE` | None | Tracks the specific code iteration used to create the request. |
| 5 | `users` (Coach) | `coach_client_relationships` | 1 : N | `coach_client_relationships.coach_id` | NO | `CASCADE` | None | A coach can have multiple concurrent active client relationships. |
| 6 | `users` (Client) | `coach_client_relationships` | 1 : N | `coach_client_relationships.client_id` | NO | `CASCADE` | `uq_active_client_relationship (active_client_id)` | A client can have at most ONE active coach relationship at any time. |
| 7 | `users` (Terminator) | `coach_client_relationships` | 1 : N | `coach_client_relationships.ended_by_user_id` | YES | `SET NULL` | None | Retains relationship audit history even if the user who terminated it is later deleted. |
| 8 | `users` (Coach/Owner) | `exercises` | 1 : N | `exercises.coach_id` | YES | `CASCADE` | None | `NULL` = Public Library (Owner). Coach ID = Private Library. Coach deletion removes their private exercises. |
| 9 | `exercises` | `exercise_media` | 1 : N | `exercise_media.exercise_id` | NO | `CASCADE` | None | Deleting an unreferenced exercise purges all its attached media metadata records. |
| 10 | `users` (Coach) | `workout_templates` | 1 : N | `workout_templates.coach_id` | NO | `CASCADE` | None | Coach owns reusable templates. Deleting coach removes their templates. |
| 11 | `workout_templates` | `workout_template_days` | 1 : N | `workout_template_days.template_id` | NO | `CASCADE` | `uq_template_day (template_id, day_of_week)` | Weekly structure. Exactly one day entry per weekday (1-7). |
| 12 | `workout_template_days` | `workout_template_exercises` | 1 : N | `workout_template_exercises.template_day_id` | NO | `CASCADE` | None | Template day contains ordered prescribed exercises. |
| 13 | `exercises` | `workout_template_exercises` | 1 : N | `workout_template_exercises.exercise_id` | NO | `CASCADE` | None | Cascade deletes template line item if private exercise is purged on coach deletion. (Archived exercises are never deleted in normal usage, LIB-11). |
| 14 | `users` (Client) | `workout_schedules` | 1 : N | `workout_schedules.client_id` | NO | `CASCADE` | `uq_active_client_schedule (active_client_id)` | Client has exactly ONE active schedule. Deleting client deletes their schedules. |
| 15 | `users` (Coach) | `workout_schedules` | 1 : N | `workout_schedules.coach_id` | YES | `CASCADE` | None | **PRD REL-31:** If Coach is deleted, all coach-assigned schedules are deleted automatically. (Personal schedules have `coach_id = NULL` and are unaffected). |
| 16 | `coach_client_relationships` | `workout_schedules` | 1 : N | `workout_schedules.relationship_id` | YES | `SET NULL` | None | Connects assigned schedule to specific relationship. Cleared when relationship terminates. |
| 17 | `workout_schedules` | `workout_schedule_days` | 1 : N | `workout_schedule_days.schedule_id` | NO | `CASCADE` | `uq_schedule_day (schedule_id, day_of_week)` | Schedule days (1-7 Saturday to Friday). |
| 18 | `workout_schedule_days` | `workout_schedule_exercises` | 1 : N | `workout_schedule_exercises.schedule_day_id` | NO | `CASCADE` | None | Prescribed target exercises for that weekday. |
| 19 | `exercises` | `workout_schedule_exercises` | 1 : N | `workout_schedule_exercises.exercise_id` | NO | `CASCADE` | None | Cascades if an unreferenced private exercise is purged during coach deletion. Avoids `RESTRICT` deadlock. |
| 20 | `workout_schedules` | `schedule_date_overrides` | 1 : N | `schedule_date_overrides.schedule_id` | NO | `CASCADE` | `uq_schedule_override_date (schedule_id, override_date)` | At most ONE date override per calendar date for a schedule. |
| 21 | `schedule_date_overrides` | `schedule_override_exercises` | 1 : N | `schedule_override_exercises.schedule_date_override_id` | NO | `CASCADE` | None | Prescribed exercises specific to an override date. |
| 22 | `exercises` | `schedule_override_exercises` | 1 : N | `schedule_override_exercises.exercise_id` | NO | `CASCADE` | None | Cascades if private exercise is purged. Avoids `RESTRICT` deadlock. |
| 23 | `users` (Client) | `workout_sessions` | 1 : N | `workout_sessions.client_id` | NO | `CASCADE` | None | Workout sessions belong strictly to the Client. |
| 24 | `workout_schedules` | `workout_sessions` | 1 : N | `workout_sessions.schedule_id` | YES | `SET NULL` | None | **Critical:** When assigned schedule is deleted upon relationship termination, historical sessions remain completely intact! |
| 25 | `workout_sessions` | `logged_exercises` | 1 : N | `logged_exercises.session_id` | NO | `CASCADE` | None | Session contains logged exercises. |
| 26 | `exercises` | `logged_exercises` | 1 : N | `logged_exercises.exercise_id` | YES | `SET NULL` | None | **Critical:** If library exercise is archived/purged, snapshots (`name`, `type`) preserve history forever! |
| 27 | `logged_exercises` | `workout_sets` | 1 : N | `workout_sets.logged_exercise_id` | NO | `CASCADE` | `uq_set_number (logged_exercise_id, set_number)` | Logged exercise contains individual ordered sets. |
| 28 | `users` (Actor) | `audit_logs` | 1 : N | `audit_logs.actor_id` | YES | `SET NULL` | None | Preserves administrative audit records even if administrator is deleted. |

---

## 2. In-Depth Analysis of Critical Relationships

### A. The Elimination of `RESTRICT` Deadlocks on Coach Deletion
- **The Issue in Initial Design:**  
  If `workout_schedule_exercises` has `ON DELETE RESTRICT` pointing to `exercises.id`, then when a Coach account is deleted:
  MySQL cascades `users` -> `exercises` (coach private exercises). However, `workout_schedule_exercises` references those exercises with `RESTRICT`. MySQL would immediately abort with a Foreign Key Violation (`1451 Cannot delete or update a parent row`), preventing coach deletion!
- **The Solution:**  
  1. Set foreign key on `workout_template_exercises.exercise_id`, `workout_schedule_exercises.exercise_id`, and `schedule_override_exercises.exercise_id` to `ON DELETE CASCADE`.
  2. In regular day-to-day operations, **exercises are NEVER hard deleted**; they are archived (`is_archived = TRUE`, LIB-11). Therefore, line items in templates and schedules are never accidentally removed during normal usage.
  3. When a Coach account is permanently deleted:
     - The coach's assigned schedules (`workout_schedules.coach_id`) are cascade deleted (REL-31).
     - The coach's private exercises (`exercises.coach_id`) are cascade deleted.
     - The cascade executes cleanly with zero deadlock.
  4. Most importantly: **Client workout sessions (`workout_sessions`) and logged exercises (`logged_exercises`) do NOT cascade delete.**
     - `workout_sessions.schedule_id` becomes `NULL` (`ON DELETE SET NULL`).
     - `logged_exercises.exercise_id` becomes `NULL` (`ON DELETE SET NULL`).
     - The client's workout logs remain 100% intact, readable, and complete via `exercise_name_snapshot` and `exercise_type_snapshot` (TRACK-19).

---

### B. Dynamically Derived Client State & Atomic Acceptance
- **The Principle:** The client's state (`Client Free` vs `Client With Coach`) is **derived dynamically** from `coach_client_relationships` where `status = 'active'`.
- **Atomic Acceptance Implementation:**
  To guarantee that a Client can never have two active coaches under concurrent network requests, the backend combines the database virtual column constraint with pessimistic row locking:
  ```php
  DB::transaction(function () use ($requestId, $coachId) {
      // 1. Lock the join request row
      $request = JoinRequest::where('id', $requestId)
          ->where('coach_id', $coachId)
          ->lockForUpdate()
          ->firstOrFail();

      if ($request->status !== 'pending') {
          throw new ConflictHttpException('الطلب لم يعد معلقاً.');
      }

      // 2. Lock the client row to prevent concurrent acceptance
      $client = User::where('id', $request->client_id)
          ->lockForUpdate()
          ->firstOrFail();

      // Check if client already has an active relationship
      $hasActiveCoach = CoachClientRelationship::where('client_id', $client->id)
          ->where('status', 'active')
          ->exists();

      if ($hasActiveCoach) {
          throw new ConflictHttpException('العميل مرتبط بمدرب بالفعل.');
      }

      // 3. Mark request as accepted
      $request->update(['status' => 'accepted', 'status_updated_at' => now()]);

      // 4. Create active relationship
      // Note: If a concurrent process bypasses application checks,
      // MySQL's UNIQUE KEY (active_client_id) throws a Duplicate Entry exception.
      CoachClientRelationship::create([
          'coach_id'   => $coachId,
          'client_id'  => $client->id,
          'status'     => 'active',
          'started_at' => now(),
      ]);

      // 5. Freeze client's personal schedule (SCHEDULE-20)
      WorkoutSchedule::where('client_id', $client->id)
          ->where('type', 'personal')
          ->where('status', 'active')
          ->update(['status' => 'frozen']);
  });
  ```

---

### C. Relationship Termination & Schedule Removal (PRD REL-31)
When a relationship ends (initiated by Coach, Client, Owner, or upon Coach Deactivation):
1. The relationship record is updated: `status = 'terminated'`, `ended_at = NOW()`.
2. The coach immediately loses access to the client's data (REL-23).
3. **PRD REL-31 Execution:** The coach-assigned schedule is deleted from `workout_schedules`:
   ```php
   WorkoutSchedule::where('client_id', $clientId)
       ->where('type', 'coach_assigned')
       ->delete();
   ```
   *(Note: Cascades delete `workout_schedule_days`, `workout_schedule_exercises`, `schedule_date_overrides`, and `schedule_override_exercises`. In `workout_sessions`, `schedule_id` is set to `NULL`).*
4. **PRD SCHEDULE-20 Execution:** The client's frozen personal schedule is restored:
   ```php
   WorkoutSchedule::where('client_id', $clientId)
       ->where('type', 'personal')
       ->where('status', 'frozen')
       ->update(['status' => 'active']);
   ```
5. The client is now dynamically `Client Free` (no active relationship exists).

---

### D. Library Ownership & Multi-Tenant Isolation
- **The Invariant:** A Coach may ONLY select exercises from the Public Library (`coach_id IS NULL`) or their own Private Library (`coach_id = Auth::id()`). A Coach must never access or use another coach's private exercises (COACH-07, WORKOUT-04).
- **The Invariant:** A Client Free may ONLY select exercises from the Public Library (`coach_id IS NULL`) when creating a personal schedule (SCHEDULE-10).
- **Enforcement Layer:**
  1. **Laravel FormRequest Validation:**
     ```php
     // When Coach adds exercise to Template or Assigned Schedule:
     Rule::exists('exercises', 'id')->where(function ($query) use ($coachId) {
         $query->where(function ($q) use ($coachId) {
             $q->whereNull('coach_id')->orWhere('coach_id', $coachId);
         })->where('is_archived', false);
     });

     // When Client Free adds exercise to Personal Schedule:
     Rule::exists('exercises', 'id')->where(function ($query) {
         $query->whereNull('coach_id')->where('is_archived', false);
     });
     ```
  2. **Laravel Policy Authorization:**
     `ExercisePolicy::view`, `ExercisePolicy::useInTemplate`.
  3. **Eloquent Global Scope (Optional Defense-in-Depth):**
     Coaches query exercises through a scope that automatically appends `WHERE (coach_id IS NULL OR coach_id = ?)`.

---

## 3. Account Deletion & Deactivation Cascade Matrix

| Action | Affected Entity | State & Deletion Behavior | Impact on Schedules | Impact on Historical Workout Logs | Impact on Library & Templates |
|---|---|---|---|---|---|
| **Client Deletes Account** (ACCOUNT-01, 02) | `users` (Client) | User row permanently deleted (`Hard Delete`). | Personal & assigned schedules cascade deleted. | Sessions, logged exercises, and sets cascade deleted. | N/A |
| **Coach Deletes Account** (ACCOUNT-04 to 07) | `users` (Coach) | Coach row permanently deleted (`Hard Delete`). | **REL-31:** Coach-assigned schedules cascade deleted (`schedules.coach_id CASCADE`). Clients' frozen personal schedules restored to `active`. | **100% PRESERVED.** `session.schedule_id` becomes `NULL`, `logged_exercises.exercise_id` becomes `NULL`. Snapshots preserve full history. | Coach templates and private exercise library cascade deleted. Attached media files purged. |
| **Coach Deactivated by Owner** (ACCOUNT-08 to 14) | `users` (Coach) | `account_status = 'deactivated'`, `deactivated_at = NOW()`. Tokens revoked. | Active relationships terminated. Coach-assigned schedules deleted (REL-31). Clients' frozen personal schedules restored. | **100% PRESERVED.** | Coach templates and private library remain stored in database, but coach cannot log in and code is unusable. |
| **Client Deactivated by Owner** (ACCOUNT-19) | `users` (Client) | `account_status = 'deactivated'`, tokens revoked. | Active relationship terminates immediately. Coach-assigned schedule removed. Personal schedule remains. | **100% PRESERVED.** | N/A |
| **Coach or Client Ends Relationship** (REL-19 to 25) | `coach_client_relationships` | `status = 'terminated'`, `ended_at = NOW()`. Client dynamically becomes `Client Free`. | Coach-assigned schedule deleted (REL-31). Frozen personal schedule restored (SCHEDULE-20). | **100% PRESERVED.** Former coach loses access immediately (REL-23). | Templates and library unaffected. |
| **Exercise Archived** (LIB-11) | `exercises` | `is_archived = TRUE`, `archived_at = NOW()`. | Remains in existing templates and schedules. Hidden from new selection pickers. | **100% PRESERVED.** Live edits apply to library name, but logged snapshot is unchanged. | Archived flag set. |
