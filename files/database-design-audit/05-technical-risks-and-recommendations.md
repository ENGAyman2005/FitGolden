# FitGolden — Technical Risks & Recommendations (MySQL / Laravel)

**Target stack audited:** MySQL 8.0+ (CHECK constraints require **8.0.16+**), Laravel 10/11, PHP 8.2+, Sanctum.  
**Issue IDs** are defined in `06-required-changes.md`.

This document separates verified technical facts from recommendations. Anything marked *Assumption* must be tested against the exact production MySQL build.

---

## 1. MySQL Compatibility

### 1.1 Version floor

| Feature used by the design | Minimum version | Notes |
|---|---|---|
| Stored generated columns (`GENERATED ALWAYS AS … STORED`) | MySQL 5.7+ / MariaDB 10.2+ | Used for `active_coach_id`, `pending_client_id`, `active_client_id`, `active_client_id` (schedule). |
| Enforced `CHECK` constraints | **MySQL 8.0.16+** / MariaDB 10.2+ | If the target is MySQL 8.0.0–8.0.15, CHECKs are parsed and ignored. The design says "8.0+" but must pin **≥ 8.0.16** if CHECKs are added. |
| `JSON` type | 5.7+ | `notifications.data`, `audit_logs.metadata`. |
| Functional indexes / partial unique indexes | Not supported in MySQL | Correctly avoided by the generated-column approach. |
| `ON DELETE SET NULL` / `CASCADE` | InnoDB, all modern versions | Requires indexed FK columns (Laravel/MySQL create them). |
| `DATETIME` vs `TIMESTAMP` | — | `TIMESTAMP` limited to 2038-01-19 (L-03). |

**Recommendation:** declare the supported floor explicitly as **MySQL 8.0.16+** (or MariaDB 10.4+ with its own CHECK semantics tested). Drop "8.0+" as ambiguous.

### 1.2 Generated columns — verified behaviour and caveats

The "one active row" pattern is valid:

```sql
active_client_id BIGINT UNSIGNED
  GENERATED ALWAYS AS (IF(status = 'active', client_id, NULL)) STORED,
UNIQUE KEY uq_active_client_relationship (active_client_id)
```

- MySQL treats `NULL` values in a `UNIQUE` index as distinct, so many non-active rows (NULL) coexist while duplicate non-null `client_id`s are rejected. **Verified correct.**
- The expression is deterministic and references only same-row columns. **Verified valid.**
- **Caveat:** the generated column expression is evaluated on every write; changing `status` or `client_id` re-evaluates it. This is intended, but it means `status` must never be written with an unexpected enum value (MySQL in strict mode rejects invalid enum values).
- **Caveat (Laravel):** `$table->unsignedBigInteger('active_client_id')->storedAs("IF(status = 'active', client_id, NULL)")->nullable()` must be emitted **after** `status` and `client_id` in the Blueprint. Laravel builds a single `CREATE TABLE`, so forward references usually work, but the ordering is safer.
- **Caveat (MariaDB):** MariaDB's generated-column syntax and enum comparison are compatible, but MariaDB's `UNIQUE` + generated-column behaviour and CHECK enforcement differ subtly across 10.4/10.5. Do not claim MariaDB support without a test matrix.

**Risk H-08 / migration:** the schema has **multiple cascade paths into `workout_schedule_exercises`** — one from `exercises` and one from `workout_schedules`:
- `exercises` → `workout_schedule_exercises` (row 19)
- `workout_schedules` → `workout_schedule_days` → `workout_schedule_exercises` (rows 17–18)

MySQL/InnoDB generally supports multiple cascade paths (unlike SQL Server), but cascade depth and ordering must be tested; deep cascades also interact badly with failing statements. Add integration tests that delete a coach with templates, random schedules, overrides, sessions and logged sets, and assert the final state. If the audit-recommended `RESTRICT` change (C-02) is adopted, this double-cascade path disappears for the exercise side, which is another reason to adopt it.

### 1.3 Collation and code uniqueness

- `coach_codes.code` is described as "case-insensitive", but uniqueness actually depends on the column collation (`utf8mb4_0900_ai_ci` in MySQL 8 is case-insensitive; a `utf8mb4_bin` column is not). **Fix:** store codes uppercase and compare uppercase, and/or pin the collation explicitly.
- Phone uniqueness has the same collation concern, but the bigger issue is canonicalization (H-05).

### 1.4 Timezone and `DATE`

- `session_date`/`override_date` as `DATE` is the correct choice for Cairo calendar days.
- **Africa/Cairo observes DST** (reintroduced 2023). Converting a user's "today" to `DATE` must use `Carbon::now('Africa/Cairo')->toDateString()`, never UTC date arithmetic. This is app-level but must be centralized in one helper; otherwise "last 7 days" (`TRACK-28`) and R4 (`SCHEDULE-18`) will disagree at DST boundaries.
- `TIMESTAMP` columns store UTC; good for system events. `DATE` columns are timezone-free; good for calendar days.

### 1.5 `TIMESTAMP` 2038

All `created_at`/`updated_at`/`*_at` use `TIMESTAMP`. Audit logs and workout history are long-lived; MySQL `TIMESTAMP` overflows in January 2038. **Recommendation:** use `DATETIME` for `audit_logs.created_at` and any long-retention history table, or accept the limit explicitly. Low severity but cheap to avoid.

---

## 2. Laravel Migration Risks

### 2.1 Foreign-key creation order

The schema has a long dependency chain. A safe creation order is:

```
users
  → coach_codes
  → join_requests (needs users, coach_codes)
  → coach_client_relationships (needs users)
  → exercises (needs users)
  → exercise_media (needs exercises)
  → workout_templates (needs users)
  → workout_template_days (needs workout_templates)
  → workout_template_exercises (needs workout_template_days, exercises)
  → workout_schedules (needs users, coach_client_relationships)
  → workout_schedule_days (needs workout_schedules)
  → workout_schedule_exercises (needs workout_schedule_days, exercises)
  → schedule_date_overrides (needs workout_schedules)
  → schedule_override_exercises (needs schedule_date_overrides, exercises)
  → workout_sessions (needs users, workout_schedules)
  → logged_exercises (needs workout_sessions, exercises)
  → workout_sets (needs logged_exercises)
  → audit_logs (needs users)
  → notifications (Laravel)
  → personal_access_tokens (Sanctum)
```

**Risks:**
- `workout_schedules` references `coach_client_relationships`, which itself must exist before schedules. Do not try to create them in the same migration in the wrong order.
- `workout_sessions` references `workout_schedules`; if a future change makes `schedule_id` NOT NULL, backfill must happen before adding the FK.
- Self-referencing or circular FKs are not present — good.

### 2.2 Generated columns in Laravel

- `->storedAs()` emits `GENERATED ALWAYS AS (...) STORED`. It works on MySQL 5.7+/8.0.
- Adding a `->unique()` on the generated column in the **same** Blueprint is supported, but on some Laravel/MySQL combinations the index creation is emitted before the generated column is committed. If that happens, split into two migrations (`Schema::table` add column, then add unique index).
- **Changing** a generated expression later requires dropping/re-adding the column and its index. Plan for this if the "active" semantics change.
- Do **not** place a foreign key on a generated column; the design correctly does not.

### 2.3 Enum columns

- `$table->enum()` is convenient but changing enum values later requires raw `ALTER TABLE` (Doctrine DBAL is no longer bundled in Laravel 11). Treat the status enums as schema-stable; if `join_requests.status` needs a new `closed` value (OD-02), plan a dedicated migration.
- MySQL strict mode rejects invalid enum values with an error (good) but application must map statuses carefully.

### 2.4 Cascade ordering and mass deletion

- `User::delete()` triggers MySQL cascades, not Eloquent events. Observers/listeners (`deleting`, `deleted`) **do** fire for the Eloquent model, but they fire **before/around** the cascade and cannot see/repair rows that the cascade will remove. Do not rely on `deleted` events to restore personal schedules or notify affected users.
- **Recommendation:** implement a `DeleteUserAccount` domain service that performs all pre-delete reads/writes and then deletes the row inside one transaction (C-04).

### 2.5 Sanctum and framework tables

- Publishing Sanctum's own migration **and** hand-creating `personal_access_tokens` produces duplicate migrations. Use one approach.
- `notifications` must use the UUID morph variant (`$table->uuidMorphs('notifiable')` + `uuid('id')->primary()`) to match the design's `CHAR(36)`. If standard bigint morphs are used, `notifiable_id` must be `unsignedBigInteger`.
- If `QUEUE_CONNECTION=database` or `CACHE_STORE=database`, Laravel expects `jobs`, `failed_jobs`, `cache`, `cache_locks`. The design includes none of these. Either use `sync`/`file`/`redis`, or add the tables (M-11).
- `password_reset_tokens` is intentionally omitted; do not enable Laravel's `Password::sendResetLink` broker without it. Owner-assisted reset uses `must_change_password` — correct per AUTH-11/AUTH-17.

### 2.6 Index naming and limits

- MySQL identifiers max 64 characters. All proposed names are well under the limit.
- Composite index key length: `utf8mb4` VARCHAR(150) = 600 bytes; within the 3072-byte InnoDB limit.
- `INDEX (client_id, coach_id, status, status_updated_at)` is fine.
- `INDEX (notifiable_type, notifiable_id, read_at)` is fine.

### 2.7 `lockForUpdate()` correctness

- `lockForUpdate()` only works inside a transaction and on InnoDB. The documented acceptance code is correct in principle.
- Locking the **client** row does not automatically lock the **relationship** or **request** rows; lock every row whose invariant you read. The acceptance snippet locks request + client — good. Termination must also lock the relationship (or rely on unique constraints as a backstop).

---

## 3. Index and Constraint Risks

| Area | Risk | Recommendation |
|---|---|---|
| Active uniqueness | Generated unique is the only DB guarantee; non-transactional writes can fail with a hard duplicate-key error instead of a friendly message | Catch duplicate-key and translate to a domain conflict; still keep the DB guard |
| Phone | DB unique is byte/format-sensitive | Normalize and store canonical `+20…`; add a defensive CHECK |
| Template/schedule ownership | Only app validation | Centralize `Rule::exists` in one reusable rule; add feature tests for cross-coach access |
| `workout_schedules` invariant | No CHECK/composite FK | Add CHECK + composite FK (H-01) |
| `join_requests` code/coach | No composite FK | Add composite FK (H-02) |
| Archived exercises | No DB guard against adding to new plans | App rule + test; do not try to encode "is_archived=false" in a FK |
| `target_reps` | Free text prevents numeric analytics | Accept for MVP (TRACK-11); if analytics are added, split numeric min/max and a label |
| `SET NULL` columns | `workout_sessions.schedule_id`, `logged_exercises.exercise_id` must stay nullable | Verify nullable in migration; do not "tighten" later |
| `is_completed DEFAULT TRUE` | Autosave may create completed sets prematurely | Change default to `FALSE` or set explicitly (L-08) |

---

## 4. Performance Concerns

The MVP is small (single owner, pilot coaches), so performance is not a blocker, but these are the places that will matter:

1. **History queries** — `workout_sessions (client_id, session_date)` and `logged_exercises (exercise_id)` support per-exercise history. `workout_sets (logged_exercise_id, set_number)` is unique. Good.
2. **Previous-performance lookup (`TRACK-26`)** — needs a join from `logged_exercises` to sessions filtered by client + exercise. Add `INDEX (exercise_id, session_id)` on `logged_exercises` if the existing `INDEX (exercise_id)` is insufficient (it usually is fine when joined with sessions).
3. **Coach client list** — `coach_client_relationships (coach_id, status)` supports it. Good.
4. **Join request inbox** — `join_requests (coach_id, status)` supports it. Good.
5. **Expiry job** — `join_requests (status, expires_at)` supports it. Good.
6. **Owner user search (`SEARCH-05`)** — only `role`/`account_status` and phone are indexed. `LIKE '%name%'` will scan; acceptable at MVP scale, or add a FULLTEXT index if needed.
7. **Exercise search (`SEARCH-01/02`)** — `INDEX(name)` supports prefix search only; `%term%` scans. `SEARCH-02` filters have no columns (M-02). Decide whether search is prefix-only or full-text.
8. **Notifications** — standard composite index is fine.
9. **`audit_logs`** — add `(actor_id, created_at)` if Owner views by actor (M-07).
10. **JSON payloads** — do not query inside `notifications.data`/`audit_logs.metadata`; if filtering is needed, promote fields to columns.

**Pagination:** every list endpoint (history, clients, requests, library, audit) must be paginated; the schema supports it with the indexes above.

---

## 5. Data Integrity Risks

| Risk | Example | Current guard | Recommended guard |
|---|---|---|---|
| Invalid set combination | duration exercise stores `weight_kg=50, reps=10` | Laravel only | Add `exercise_type` to `workout_sets` + CHECK (H-03) |
| Negative values | `weight_kg=-5` | `UNSIGNED` not used for DECIMAL | CHECK `>= 0` (H-03/H-04) |
| Cross-coach exercise | Coach A inserts Coach B's exercise id | None | Composite FK or central repository (C-03) |
| Schedule forged relationship | `relationship_id` of another coach | None | Composite FK (H-01) |
| Code/coach mismatch | request coach ≠ code coach | None | Composite FK (H-02) |
| Phone duplicates | local vs international | App normalization | CHECK + canonical storage (H-05) |
| Rest day with exercises | rest day has child exercises | None | Service rule (H-04) |
| Day 0 / day 8 | `day_of_week=0` | None | CHECK 1..7 (H-04) |
| Orphan notifications/tokens | deleted user | None | Delete in service (H-09) |
| Frozen schedule stuck | coach deleted | None | Domain service + verification (C-01) |
| `replaced` schedule lingering | relationship ended via direct update | None | Domain service (C-01) |

**Principle:** MySQL should enforce *single-row, deterministic* facts (ranges, nullability, uniqueness, same-row consistency). Laravel must enforce *cross-row and cross-table* facts. Do not claim a rule is "DB-enforced" if it depends on another table.

---

## 6. Security & Ownership Risks

1. **IDOR via denormalized ids (High).** `workout_schedules.coach_id` and `client_id` are authorization keys. If they can disagree with `relationship_id`, a schedule can be read by the wrong coach. Fix H-01 and centralize schedule queries.
2. **Cross-coach library leakage (High).** Every read of `exercises` must include `(coach_id IS NULL OR coach_id = auth id)` unless the caller is the Owner or an active client of that coach. Put this in a global scope/repository, not in individual controllers.
3. **Owner workout-data boundary (Confirmed).** The Owner must never see schedules/sessions/sets. Because the Owner has DB access, this is policy-level; ensure no admin endpoint joins workout tables. `OWNER-07`/`OWNER-09`.
4. **Immediate revocation (REL-23/TRACK-18).** Policies must re-check the **active** relationship on every request; do not cache "is my client" in a token/session. The derived client state is helpful but the coach→client access check must query the relationship status.
5. **Media access (`MEDIA-08`).** Protected disk paths are correct; ensure the streaming endpoint authorizes by exercise ownership/active relationship, not just authentication.
6. **Token hygiene (H-09).** Delete tokens on deletion/deactivation/password change; consider expiring unused tokens (`SEC-15`).
7. **Audit privacy (`AUDIT-03`).** Never store phone numbers, names, weights or media URLs in `audit_logs.metadata`; store ids and status transitions only.
8. **Notification payload privacy (H-09).** Storing the client's name/phone in a coach's notification means client deletion does not erase it. Prefer ids + a frontend lookup, or scrub payloads on deletion.
9. **Rate limiting (`SEC-03`).** Implemented in Laravel (cache-backed). Ensure the cache store is shared across app instances if the deployment scales horizontally.
10. **Mass assignment.** Never allow `role`, `account_status`, `coach_id`, `is_archived` to be mass-assigned from request input; use explicit DTOs.

---

## 7. Framework-Table Decision (restates Decision 9 of the brief)

| Table | Include? | Reason |
|---|---|---|
| `notifications` | **Yes** | Confirmed requirement (`NOTIF-01/03`, PRD §12.10). |
| `personal_access_tokens` | **Yes (proposed)** | Sanctum is the natural fit for a token API. Technical choice, not a PRD mandate. Must align with the installed Sanctum version. |
| `password_reset_tokens` | No | Owner-assisted reset; no self-service reset links (AUTH-17). |
| `jobs`, `failed_jobs` | Only if `QUEUE_CONNECTION=database` | Notifications can be synchronous; expiry can be a scheduler command. Decide the queue driver. |
| `cache`, `cache_locks` | Only if `CACHE_STORE=database` | Rate limiting needs a shared store in multi-instance deployments. |
| `sessions` | No | Token API; no cookie sessions required. |
| `migrations` | Always (Laravel) | Not a domain table. |

---

## 8. Summary of Technical Verdicts

- The design is **implementable** in Laravel + MySQL 8.0.16+ with no exotic features.
- The generated-column uniqueness pattern is **valid and recommended**.
- The main technical risks are **cascade topology (C-02, H-08)**, **missing cross-row constraints (C-03, H-01, H-02)**, **app-only lifecycle side effects (C-01, C-04/H-07)**, and **framework/queue/cache table decisions (M-11)**.
- None of the risks requires abandoning the architecture; all are correctable with targeted FK/CHECK changes and a small number of domain services.
