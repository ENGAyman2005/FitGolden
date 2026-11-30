# FitGolden — Table-by-Table Database Review

**Audit scope:** all 20 tables proposed in `files/database-design/`  
**Source of truth:** `FitGolden_Master_PRD.md` (Section 03 v1.2), `FitGolden — Business Rules المعتمد والمخاطر والسؤال 1.md`  
**Target engine audited against:** MySQL 8.0+ (CHECK constraints require 8.0.16+), Laravel 10/11, PHP 8.2+  
**Mode:** audit only — no migrations, models, tables or source documents were modified.

> Severity legend: **Critical** = data loss / broken business rule / fundamental architecture; **High** = must fix before implementation; **Medium** = should fix or explicitly accept; **Low** = improvement.
>
> Issue IDs (`C-…`, `H-…`, `M-…`, `L-…`) are defined once in `06-required-changes.md` and reused across all reports.

---

## Module 1 — Authentication & Accounts

### 1. `users`

**Purpose.** Single identity/auth table for Owner, Coach and Client; stores canonical phone, hashed password, role and account status.

**Current design.**
- `id BIGINT UNSIGNED PK`; `phone VARCHAR(20) UNIQUE`; `role ENUM('owner','coach','client')`; `account_status ENUM('active','deactivated')`.
- `must_change_password`, `deactivated_at`, `password_changed_at`, `remember_token`, timestamps.
- Index `(role, account_status)`.

**Problems found.**
- **H-05** — Canonical phone uniqueness is only as good as the application. `phone` is a free `VARCHAR(20)`; nothing in the database prevents `01012345678`, `+201012345678` and `00201012345678` from existing as three rows. `AUTH-03`/`AUTH-19` are therefore app-guaranteed only.
- **H-05** — `ACCOUNT-20` says users cannot change their phone in the MVP, but the column is fully mutable. Any endpoint/mass-assignment bug can change it.
- **M-12** — There is no database protection for the single Owner. Multiple Owner rows are possible, and `ACCOUNT-18` ("Owner account cannot be deleted") is policy-only.
- **L-06** — `remember_token` is a web-session artifact; irrelevant for a Sanctum token API.
- **H-07** — `account_status` is a plain column. Updating it directly (SQL, tinker, future admin tool) does **not** revoke tokens, terminate relationships, close requests, remove coach schedules or restore frozen personal schedules. Those transitions exist only in application code that does not yet exist.
- **AUTH-22** — `password_changed_at` exists but Sanctum does not automatically reject tokens issued before that timestamp; the application must delete tokens or add a middleware check. The schema does not enforce it.

**Missing columns / constraints.**
- No CHECK constraint for canonical phone shape (see recommendation; MySQL CHECK can use `REGEXP`-free simple `LIKE` tests, or accept app-only with an explicit decision).
- No uniqueness or partial guard for a single Owner.
- No `deactivated_by_user_id` / `reactivated_at` (audit convenience only).

**Recommended changes.**
1. Keep phone normalization in a dedicated Laravel value object/service and add a defensive `CHECK` for the `+20` prefix + length as a second line of defence (e.g. `phone LIKE '+20%' AND CHAR_LENGTH(phone) = 13`).
2. Block phone updates at the model/policy layer and document that the DB cannot fully guarantee immutability.
3. Decide whether more than one Owner is allowed (see OD-01). If only one, add an application invariant plus a partial guard (generated column `owner_guard` = `IF(role='owner', 1, NULL)` with UNIQUE).
4. Keep hard delete; do **not** add `SoftDeletes` (PRD requires permanent deletion).
5. Treat `account_status` changes as a domain operation, never a raw column update.

**Severity:** High overall (H-05, H-07); Medium for Owner handling (M-12).

---

## Module 2 — Coach Codes & Relationships

### 2. `coach_codes`

**Purpose.** Stores every Coach Code iteration (`FG-7K4M2Q`), current and revoked, so regeneration does not break pending requests.

**Current design.**
- `coach_id FK users CASCADE`; `code VARCHAR(20) UNIQUE`; `status ENUM('active','revoked')`; `invalidated_at`; generated `active_coach_id` = `IF(status='active', coach_id, NULL)` with UNIQUE.
- `ON DELETE CASCADE` from coach.

**Problems found.**
- **H-06** — "Usable" is not the same as `status='active'`. When a Coach is deactivated (`ACCOUNT-14`, `REL-06`), the code row stays `status='active'`; usability is decided by joining `users.account_status`. A raw read of `coach_codes` therefore reports a deactivated coach's code as active. This is a modelling gap, not just a naming issue.
- **H-06** — Code regeneration requires a two-step write (revoke old, insert new) inside one transaction. If the insert runs before the revoke, the `active_coach_id` UNIQUE index rejects it; if the transaction is not used, a coach can briefly have zero active codes. The schema supports the rule but does not make the operation atomic.
- **M-04** — No `updated_at`, no `regenerated_by_user_id`, no `revoked_reason`. `REL-07` requires each regeneration to be recorded in the audit log; audit is covered by `audit_logs`, but the code row itself cannot say who/when/why beyond `invalidated_at`.
- **L-01-adjacent** — `status` has no `'inactive'` value for deactivated coaches, so the deactivation state is duplicated between two tables (users + coach_codes) with no constraint.
- Case-insensitive uniqueness depends on the database collation; the design promises case-insensitive codes but does not pin collation or mandate uppercase storage.

**Missing columns / constraints.**
- `updated_at`, `regenerated_by_user_id` (nullable FK), optionally `revoked_reason`.
- Explicit collation/`CHECK (code = UPPER(code))` or app-level uppercase.

**Recommended changes.**
1. Keep the history table — it is required by `REL-07`. Do not collapse to a single `coach_codes` column on `users`.
2. Normalize codes to uppercase before insert; add a `CHECK`/app rule.
3. Decide the deactivation representation: either add `'inactive'` to the enum (and derive `active_coach_id` from `status='active'` accordingly) or keep `status` purely about **code lifecycle** and add an explicit `is_usable` generated column that also depends on a denormalized coach status. The simpler, recommended option is to keep lifecycle in `coach_codes` and make the "usable" check a documented join in one repository method.
4. Add `updated_at` for consistency.

**Severity:** High (H-06), Medium (M-04).

---

### 3. `join_requests`

**Purpose.** Client→Coach request created by entering a Coach Code; tracks pending/accepted/rejected/cancelled/expired.

**Current design.**
- `client_id`, `coach_id`, `coach_code_id` FKs; `status ENUM`; `expires_at`; `status_updated_at`.
- Generated `pending_client_id` = `IF(status='pending', client_id, NULL)` with UNIQUE.
- Index `(coach_id, status)`, `(status, expires_at)`, `(client_id, coach_id, status, status_updated_at)`.
- All three FKs `ON DELETE CASCADE`.

**Problems found.**
- **H-02** — `coach_id` and `coach_code_id` are independent FKs. Nothing guarantees that the code belongs to `coach_id`. A buggy or malicious insert can create a request whose target coach is B but whose code belongs to A. `REL-03`/`REL-08` assume they agree.
- **H-10** — `pending_client_id` enforces one pending request per client, but nothing prevents a client who already has an active `coach_client_relationships` row from inserting a pending request (`REL-10`). App-only.
- **M-05 / OD-02** — When a Coach is deactivated or deleted (`REL-29`), pending requests must be "closed" and clients notified. The enum has no `closed`/`invalidated` value; the design would have to reuse `cancelled` (semantically client-initiated) or `rejected`. This is an unresolved business definition.
- **C-04 / NOTIF-13** — `coach_id ON DELETE CASCADE` deletes all requests (pending and historical) the instant the coach row is deleted. Any notification to the affected clients must be produced by application code **before** deletion; a raw cascade silently drops the evidence needed to notify them.
- **REL-27** — Expiry needs a scheduled job that flips `status` and sets `status_updated_at`; the schema supports it but does nothing on its own.
- **M-06-adjacent** — If a revoked `coach_code` row is ever physically deleted (cleanup), `ON DELETE CASCADE` deletes the historical requests that referenced it, even though `REL-07` says pending requests must survive regeneration.
- No explicit `accepted_at` / `rejected_at` / `cancelled_at`; `status_updated_at` is a single "last change" field. This is acceptable for the 7-day cooldown but loses per-transition history.

**Missing columns / constraints.**
- Composite FK `(coach_code_id, coach_id)` → `coach_codes(id, coach_id)` (requires a unique key on `coach_codes(id, coach_id)`).
- A terminal status for coach deactivation/deletion, or a documented decision to reuse `cancelled`.
- Optional `resolved_by_user_id`.

**Recommended changes.**
1. Add the composite FK described above (or drop `coach_id` and derive it from the code in every query — but retaining it is useful, so the composite FK is better).
2. Add `closed` (or `invalidated`) to the status enum **if** the owner approves OD-02; otherwise document the reuse of `cancelled`.
3. Add a retention rule for revoked codes; if requests must survive code cleanup, use `ON DELETE RESTRICT` or `SET NULL` (with a new nullable column) instead of CASCADE.
4. Guarantee `REL-10` by checking active relationship inside the same transaction that inserts the request (DB alone cannot see the other table).

**Severity:** High (H-02, H-10, C-04 interaction); Medium (M-05).

---

### 4. `coach_client_relationships`

**Purpose.** Formal coaching relationship; single source of truth for the derived Client state.

**Current design.**
- `coach_id`, `client_id`, `status ENUM('active','terminated')`, `started_at`, `ended_at`, `ended_by_user_id`, `ended_reason`.
- Generated `active_client_id` = `IF(status='active', client_id, NULL)` with UNIQUE.
- `coach_id` and `client_id` FK CASCADE; `ended_by_user_id` FK SET NULL.

**Problems found.**
- **C-01** — Relationship termination is not a database event. A naive `UPDATE ... status='terminated'` leaves the coach-assigned schedule active and the frozen personal schedule frozen. The required effects (`REL-22`, `REL-31`, `SCHEDULE-20`) exist only in the planned service transaction.
- **C-04 / REL-25** — `coach_id ON DELETE CASCADE` and `client_id ON DELETE CASCADE` delete **all** relationship rows, including terminated history. `REL-25` says the system keeps relationship status to decide access; after coach deletion that history is gone. Whether this is acceptable is a retention decision (OD-05).
- **M-06** — `ended_reason` includes `coach_deleted` and `client_deleted`, but those values can never be persisted because the row is cascade-deleted when either account is deleted. The enum promises a state the schema cannot store.
- No `CHECK (coach_id <> client_id)`; a coach could theoretically be recorded as their own client if the application is bypassed.
- **H-07** — A client deactivation (`ACCOUNT-19`) must terminate the relationship and remove the coach-assigned schedule; nothing in the schema reacts to `account_status`.

**Missing columns / constraints.**
- `CHECK (coach_id <> client_id)`.
- Optional `terminated_by` audit is covered by `ended_by_user_id`/`ended_reason`.

**Recommended changes.**
1. Keep the generated `active_client_id` UNIQUE — it is the correct MySQL 8 pattern for "one active coach per client".
2. Treat termination as a domain transaction that (a) terminates the relationship, (b) deletes coach-assigned schedules, (c) restores frozen personal schedules.
3. Decide retention of terminated relationships when an account is deleted (OD-05). If retained, change the account FKs to `RESTRICT`/`SET NULL` and anonymize instead of cascade.
4. Remove or document the unreachable `ended_reason` values.

**Severity:** Critical (C-01, C-04); Medium (M-06).

---

## Module 3 — Exercise Libraries & Media

### 5. `exercises`

**Purpose.** Unified catalog: Public Library (`coach_id IS NULL`) and Coach Private Library (`coach_id = Coach`).

**Current design.**
- `coach_id` nullable FK CASCADE; `name`, `description`, `exercise_type ENUM`, `is_archived`, `archived_at`.
- Index `(coach_id, is_archived)`, `(name)`, `(exercise_type)`.

**Problems found.**
- **C-03** — The database cannot tell a public exercise from another coach's private exercise when a coach inserts a template/schedule line. The FK to `exercises.id` only checks existence. Cross-coach use is app-only (`WORKOUT-04`, `COACH-07`, `SCHEDULE-10`).
- **C-02** — `ON DELETE CASCADE` from `workout_template_exercises`, `workout_schedule_exercises` and `schedule_override_exercises` back to this table means a hard `DELETE` on an exercise silently removes it from every template and assigned schedule. That directly contradicts `LIB-13` ("physically removed only when nothing references it"). The design accepts this to avoid a `RESTRICT` deadlock during coach deletion, but it removes the database's ability to protect planned workouts.
- **H-05-adjacent / LIB-11** — Nothing prevents adding an archived exercise to a new template/schedule; only the `Rule::exists(... where is_archived=false)` validation does.
- **M-02** — `SEARCH-02` ("filter by relevant attributes") has only `name`, `exercise_type` and library owner to filter on. No muscle group, equipment, difficulty or tags. If search is expected to be meaningful, this is under-modelled.
- **M-10** — No uniqueness of public exercise names; duplicate public rows are possible.
- `LIB-12` live edits are correctly supported (line items reference `id`, not a copy).

**Missing columns / constraints.**
- Ownership discriminator usable in FKs (e.g. `owner_scope`), or composite unique `(id, coach_id)` to support ownership-aware composite FKs in child tables.
- Filter attributes (if `SEARCH-02` needs them).
- Optional unique `(coach_id, name)` or `(coach_id, name, exercise_type)` business rule.

**Recommended changes.**
1. Replace the three `ON DELETE CASCADE` exercise FKs with `ON DELETE RESTRICT`; perform coach deletion in a controlled transaction that deletes schedules/templates first, then private exercises (or archives them). This restores `LIB-13` and prevents accidental cascade loss.
2. Enforce ownership using composite FKs (see `05`) or, if accepted as app-level, document the residual risk explicitly.
3. Add a `(coach_id, name)` uniqueness rule only if the product wants it (decision, not required by PRD).

**Severity:** Critical (C-02, C-03).

---

### 6. `exercise_media`

**Purpose.** Media metadata (image/video; upload or external link) attached to an exercise.

**Current design.**
- `exercise_id FK exercises CASCADE`; `media_type`, `source_type ENUM`; `file_path`, `external_url`, `file_name`, `mime_type`, `file_size_bytes`, `sort_order`.

**Problems found.**
- **M-09** — No CHECK that `source_type='upload'` implies `file_path IS NOT NULL AND external_url IS NULL`, and `source_type='external_link'` implies the reverse. Invalid rows are possible.
- **M-09** — No CHECK that `media_type='image'` vs `video` matches `mime_type`; app-only.
- `MEDIA-08` protected serving is correctly kept out of the schema (disk path, not public URL) — good.
- `MEDIA-10` quota has only `file_size_bytes`; there is no quota column/table (M-08).

**Missing columns / constraints.**
- CHECK constraints for source/media consistency.
- Optional `alt_text`/`thumbnail_path` (not required).

**Recommended changes.**
1. Add the two CHECK constraints (MySQL 8.0.16+).
2. Keep `file_path`/`external_url` as the storage abstraction; do not bake a provider into the schema.
3. If media quota is enforced per coach, add a `coach_storage_usage` view/table or compute from `file_size_bytes`; decide in M-08.

**Severity:** Medium (M-09, M-08).

---

## Module 4 — Workout Templates

### 7. `workout_templates`

**Purpose.** Coach-owned reusable weekly archetype.

**Current design.**
- `coach_id FK users CASCADE`; `name`, `description`.
- Index `(coach_id)`.

**Problems found.**
- **C-02 interaction** — Template line items cascade-delete when an exercise is hard-deleted (see `exercises`).
- **WORKOUT-06** — No DB guard that a coach only sees/edits their own templates; policy-only.
- No lifecycle status (hard delete). `WORKOUT-03` allows delete; assigned schedules are independent, so deletion is safe for clients. Acceptable.
- **M-03** — No version/timestamp of last assignment; not required.

**Missing columns / constraints.**
- None mandatory. Optional `updated_at` already present.

**Recommended changes.**
1. Keep template ownership in `coach_id`; enforce with policies/scopes.
2. No structural change required beyond the exercise-FK fix.
3. Consider `is_archived` only if the product later wants template recovery; not required now.

**Severity:** Medium (inherited from C-02 / ownership).

---

### 8. `workout_template_days`

**Purpose.** Weekly days (Saturday–Friday) inside a template, including rest days.

**Current design.**
- `template_id FK CASCADE`; `day_of_week TINYINT`; `name`; `is_rest_day`; `sort_order`.
- UNIQUE `(template_id, day_of_week)`; index `(template_id, sort_order)`.

**Problems found.**
- **H-04** — `day_of_week` is `TINYINT UNSIGNED` with no CHECK for `1..7`; `is_rest_day` is not constrained to have no exercises.
- `day_of_week` mapping (`1=Saturday … 7=Friday`) is a convention, not enforced.
- `sort_order` may duplicate (L-04).

**Missing columns / constraints.**
- `CHECK (day_of_week BETWEEN 1 AND 7)`.
- Rest-day consistency cannot be a CHECK across tables; enforce in the service (no exercises when `is_rest_day = 1`).

**Recommended changes.**
1. Add the day-range CHECK.
2. Enforce "rest day has no exercises" in the template service and document that it is app-level.
3. Optionally UNIQUE `(template_id, sort_order)` if ordering must be deterministic.

**Severity:** High (H-04).

---

### 9. `workout_template_exercises`

**Purpose.** Prescribed exercises/targets within a template day.

**Current design.**
- `template_day_id FK CASCADE`; `exercise_id FK CASCADE`; `sort_order`; `target_sets`, `target_reps VARCHAR(50)`, `target_weight_kg`, `target_duration_seconds`, `target_distance_km`, `notes`.

**Problems found.**
- **C-02** — `exercise_id ON DELETE CASCADE` silently removes planned lines on exercise hard-delete.
- **C-03** — No ownership enforcement (public vs own private).
- **H-04** — No CHECK for `target_sets > 0`, non-negative targets, or type-appropriate targets. A duration exercise can carry a weight; a weight exercise can carry a distance.
- **H-04 / TRACK-11** — `target_reps VARCHAR(50)` is flexible but non-numeric; acceptable for `"8-12"`, `"To Failure"`, but prevents analytics. This is a documented trade-off, not a defect.
- No uniqueness on `(template_day_id, sort_order)` (L-04).
- Archived exercises can be added to new lines if validation is bypassed.

**Missing columns / constraints.**
- `CHECK (target_sets > 0)`, `CHECK (target_weight_kg IS NULL OR target_weight_kg >= 0)`, etc.
- Type-aware constraint (see `workout_sets` discussion; impossible without denormalizing `exercise_type` or using triggers).
- Optional `target_type` discriminator to allow CHECKs.

**Recommended changes.**
1. Fix the exercise FK to `RESTRICT` (with controlled coach deletion).
2. Add numeric range CHECKs.
3. Decide whether to denormalize `exercise_type` into line items to enforce type-specific targets at the DB (recommended for `workout_sets`, optional here).
4. Enforce ownership in the service/policy.

**Severity:** Critical (C-02 inherited); High (H-04).

---

## Module 5 — Workout Schedules & Overrides

### 10. `workout_schedules`

**Purpose.** Concrete client plan (personal or coach-assigned), independent of templates; lifecycle active/frozen/replaced/archived.

**Current design.**
- `client_id FK CASCADE`; `coach_id nullable FK CASCADE`; `relationship_id nullable FK SET NULL`; `name`; `type ENUM('personal','coach_assigned')`; `status ENUM('active','frozen','replaced','archived')`; generated `active_client_id` UNIQUE.
- Index `(client_id, status)`, `(relationship_id)`.

**Problems found.**
- **H-01** — No constraint ties `type` to `coach_id`/`relationship_id`: a `personal` row may have a `coach_id`; a `coach_assigned` row may have `relationship_id NULL`. This lets a coach-owned plan masquerade as personal (visible while Free) or vice versa.
- **H-01 / C-03** — No constraint that `coach_id` equals the coach of `relationship_id`, or that `client_id` equals `relationship_id.client_id`. A schedule can reference another coach's relationship/client. This is the most dangerous authorization gap because schedule reads are usually scoped by `coach_id`.
- **C-01** — `coach_id ON DELETE CASCADE` correctly removes coach schedules on coach deletion, but the client's **frozen personal** schedule (coach_id NULL) is untouched and stays frozen. Nothing restores it. The claim "automatically restored" in `01-database-architecture.md` §4.B is not backed by a database mechanism.
- **C-01 / REL-31** — Normal relationship termination is not a delete; `coach_id` remains and the schedule stays active until application code deletes it.
- **M-03** — No `template_id` (by design, decoupled), no `replaced_by_schedule_id`, no `assigned_at`/`replaced_at`/`frozen_at`. `SCHEDULE-15` keeps "replaced" schedules as a reference only; without a link, the reference relationship cannot be reconstructed.
- **SCHEDULE-15** — Assigning a new template must atomically set the old row to `replaced` and insert the new `active` row; the UNIQUE `active_client_id` will reject the insert otherwise. The schema supports it but requires an explicit transaction.
- **SCHEDULE-12** — Personal schedule creation archives the previous; same uniqueness/transaction concern.
- `status='archived'` vs `'replaced'` semantics are not defined (L-07).

**Missing columns / constraints.**
- CHECK: `(type='personal' AND coach_id IS NULL AND relationship_id IS NULL) OR (type='coach_assigned' AND coach_id IS NOT NULL AND relationship_id IS NOT NULL)`.
- Composite FK `(relationship_id, coach_id, client_id)` → a unique key on `coach_client_relationships`.
- Optional `template_id`, `replaced_by_schedule_id`, lifecycle timestamps.

**Recommended changes.**
1. Add the CHECK for type/nullability.
2. Add the composite FK (or a trigger/service guard) so a schedule can only reference a relationship that actually contains that coach and client. This is the single most valuable integrity fix after C-02.
3. Add lifecycle timestamps and `replaced_by_schedule_id` for traceability.
4. Ensure freeze/restore/replace all run in one transaction.

**Severity:** Critical (C-01, C-03); High (H-01).

---

### 11. `workout_schedule_days`

**Purpose.** Weekly recurring days of an assigned schedule, including rest days.

**Current design.**
- `schedule_id FK CASCADE`; `day_of_week`; `name`; `is_rest_day`; `sort_order`.
- UNIQUE `(schedule_id, day_of_week)`; index `(schedule_id, sort_order)`.

**Problems found.**
- **H-04** — Same missing day-range CHECK and rest-day consistency as template days.
- `sort_order` duplicates possible (L-04).

**Missing columns / constraints.**
- `CHECK (day_of_week BETWEEN 1 AND 7)`.

**Recommended changes.**
1. Add the CHECK.
2. Enforce rest-day has no exercises in the service.

**Severity:** High (H-04).

---

### 12. `workout_schedule_exercises`

**Purpose.** Prescribed exercises/targets for a recurring schedule day.

**Current design.**
- `schedule_day_id FK CASCADE`; `exercise_id FK CASCADE`; targets/notes.

**Problems found.**
- **C-02** — `exercise_id ON DELETE CASCADE` deletes prescribed lines from clients' active schedules on exercise hard-delete.
- **C-03** — No ownership enforcement; a coach could insert another coach's private exercise into a client's schedule.
- **H-04** — Missing numeric/target CHECKs.
- **C-01** — This table is deleted when the schedule is deleted, which is correct; the risk is that the parent schedule may not be deleted on termination.
- **H-08** — This table is the convergence point for two cascade paths (`exercises` and `workout_schedules`), which must be verified in MySQL migration/delete tests.

**Missing columns / constraints.**
- Type-aware target constraint (optional), numeric CHECKs.
- Ownership enforcement (composite FK or service).

**Recommended changes.**
1. Replace exercise FK with `RESTRICT`; handle coach deletion explicitly.
2. Add numeric range CHECKs.
3. Enforce library ownership in the service/policy.
4. Test the double-cascade path when deleting a coach.

**Severity:** Critical (C-02); High (H-04, H-08).

---

### 13. `schedule_date_overrides`

**Purpose.** Date-specific override of a weekly schedule (custom date or rest day), per `SCHEDULE-18`.

**Current design.**
- `schedule_id FK CASCADE`; `override_date DATE`; `is_rest_day`; `name`; `notes`.
- UNIQUE `(schedule_id, override_date)`; index `(override_date)`.

**Problems found.**
- **H-04** — `is_rest_day=TRUE` may coexist with override exercises; no constraint.
- **SCHEDULE-18 R4** — "Past dates cannot be edited or overridden" cannot be a simple CHECK because it depends on the current date/timezone; it must be app-enforced. The schema is fine but the rule is not DB-enforced.
- **L-05** — Standalone `INDEX(override_date)` has low selectivity without `schedule_id`; the composite unique already serves per-schedule lookups.
- `SCHEDULE-18 R2` ("stays until the coach removes it") is supported; R5 (removing restores weekly) is supported by deletion.
- **C-02 interaction** — Override exercises inherit the exercise cascade problem.

**Missing columns / constraints.**
- Rest-day consistency (app-level or a CHECK that cannot see child rows — must be app-level).

**Recommended changes.**
1. Keep the UNIQUE `(schedule_id, override_date)`.
2. Remove the standalone `override_date` index unless a cross-schedule date query is planned.
3. Enforce rest-day emptiness in the service.

**Severity:** High (H-04, inherited C-02).

---

### 14. `schedule_override_exercises`

**Purpose.** Prescribed exercises for a custom date override.

**Current design.**
- `schedule_date_override_id FK CASCADE`; `exercise_id FK CASCADE`; targets/notes.

**Problems found.**
- **C-02** — Exercise hard-delete cascades into overrides.
- **C-03** — No ownership enforcement.
- **H-04** — Missing numeric/target CHECKs.

**Missing columns / constraints.**
- Same as schedule exercises.

**Recommended changes.**
1. Exercise FK → `RESTRICT`.
2. Numeric CHECKs.
3. Ownership in service/policy.

**Severity:** Critical (C-02 inherited); High (H-04).

---

## Module 6 — Workout Tracking & History

### 15. `workout_sessions`

**Purpose.** Concrete performed session; top-level anchor for history; client-owned.

**Current design.**
- `client_id FK CASCADE`; `schedule_id nullable FK SET NULL`; `session_date DATE`; `status ENUM('in_progress','completed')`; `started_at`, `completed_at`, `notes`.
- Index `(client_id, session_date)`, `(status)`.

**Problems found.**
- **M-01 / OD-04** — No UNIQUE `(client_id, session_date)`. Multiple sessions per day are allowed. This may be desired (two workouts/day) or a bug; it is an unresolved product question.
- **TRACK-28** — The "today + previous 7 days" window is app-only; the DB accepts any date (including future). That is expected, but it is not documented as a DB limitation.
- **SCHEDULE-18 R3** — "Dates with logged sets are locked" requires querying this table; no DB trigger. App/service.
- `schedule_id ON DELETE SET NULL` is correct and preserves history. Good.
- No `CHECK (completed_at IS NULL OR completed_at >= started_at)`; low risk.
- `status='completed'` vs `completed_at` consistency is app-only.

**Missing columns / constraints.**
- Decision on `(client_id, session_date)` uniqueness.
- Optional `CHECK (session_date <= CURRENT_DATE)` is not allowed (non-deterministic) — app-only.
- Optional `completed_at >= started_at` CHECK (deterministic, allowed).

**Recommended changes.**
1. Resolve OD-04; if one session per day, add UNIQUE `(client_id, session_date)`. If multiple, keep as-is and document.
2. Add the `completed_at >= started_at` CHECK (cheap).
3. Ensure the session service enforces the 7-day window and the R3 lock.

**Severity:** Medium (M-01).

---

### 16. `logged_exercises`

**Purpose.** Exercise performed in a session; immutable name/type snapshots for history.

**Current design.**
- `session_id FK CASCADE`; `exercise_id nullable FK SET NULL`; `exercise_name_snapshot VARCHAR(150) NOT NULL`; `exercise_type_snapshot ENUM NOT NULL`; `sort_order`; `notes`.

**Problems found.**
- **TRACK-19** is correctly modelled: mandatory snapshots + `SET NULL` preserve history after exercise deletion. Good.
- **C-03-adjacent** — If a client logs an exercise that was never in their schedule (direct API), the schema allows it. Not necessarily a problem, but history is not tied to a plan.
- **H-03** — The snapshot type is the only type discriminator; it lives here, not in `workout_sets`. Any DB CHECK on set values would need to query the parent (impossible in a CHECK) or denormalize the type.
- No snapshot of description/media — intentional per `TRACK-19` ("Description and media are not snapshotted"). Correct.
- No `logged_exercise` reference to the source `workout_schedule_exercise`/override line. This means "planned vs actual" cannot be reconstructed after the schedule changes. `PROGRESS-06` does not require it, so this is acceptable but worth noting.
- `sort_order` duplicates possible (L-04).

**Missing columns / constraints.**
- Optional `exercise_type` denormalized here (it already is, as snapshot) — good.
- If set-level CHECKs are required, consider copying `exercise_type_snapshot` into `workout_sets` (or a generated type) so the constraint can be local.

**Recommended changes.**
1. Keep snapshots exactly as designed.
2. If H-03 must be fixed at DB level, add `exercise_type` to `workout_sets` (denormalized, copied at write) and CHECK it there.
3. Document that planned-vs-actual is not stored.

**Severity:** High (inherited H-03); otherwise sound.

---

### 17. `workout_sets`

**Purpose.** Individual set performance; autosaved; supports all four exercise types.

**Current design.**
- `logged_exercise_id FK CASCADE`; `set_number` UNIQUE per logged exercise; `weight_kg`, `reps`, `added_weight_kg`, `duration_seconds`, `distance_km`; `is_completed`, `is_edited`, `last_updated_at`.

**Problems found.**
- **H-03** — There is no `exercise_type` on this table, so MySQL CHECK constraints cannot distinguish a duration set from a weight set. Invalid combinations are allowed: a `duration` exercise can store `weight_kg` and `reps`; a `weight_reps` exercise can store `distance_km`; negative `DECIMAL` values are accepted.
- **H-03** — App-level validation (`StoreWorkoutSetRequest`) is the only guard. The audit brief explicitly asks to separate DB-enforceable constraints from app validation; this is the main place where the DB cannot currently enforce.
- **TRACK-09/10** — `duration_seconds` is optional for distance; correct.
- **L-08** — `is_completed DEFAULT TRUE` is questionable for autosave/partial sets. If a set is created on first keystroke, it may be marked completed prematurely.
- `set_number` UNIQUE is correct for add/remove sets (`TRACK-21`).
- No `reps`/`weight` cross-field rule (e.g. bodyweight may have 0 weight but reps > 0). App-only.

**Missing columns / constraints.**
- `exercise_type` (denormalized) or a generated discriminator.
- CHECKs: `weight_kg >= 0`, `reps >= 0`, `duration_seconds >= 0`, `distance_km >= 0`, `added_weight_kg >= 0`, and type-specific presence rules.
- `CHECK (is_completed IN (0,1))` is implicit via BOOLEAN.

**Recommended changes.**
1. Add `exercise_type ENUM(...)` to `workout_sets`, copied from the parent at insert, and add type-specific CHECKs. This is the recommended way to make H-03 DB-enforceable in MySQL.
2. Alternatively, accept app-only enforcement and document it; but the brief specifically flags this.
3. Reconsider `is_completed` default; use `FALSE` and set on explicit completion.
4. Add non-negative CHECKs regardless.

**Severity:** High (H-03).

---

## Module 7 — Security & Audit

### 18. `audit_logs`

**Purpose.** Administrative audit trail (actor, action, target, IP, timestamp) without workout data.

**Current design.**
- `actor_id nullable FK SET NULL`; `action`, `target_type`, `target_id`, `ip_address`, `user_agent`, `metadata JSON`, `created_at`.
- Index `(action, target_type, target_id)`, `(created_at)`.

**Problems found.**
- **M-07** — `target_id NOT NULL` may not suit system events with no target (e.g. a failed CLI maintenance action). Low impact.
- **M-07** — No index on `actor_id`; Owner audit views filtered by actor will scan.
- **AUDIT-03** — "no unnecessary personal data" must be enforced by convention; `metadata JSON` can hold anything. Not a schema defect, but worth a policy.
- `target_id` has no FK (intentional polymorphic), so dangling references after deletion are expected and acceptable.
- **L-03** — `created_at TIMESTAMP` is subject to the 2038 limit; audit logs are long-lived. `DATETIME` is safer.

**Missing columns / constraints.**
- Optional `request_id`/`route` for traceability.
- Index `(actor_id, created_at)`.

**Recommended changes.**
1. Add `INDEX (actor_id, created_at)`.
2. Consider `target_id` nullable for target-less system events.
3. Use `DATETIME` for `created_at` if logs must outlive 2038 (Laravel default timestamps are `TIMESTAMP`; this is a conscious choice).
4. Keep metadata schema-free but add a service-level allowlist.

**Severity:** Medium (M-07); Low (L-03).

---

## Module 8 — Laravel Framework Support Tables

### 19. `notifications`

**Purpose.** Laravel database notifications (in-app, persistent, read/unread).

**Current design.**
- Standard Laravel shape: `id CHAR(36) PK`, `type`, `notifiable_type`, `notifiable_id`, `data JSON`, `read_at`, timestamps.
- Index `(notifiable_type, notifiable_id, read_at)`.

**Problems found.**
- **H-09** — No FK to `users` (by design for morphs). When a user is deleted, their notifications remain orphaned. Laravel does not auto-delete them.
- **H-09 / privacy** — `data JSON` may embed personal data (e.g. a Join Request notification to a coach containing the client's name/phone). If the client later deletes their account, `ACCOUNT-02` says the account's data is removed, but the coach's notification payload may still contain it. This is a confirmed-rule/privacy inconsistency that needs a retention policy.
- `NOTIF-09` (only relevant notifications) is app-level; no cross-user leakage prevention at DB.
- Standard Laravel shape is otherwise correct.

**Missing columns / constraints.**
- No schema change needed for Laravel compatibility.
- A deletion/retention strategy for notifications (service or scheduled job).

**Recommended changes.**
1. On user deletion, delete `notifications` where `notifiable_id` = user (and, if desired, scrub embedded personal data in other users' payloads).
2. Store notification payloads by reference (IDs) rather than duplicating names/phones where possible.
3. Add a scheduled cleanup for old/read notifications if retention is desired.

**Severity:** High (H-09).

---

### 20. `personal_access_tokens`

**Purpose.** Laravel Sanctum API tokens.

**Current design.**
- Standard Sanctum shape: `id`, `tokenable_type`, `tokenable_id`, `name`, `token` UNIQUE, `abilities`, `last_used_at`, `expires_at`, timestamps.
- Index `(tokenable_type, tokenable_id)`.

**Problems found.**
- **H-09** — No FK to `users` (standard). Tokens for deleted users persist as orphan rows. They are not usable (Laravel resolves `tokenable`), but they retain metadata and are a cleanup/security-hygiene issue.
- `AUTH-14`/`AUTH-22` require token revocation on logout/deactivation/password change. That is app-level (`$user->tokens()->delete()`); the schema supports it.
- Publishing Sanctum's own migration and also hand-creating this table risks a duplicate-table migration conflict; choose one (M-11).

**Missing columns / constraints.**
- None for Sanctum correctness.

**Recommended changes.**
1. Delete tokens on account deletion and on deactivation/password change (domain service).
2. Do not hand-roll the table if `php artisan sanctum:install` is used; otherwise, keep the published schema exactly.
3. Consider `expires_at` policy (`SEC-15`).

**Severity:** High (H-09); Medium (M-11).

---

## Cross-table table-review summary

| # | Table | Primary severity | Main issue IDs |
|---|---|---|---|
| 1 | `users` | High | H-05, H-07, M-12, L-06 |
| 2 | `coach_codes` | High | H-06, M-04 |
| 3 | `join_requests` | High | H-02, H-10, M-05, C-04 |
| 4 | `coach_client_relationships` | Critical | C-01, C-04, M-06 |
| 5 | `exercises` | Critical | C-02, C-03, M-02, M-10 |
| 6 | `exercise_media` | Medium | M-09, M-08 |
| 7 | `workout_templates` | Medium | C-02 (inherited) |
| 8 | `workout_template_days` | High | H-04, L-04 |
| 9 | `workout_template_exercises` | Critical | C-02, C-03, H-04 |
| 10 | `workout_schedules` | Critical | C-01, C-03, H-01, M-03 |
| 11 | `workout_schedule_days` | High | H-04, L-04 |
| 12 | `workout_schedule_exercises` | Critical | C-02, C-03, H-04, H-08 |
| 13 | `schedule_date_overrides` | High | H-04, L-05 |
| 14 | `schedule_override_exercises` | Critical | C-02, C-03, H-04 |
| 15 | `workout_sessions` | Medium | M-01 |
| 16 | `logged_exercises` | High | H-03 (inherited) |
| 17 | `workout_sets` | High | H-03, L-08 |
| 18 | `audit_logs` | Medium | M-07, L-03 |
| 19 | `notifications` | High | H-09 |
| 20 | `personal_access_tokens` | High | H-09, M-11 |

**All 20 proposed tables were reviewed. No additional domain table is strictly missing for the confirmed PRD scope, except the unresolved question of client-owned custom exercises (OD-03).**
