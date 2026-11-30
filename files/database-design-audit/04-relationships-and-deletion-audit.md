# FitGolden — Relationships, Foreign Keys & Deletion/Lifecycle Audit

**Scope:** all 28 relationships catalogued in `03-relationships-and-constraints.md`, all FK actions, and the nine lifecycle scenarios required by the audit brief.  
**Issue IDs** (`C/H/M/L`) are defined in `06-required-changes.md`.

---

## 1. Relationship Catalog Review

`03-relationships-and-constraints.md` §1 claims **27** relationships but actually lists **28 rows** (L-01). The relationships themselves are, for the most part, correctly chosen. The important question is not "does the FK exist?" but "does the FK enforce the business rule, or merely existence?"

| # | Relationship | Cardinality | FK action | Audit verdict |
|---|---|---|---|---|
| 1 | users(Coach) → coach_codes | 1:N | CASCADE | Correct for deletion; "one active code" enforced by generated unique. **H-06** for usability. |
| 2 | users(Client) → join_requests | 1:N | CASCADE | Correct for client deletion; one-pending enforced by generated unique. |
| 3 | users(Coach) → join_requests | 1:N | CASCADE | Deletion removes requests but **C-04** requires notification before cascade. |
| 4 | coach_codes → join_requests | 1:N | CASCADE | Regeneration keeps history; physical code cleanup would delete requests (Medium). |
| 5 | users(Coach) → coach_client_relationships | 1:N | CASCADE | **C-04 / OD-05**: all relationship history (incl. terminated) is deleted with coach. |
| 6 | users(Client) → coach_client_relationships | 1:N | CASCADE | Correct for client hard-delete. |
| 7 | users(Terminator) → coach_client_relationships | 1:N | SET NULL | Correct; preserves relationship row if terminator deleted (but the row itself may be cascaded by #5/#6). |
| 8 | users(Coach) → exercises | 1:N | CASCADE | Correct for private library; public rows have NULL and are unaffected. |
| 9 | exercises → exercise_media | 1:N | CASCADE | Correct. |
| 10 | users(Coach) → workout_templates | 1:N | CASCADE | Correct. |
| 11 | workout_templates → workout_template_days | 1:N | CASCADE | Correct. |
| 12 | workout_template_days → workout_template_exercises | 1:N | CASCADE | Correct. |
| 13 | exercises → workout_template_exercises | 1:N | **CASCADE** | **C-02**: allows silent removal from templates on exercise hard-delete; contradicts LIB-13. |
| 14 | users(Client) → workout_schedules | 1:N | CASCADE | Correct for client hard-delete. |
| 15 | users(Coach) → workout_schedules | 1:N | CASCADE | Correct for REL-31 on coach deletion; does not handle normal termination (C-01). |
| 16 | coach_client_relationships → workout_schedules | 1:N | SET NULL | Clears link on relationship row deletion; not the normal termination path. |
| 17 | workout_schedules → workout_schedule_days | 1:N | CASCADE | Correct. |
| 18 | workout_schedule_days → workout_schedule_exercises | 1:N | CASCADE | Correct. |
| 19 | exercises → workout_schedule_exercises | 1:N | **CASCADE** | **C-02**: deletes prescribed lines from live client schedules. |
| 20 | workout_schedules → schedule_date_overrides | 1:N | CASCADE | Correct. |
| 21 | schedule_date_overrides → schedule_override_exercises | 1:N | CASCADE | Correct. |
| 22 | exercises → schedule_override_exercises | 1:N | **CASCADE** | **C-02**. |
| 23 | users(Client) → workout_sessions | 1:N | CASCADE | Correct for client hard-delete (ACCOUNT-02). |
| 24 | workout_schedules → workout_sessions | 1:N | SET NULL | **Correct and important**: preserves history when a schedule is deleted. |
| 25 | workout_sessions → logged_exercises | 1:N | CASCADE | Correct. |
| 26 | exercises → logged_exercises | 1:N | SET NULL | **Correct and important**: combined with snapshots, preserves history. |
| 27 | logged_exercises → workout_sets | 1:N | CASCADE | Correct. |
| 28 | users(Actor) → audit_logs | 1:N | SET NULL | Correct; audit survives actor deletion. |

### Key conclusion

The FK actions are **safe for hard deletion** but **not sufficient for lifecycle correctness**. Three structural problems dominate:

1. The exercise→line-item CASCADEs (13/19/22) destroy planned data and contradict `LIB-13` (**C-02**).
2. Relationship termination / deactivation is an `UPDATE`, not a `DELETE`, so FK actions do nothing; the required schedule removal/restoration is app-only (**C-01**, **H-07**).
3. There is no FK that enforces **ownership consistency** between the denormalized ids (`coach_id`, `client_id`, `relationship_id`, `coach_code_id`) and their source rows (**C-03**, **H-01**, **H-02**).

---

## 2. Foreign-Key Ownership Review

The audit brief asks whether the schema can prevent a Coach from referencing another Coach's private exercises, templates or schedules. **At the database level, it cannot.**

| Attack / bug | Current DB protection | Real protection |
|---|---|---|
| Coach A adds Coach B's private exercise to a template | FK only checks `exercises.id` exists | Laravel `Rule::exists(... coach_id IS NULL OR coach_id = auth id)` + policy |
| Coach A adds Coach B's private exercise to a client schedule | Same | Same |
| Coach A creates a schedule with `coach_id = A` but `relationship_id` = a relationship of Coach B/client C | None | Service must validate; schema allows it |
| Coach A creates a schedule with `client_id` of a client who is not in the referenced relationship | None | Service must validate |
| Join request with `coach_id = B` but `coach_code_id` belonging to A | None | Service must validate |
| Personal schedule containing a private exercise | None | `SCHEDULE-10` validation |
| Client inserts a second active relationship | Generated UNIQUE prevents | DB + service |
| Client submits a request while With Coach | None | Service / REL-10 (H-10) |

**Consequence.** Authorization correctness depends on every query and write path using the same scopes/policies. One forgotten `where coach_id = auth()->id()` is a data-leak/IDOR. The fix is not "add a policy" — the design already plans policies. The fix is to make the most dangerous combos **structurally impossible** with composite FKs where cheap, and to centralize the rest in one repository/service layer.

### Recommended composite FKs

1. `coach_codes` add `UNIQUE (id, coach_id)`; `join_requests` add composite FK `(coach_code_id, coach_id)`.
2. `coach_client_relationships` add `UNIQUE (id, coach_id, client_id)`; `workout_schedules` add composite FK `(relationship_id, coach_id, client_id)` (null columns allow personal rows).
3. `exercises` add `UNIQUE (id, coach_id)`; template/schedule/override line items add `exercise_owner_id` and composite FK `(exercise_id, exercise_owner_id)` to `exercises(id, coach_id)` **only if** the product accepts the denormalization. A cheaper alternative is to enforce public-or-own in one `ExerciseRepository` used everywhere and to add integration tests.

> **Note:** MySQL requires the referenced columns of a composite FK to have a unique index. Because `coach_id` is nullable in `exercises`, the unique index `(id, coach_id)` still works (id is already unique). NULL matching is fine because `exercise_owner_id` can be NULL for public exercises; MySQL's default `MATCH SIMPLE` treats a NULL component as "no constraint check", which is exactly the desired public-library behaviour. Validate this with a small test before adopting.

---

## 3. Cascade Matrix — Audit Verdict

The matrix in `03-relationships-and-constraints.md` §3 is directionally correct but overstates "automatic" behaviour.

| Action | What the DB actually does | What the business requires | Gap |
|---|---|---|---|
| Client deletes account | Cascades: schedules, days, exercises, overrides, sessions, logged exercises, sets, relationships, requests. | ACCOUNT-02: remove all client data. | Correct, except **H-09** (tokens/notifications) and notification payload privacy. |
| Coach deletes account | Cascades: codes, requests, all relationships, private exercises, templates, coach schedules. Sets `sessions.schedule_id=NULL`, `logged_exercises.exercise_id=NULL`. | ACCOUNT-04/05/06/07 + REL-31 + SCHEDULE-20. Clients preserved; assigned schedules removed; **frozen personal schedules restored**; clients notified. | **C-01** (restore not automatic), **C-04** (notify before cascade), **C-02** (line-item cascade), **OD-05** (relationship history). |
| Coach deactivated | Nothing (column update). | ACCOUNT-08–14, REL-29: end relationships, remove schedules, restore personal, close/notify requests, keep library/templates, code unusable. | **H-07** — all app-level. |
| Client deactivated | Nothing (column update). | ACCOUNT-19: end relationship, remove assigned schedule, keep history. | **H-07**. |
| Relationship terminated | Nothing (status update). | REL-31 + SCHEDULE-20: delete coach schedules, restore personal, revoke access, notify. | **C-01** — all app-level; must be one transaction. |
| Exercise archived | Nothing (flag). | Stays in existing plans/history, hidden from pickers. | Correct; app enforces picker. |
| Exercise hard-deleted | Cascades into template/schedule/override lines; `logged_exercises.exercise_id=NULL`. | LIB-13: must only happen when unreferenced. | **C-02** — direct contradiction. |
| Schedule replaced | Nothing (status/insert). | Old `replaced`, new `active`, notification. | Works only in a transaction; UNIQUE forces ordering. |
| Join request cancelled/rejected/expired | Status update only. | New request allowed after cancel; 7-day cooldown after reject; notify on expiry. | Correct with app/service + scheduler. |
| Coach deactivated/deleted → pending requests | On delete: cascade. On deactivate: nothing. | REL-29: close + notify. | **C-04/H-07**; enum lacks terminal "closed" (OD-02). |

---

## 4. Scenario-by-Scenario Lifecycle Analysis

### 4.1 Client account deletion (hard delete — ACCOUNT-01/02/03/16/17)

**Must be deleted**
- `users` row.
- `join_requests` where `client_id` (pending and historical).
- `coach_client_relationships` where `client_id` (active and terminated).
- `workout_schedules` where `client_id` (personal + coach-assigned) → days → exercises → overrides → override exercises.
- `workout_sessions` where `client_id` → `logged_exercises` → `workout_sets`.
- `personal_access_tokens` for the user (app/service; no FK).
- `notifications` where `notifiable_id` = user (app/service; no FK).

**Must remain**
- The Coach account(s) and their library/templates.
- Other clients' data.
- `audit_logs` (actor/target may become NULL/dangling, by design).
- If With Coach: the Coach must be **notified before** the relationship row disappears (`NOTIF-14`). Because `coach_client_relationships` cascades, the service must capture `coach_id` first.

**Archive?** No — PRD says permanent deletion; backups are an operational concern (`ACCOUNT-21`), not a soft-delete column.

**FK actions:** as designed (CASCADE from `client_id`). `workout_sessions.schedule_id` and `logged_exercises.exercise_id` SET NULL do not prevent the client-owned session cascade — that is correct per ACCOUNT-02.

**Transaction:** Yes — capture affected coach + notifications, delete tokens/notifications, then delete the user. One `DB::transaction`.

**Critical gap:** A bare `$user->delete()` does not delete tokens/notifications and cannot notify. **C-04 / H-09.**

---

### 4.2 Client account deactivation (ACCOUNT-19)

**Must happen**
- Set `account_status='deactivated'`, `deactivated_at=now()`.
- Revoke tokens.
- End active relationship (set status terminated, `ended_at`, `ended_reason`).
- Delete coach-assigned schedule(s) for that relationship (REL-31).
- Restore frozen personal schedule (SCHEDULE-20) — the client cannot log in, but the data must be consistent for reactivation.
- Keep all history.
- Notify Coach and Client (`NOTIF-12`).

**Must remain:** everything except active relationship/schedule.

**FK actions:** none fire (this is an UPDATE). **H-07.**

**Transaction:** Yes.

---

### 4.3 Coach account deletion (hard delete — ACCOUNT-04/05/06/07, REL-05/29/31)

**Must be deleted**
- `users` row (Coach).
- `coach_codes` (all iterations).
- `join_requests` to/from this coach (pending closed, historical removed by cascade).
- `coach_client_relationships` (active and, by cascade, terminated).
- `exercises` where `coach_id` (private library) → `exercise_media`.
- `workout_templates` → days → template exercises.
- `workout_schedules` where `coach_id` → days → schedule exercises → overrides → override exercises.

**Must remain**
- Every Client account.
- Every Client's `workout_sessions`, `logged_exercises`, `workout_sets` (`schedule_id`/`exercise_id` set NULL; snapshots preserve name/type).
- Every Client's personal schedule rows (coach_id NULL) — but see below.
- `audit_logs` (actor becomes NULL where applicable).

**Must be restored (not a FK action)**
- Each affected client's **frozen personal schedule → active** (SCHEDULE-20, ACCOUNT-07).
- Each affected client is notified (`NOTIF-13`).
- Each pending request's client is notified (`REL-29`) before the request row cascades.

**FK actions:** the cascades delete the right rows, but they execute **before** any application hook can read the affected clients. Therefore the service must:
1. Query affected clients, pending requests, and relationships **before** deleting the coach.
2. Restore frozen personal schedules **inside the same transaction**.
3. Create notifications.
4. Delete the coach (letting cascades finish the rest).
5. Optionally re-verify no personal schedule remains `frozen`.

**Transaction:** Yes, mandatory.

**Critical gap:** `frozen` personal schedules are not restored by any FK. If coach deletion happens through cascade only, clients end up Free with a permanently hidden personal schedule. **C-01** is the most serious lifecycle defect in the design.

**Second gap:** `exercise_id CASCADE` means while the coach is being deleted, private exercises are deleted and their line items cascade. That part is desired here, but the same CASCADE is dangerous for ordinary exercise deletion (**C-02**). The fix is to change the line-item FKs to `RESTRICT` and to delete schedules/templates **before** private exercises in the coach-deletion service.

---

### 4.4 Coach account deactivation (ACCOUNT-08–14, REL-29)

**Must happen**
- Set `account_status='deactivated'`, `deactivated_at`.
- Revoke tokens.
- Terminate all active relationships.
- Delete all coach-assigned schedules.
- Restore all frozen personal schedules.
- Close pending Join Requests (status semantics — OD-02) and notify clients.
- Keep private library and templates (ACCOUNT-12).
- Keep the Coach Code but make it unusable (ACCOUNT-14, REL-06).
- Notify affected clients (NOTIF-13).

**Must remain:** library, templates, client accounts, history.

**FK actions:** none (UPDATE). **H-07** and **H-06**.

**Transaction:** Yes.

---

### 4.5 Relationship termination (REL-19–25, REL-31, SCHEDULE-20)

**Must happen (single transaction)**
1. `UPDATE coach_client_relationships SET status='terminated', ended_at=now(), ended_by_user_id=..., ended_reason=...`.
2. Delete `workout_schedules WHERE client_id AND type='coach_assigned'` (including `replaced` rows).
3. `UPDATE workout_schedules SET status='active' WHERE client_id AND type='personal' AND status='frozen'`.
4. Notify the other party (`NOTIF-07` for coach-ended, `NOTIF-11` for client-ended; `NOTIF-12` for Owner-ended).
5. Do **not** touch sessions/logged exercises/sets.

**Must remain:** all history; the terminated relationship row (REL-25); the client account; the coach account.

**FK actions:** none fire except cascade from the schedule deletion (`days`, `exercises`, `overrides`, and `sessions.schedule_id SET NULL`).

**Transaction:** Yes. Without it, a failure between step 2 and 3 leaves the client with **no active schedule** (personal frozen, assigned deleted).

**Gap:** the design documents the transaction in `03` §2.C but the schema does not enforce that the transaction is used. This must be captured as a mandatory implementation rule.

---

### 4.6 Exercise archiving (LIB-11, LIB-12)

**Must happen**
- `is_archived=1`, `archived_at=now()`.
- Remove from selection pickers; keep in existing templates, schedules, overrides, history.
- Edits still apply live to name/description/media (LIB-12).

**Must remain:** all line items and history.

**FK actions:** none.

**Transaction:** not required.

**Correct in the current design.** The only gap is that archived exercises can still be inserted into new plans if validation is bypassed; app-only.

---

### 4.7 Exercise permanent deletion (LIB-13)

**Business rule:** an exercise is physically removed **only when nothing references it**, or when its owning account is permanently deleted.

**Current design:** `CASCADE` from template/schedule/override line items.

**Result:** The database will happily delete a referenced exercise and silently delete the planned line items from every template and assigned schedule. It also means an Owner accidentally hard-deleting a public exercise (instead of archiving) wipes it from every coach's templates and every client's schedule.

**Recommendation**
- Change `workout_template_exercises.exercise_id`, `workout_schedule_exercises.exercise_id`, and `schedule_override_exercises.exercise_id` to `ON DELETE RESTRICT`.
- Coach deletion then must delete schedules/templates before private exercises (all inside one transaction). This is slightly more code but restores the confirmed rule and removes silent data loss.
- `logged_exercises.exercise_id` stays `SET NULL` with snapshots.

**Transaction:** required for the coach-deletion path.

**Severity:** Critical (**C-02**).

---

### 4.8 Workout schedule replacement (SCHEDULE-15)

**Must happen**
- Set old `coach_assigned` schedule to `status='replaced'` (kept as reference while the relationship lasts).
- Insert the new schedule as `active`.
- Notify the client (batched per SCHEDULE-16).
- On relationship end, delete all `coach_assigned` schedules, including `replaced` ones.

**Constraint:** `UNIQUE(active_client_id)` means the old row must be demoted **before** the new row is inserted. Both operations must be in one transaction.

**History:** `workout_sessions.schedule_id` SET NULL when the replaced/assigned schedule is finally deleted; history remains.

**Gap:** no `replaced_by_schedule_id`; the reference relationship is not reconstructable (M-03).

---

### 4.9 Join Request cancellation, rejection, expiration (REL-11, REL-26, REL-27, REL-30)

| Transition | Who | DB action | Notes |
|---|---|---|---|
| pending → cancelled | Client | `status='cancelled'`, `status_updated_at=now()` | `pending_client_id` becomes NULL → new request allowed (REL-26). |
| pending → rejected | Coach | `status='rejected'`, `status_updated_at=now()` | Starts 7-day cooldown (REL-30) per `(client_id, coach_id)`. |
| pending → expired | Scheduler | `status='expired'`, `status_updated_at=now()` | Notify client (NOTIF-15). |
| pending → accepted | Coach | `status='accepted'`, create relationship + freeze personal schedule | Atomic (REL-28); unique `active_client_id` is the backstop. |
| pending → closed | System | No value exists | **OD-02** for coach deactivation/deletion. |

The generated `pending_client_id` correctly guarantees one pending request. The 7-day cooldown index is correct. Expiry needs the scheduled job. The only unresolved piece is the terminal status for system closure (OD-02) and cross-table `REL-10` (H-10).

---

## 5. Historical Data Preservation — Invariant Check

**Confirmed requirement** (`TRACK-17`, `TRACK-19`, `BR-8`): a client's history must survive relationship termination, coach deletion, and exercise archive/deletion.

| Destruction vector | Preserved? | Mechanism |
|---|---|---|
| Relationship terminated | Yes | Sessions are client-owned; no cascade. |
| Coach deleted | Yes | `sessions.schedule_id SET NULL`; `logged_exercises.exercise_id SET NULL`; snapshots. |
| Coach deactivated | Yes | No deletion. |
| Exercise archived | Yes | Link retained; snapshots. |
| Exercise hard-deleted | Yes for history, **No for planned templates/schedules** | `logged_exercises` snapshots survive; line-item CASCADE destroys plans (**C-02**). |
| Client deletes account | No (by design) | CASCADE deletes all client history (ACCOUNT-02). |
| Client deactivated | Yes | No deletion. |
| Delegated/direct schedule deletion | Yes for sessions | `SET NULL` on `workout_sessions.schedule_id`. |

**Verdict:** The **history** invariant is correctly designed. The **planned-workout** invariant is not (C-02). The **personal schedule restoration** invariant is not (C-01).

**Snapshot sufficiency check.** `TRACK-19` requires name + type only; the design stores exactly those, and explicitly not description/media. This is sufficient for a readable history. It is **not** sufficient to reconstruct the exercise's media/instructions after deletion — which the PRD accepts. No change needed.

---

## 6. Transaction Requirements (Mandatory)

The following multi-step operations must run in a single `DB::transaction` with appropriate locking. None of them can be safely replaced by a single `DELETE`/`UPDATE`.

| Operation | Steps | Lock |
|---|---|---|
| Join Request acceptance (REL-28) | lock request + client, verify pending/free/coach-active, accept, create relationship, freeze personal schedule | `lockForUpdate()` on request and client |
| Join Request creation (REL-10) | check no active relationship, check rate/cooldown, insert pending | lock client row |
| Relationship termination | terminate, delete coach schedules, restore personal, notify | lock relationship + personal schedule |
| Coach deletion | capture affected clients/requests, restore personal, notify, delete coach | lock coach + affected clients |
| Coach deactivation | terminate relationships, delete schedules, restore personal, close requests, notify | lock coach + affected clients |
| Client deletion | capture coach, notify, delete tokens/notifications, delete client | lock client |
| Client deactivation | end relationship, delete schedule, restore personal, notify | lock client + relationship |
| Code regeneration (REL-07) | revoke old, insert new | unique index + transaction |
| Schedule replacement (SCHEDULE-15) | demote old, insert new, notify | transaction (unique index backstop) |
| Exercise hard-delete (service) | verify unreferenced, delete media, delete | transaction + `RESTRICT` backstop |

---

## 7. Required FK/Constraint Changes (Summary)

| # | Change | Reason | Issue |
|---|---|---|---|
| 1 | `workout_template_exercises.exercise_id`, `workout_schedule_exercises.exercise_id`, `schedule_override_exercises.exercise_id` → `RESTRICT` | Preserve LIB-13; stop silent plan loss | C-02 |
| 2 | Add composite FK `join_requests (coach_code_id, coach_id)` → `coach_codes (id, coach_id)` | Prevent code/coach mismatch | H-02 |
| 3 | Add composite FK `workout_schedules (relationship_id, coach_id, client_id)` → `coach_client_relationships (id, coach_id, client_id)` | Prevent cross-coach schedule forging | H-01/C-03 |
| 4 | Add CHECK on `workout_schedules` type/nullability | Prevent invalid personal/coach rows | H-01 |
| 5 | Add `exercise_type` to `workout_sets` + type-specific CHECKs | Make H-03 DB-enforceable | H-03 |
| 6 | Add numeric/day/rest CHECKs | Data quality | H-04 |
| 7 | Keep `workout_sessions.schedule_id SET NULL` and `logged_exercises.exercise_id SET NULL` | History preservation | Correct as-is |
| 8 | Do **not** use `ON DELETE SET NULL` for coach-assigned schedules | REL-31 requires removal | Correct as-is |

> **Migration caution (H-08):** changes 1 and 3 alter cascade topology. After the change, deleting a coach no longer cascades from exercises into schedule line items; the deletion order must be schedules → templates → exercises. Test in a disposable MySQL 8.0.16+ database before writing the final migration.
