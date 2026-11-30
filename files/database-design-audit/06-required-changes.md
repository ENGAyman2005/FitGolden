# FitGolden — Required Changes (Prioritized Action List)

**Purpose:** the single authoritative issue registry for this audit. Every issue referenced in `01`, `02`, `03`, `04`, `05` and `07` is defined here.  
**Business decision required?** "Yes" means the owner must approve an option in `07-open-decisions-for-owner.md`; "No" means a purely technical correction.

**Totals:** 4 Critical · 10 High · 12 Medium · 8 Low = **34 issues**, plus **9 open decisions** (OD-01 … OD-09).

---

## A. Mandatory Corrections — Critical (must fix before approval)

### C-01 — Frozen personal schedule is never restored by the schema
| Field | Detail |
|---|---|
| Severity | **Critical** |
| Affected | `01-database-architecture.md` §4.A/§4.B; `02` `workout_schedules.status`; `03` §2.C/§3; `workout_schedules`, `coach_client_relationships` |
| Exact problem | On coach deletion the DB cascades `workout_schedules.coach_id`, which removes coach-assigned schedules but leaves the client's **personal** schedule at `status='frozen'` (coach_id NULL). On normal relationship termination nothing in the DB runs at all. The docs claim the personal schedule is "automatically restored", but no FK, trigger or generated column does it. A client can therefore become `Client Free` with no visible personal schedule, violating ACCOUNT-07, REL-22, SCHEDULE-14 and SCHEDULE-20. |
| Recommended solution | Implement a `TerminateRelationship` / `DeleteCoachAccount` / `DeactivateCoachAccount` domain service inside one `DB::transaction` that (1) terminates relationships, (2) deletes coach-assigned schedules, (3) sets frozen personal schedules to `active`, (4) sends notifications, before any cascade. Add an integration test asserting no `status='frozen'` personal schedule remains for a `Client Free`. Optionally add a nightly reconciliation check. |
| Business decision? | No (technical; behaviour is already confirmed by SCHEDULE-20/ACCOUNT-07). |

### C-02 — Exercise hard-delete cascades into templates and schedules, contradicting LIB-13
| Field | Detail |
|---|---|
| Severity | **Critical** |
| Affected | `02` `workout_template_exercises`, `workout_schedule_exercises`, `schedule_override_exercises`; `03` rows 13/19/22; `06-open-decisions.md` Decision F |
| Exact problem | `ON DELETE CASCADE` from these three tables to `exercises` means a hard `DELETE` on a referenced exercise silently removes the planned line items from every coach template and every client schedule. LIB-13 (Confirmed) says an exercise is physically removed **only when nothing references it**. An Owner hard-deleting a public exercise (instead of archiving) would silently damage many coaches' templates and clients' live schedules. |
| Recommended solution | Change the three FKs to `ON DELETE RESTRICT`. In the coach-deletion service, delete coach-assigned schedules and templates **before** deleting private exercises (all in one transaction). Keep `logged_exercises.exercise_id ON DELETE SET NULL` + snapshots. Add a test: deleting a referenced exercise must fail; deleting an unreferenced one must succeed. |
| Business decision? | No (restores a Confirmed rule, LIB-13/LIB-11). |

### C-03 — Cross-coach ownership is not enforced by the database
| Field | Detail |
|---|---|
| Severity | **Critical** |
| Affected | `02` `exercises`, `workout_template_exercises`, `workout_schedule_exercises`, `schedule_override_exercises`, `workout_schedules`; `03` §2.D; `05` §2/§6 |
| Exact problem | FKs to `exercises.id` only prove existence. A Coach can reference another Coach's private exercise in a template/schedule/override; a schedule can carry `coach_id`/`client_id`/`relationship_id` that do not belong together. The DB cannot prevent a Coach from accessing or referencing another Coach's private data. This is the exact risk the audit brief requires to be checked. |
| Recommended solution | (a) Add composite FKs where cheap: `join_requests(coach_code_id, coach_id)` and `workout_schedules(relationship_id, coach_id, client_id)`. (b) For exercises, either add `exercise_owner_id` + composite FK `(exercise_id, exercise_owner_id)` to `exercises(id, coach_id)` (with `NULL` meaning public), or centralize "public OR own" in a single `ExerciseRepository`/global scope and add feature tests for every write path. Recommended: composite FKs for schedules/requests + repository rule for exercises. |
| Business decision? | No (technical hardening of a Confirmed rule, COACH-07/WORKOUT-04/SCHEDULE-10). |

### C-04 — Deletion/deactivation side effects are not modelled; raw cascades bypass required business rules
| Field | Detail |
|---|---|
| Severity | **Critical** |
| Affected | `03` §3 matrix; `05` mapping ACCOUNT-04; `users`, `coach_client_relationships`, `join_requests`, `notifications`, `personal_access_tokens` |
| Exact problem | `NOTIF-12/13/14`, `REL-29` and `ACCOUNT-16` require notifications and state transitions when an account is deleted/deactivated. FK cascades delete `join_requests`/relationships before application code can read the affected clients/coaches, and `$user->delete()` bypasses token cleanup, notification cleanup and personal-schedule restoration. The schema invites a destructive shortcut that violates Confirmed rules. |
| Recommended solution | Forbid direct `User::delete()` outside a domain service. Add `DeleteCoachAccount`, `DeleteClientAccount`, `DeactivateCoach`, `DeactivateClient` services that read affected rows first, create notifications, clean tokens/notifications, restore schedules, then delete, all in one transaction. Add an architecture test/rule-of-thumb in the codebase. |
| Business decision? | No (implements Confirmed rules; OD-02 only affects the request status wording). |

---

## B. Mandatory Corrections — High (must fix before implementation)

### H-01 — `workout_schedules` type/coach/relationship/client consistency is unenforced
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `workout_schedules` |
| Exact problem | Nothing prevents `type='personal'` with a non-null `coach_id`, `type='coach_assigned'` with `relationship_id NULL`, or `coach_id`/`client_id` that disagree with `relationship_id`. This is an authorization blast radius, because schedule queries are usually scoped by `coach_id`. |
| Recommended solution | Add a CHECK for type↔nullability. Add `UNIQUE (id, coach_id, client_id)` on `coach_client_relationships` and a composite FK from `workout_schedules(relationship_id, coach_id, client_id)`. Ensure null `relationship_id` (personal) is allowed via `MATCH SIMPLE`. |
| Business decision? | No. |

### H-02 — `join_requests.coach_id` can disagree with `coach_codes.coach_id`
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `join_requests`, `coach_codes` |
| Exact problem | A request can target Coach B using Coach A's code. REL-03/REL-08 assume agreement. |
| Recommended solution | Add `UNIQUE (id, coach_id)` on `coach_codes` and composite FK `join_requests(coach_code_id, coach_id)` → `coach_codes(id, coach_id)`. |
| Business decision? | No. |

### H-03 — Type-specific `workout_sets` values cannot be enforced by the DB
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `workout_sets`, `logged_exercises` |
| Exact problem | `workout_sets` has no `exercise_type`, so a CHECK cannot distinguish a duration set from a weight set. A duration exercise can store `weight_kg`/`reps`; a weight exercise can store `distance_km`; negative DECIMALs are allowed. Only `StoreWorkoutSetRequest` validates. The brief explicitly requires separating DB-enforceable from app-level constraints. |
| Recommended solution | Add `exercise_type ENUM(...)` to `workout_sets`, copied from `logged_exercises.exercise_type_snapshot` on insert. Add CHECKs: non-negative values; `weight_reps` ⇒ weight+reps non-null; `bodyweight` ⇒ reps non-null (added weight optional); `duration` ⇒ duration non-null; `distance` ⇒ distance non-null (duration optional). Keep app validation for friendly messages. |
| Business decision? | No. |

### H-04 — Missing CHECK constraints on plan targets and schedule days
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `workout_template_days`, `workout_schedule_days`, `workout_template_exercises`, `workout_schedule_exercises`, `schedule_override_exercises`, `schedule_date_overrides` |
| Exact problem | `day_of_week` accepts 0/8+; `target_sets` can be 0; target decimals can be negative; `is_rest_day` can coexist with exercises. |
| Recommended solution | Add: `CHECK (day_of_week BETWEEN 1 AND 7)`, `CHECK (target_sets > 0)`, `CHECK (target_weight_kg IS NULL OR target_weight_kg >= 0)`, same for duration/distance, on all three target tables. Enforce "rest day has no exercises" in the service (cross-table). |
| Business decision? | No. |

### H-05 — Phone canonicalization/uniqueness and immutability are app-only
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `users.phone` |
| Exact problem | `VARCHAR(20)` + UNIQUE does not guarantee canonical `+20…`; multiple formats of the same number can coexist if normalization is bypassed. ACCOUNT-20 forbids phone changes, but the column is mutable. |
| Recommended solution | Centralize normalization (`+20`, 10 local digits, Arabic-Indic → ASCII); add a defensive CHECK (`phone LIKE '+20%'` and length 13); block phone updates in policy/model; add integration tests for duplicate formats. |
| Business decision? | No. |

### H-06 — Coach Code "usability" is not represented in the schema
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `coach_codes`, `users.account_status` |
| Exact problem | A deactivated coach's code stays `status='active'`; usability depends on a join to `users`. REL-06/ACCOUNT-14 cannot be verified from `coach_codes` alone. Regeneration is also a two-step write that must be transactional. |
| Recommended solution | Either add an `'inactive'` code state driven by coach status, or document that "usable = status active AND owner account active" in one repository method and always use it. Wrap revoke+insert in a transaction. Normalize codes to uppercase. |
| Business decision? | No (technical modelling). |

### H-07 — Deactivation does not transition relationships/requests in the schema
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `users`, `coach_client_relationships`, `join_requests`, `workout_schedules` |
| Exact problem | ACCOUNT-08–14/ACCOUNT-19/REL-29 are state transitions triggered by `account_status`. The schema stores the flag but nothing reacts to it. Direct updates or future admin tools will desynchronize. |
| Recommended solution | Route all deactivation/reactivation through domain services (as C-04). Add a reconciliation command that flags inconsistencies (active relationship involving a deactivated coach, frozen personal schedule for a free client, pending request to deactivated coach). |
| Business decision? | No. |

### H-08 — Multiple cascade paths converge on `workout_schedule_exercises`
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `exercises`, `workout_schedules`, `workout_schedule_days`, `workout_schedule_exercises` |
| Exact problem | Two cascade chains reach the same child table. InnoDB generally supports this, but cascade depth/outcome must be tested; the design has never been executed. |
| Recommended solution | Adopt C-02 (`RESTRICT` on exercise FKs), which removes the double path. Add a disposable-DB integration test that deletes a coach with templates, schedules, overrides, sessions and sets and asserts final state. |
| Business decision? | No. |

### H-09 — Notifications/tokens are orphaned and may retain personal data after deletion
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `notifications`, `personal_access_tokens` |
| Exact problem | No FK to `users`; deleting a user leaves notification/token rows. Worse, a coach's Join Request notification may embed the client's name/phone; deleting the client (ACCOUNT-02) does not remove it, contradicting the deletion promise/privacy. |
| Recommended solution | Delete tokens and notifications for the deleted user in the domain service. Prefer notification payloads that reference ids rather than duplicating names/phones; if duplication is required, scrub payloads of other users on deletion. Add a scheduled cleanup only if retention is desired. |
| Business decision? | Partly — see OD-06 (notification payload retention). |

### H-10 — REL-10 (no Join Request while With Coach) is not enforced at the DB
| Field | Detail |
|---|---|
| Severity | **High** |
| Affected | `join_requests`, `coach_client_relationships` |
| Exact problem | `pending_client_id` guarantees one pending request, but a client with an active relationship can still insert a pending request if the service check is bypassed. If the active relationship later ends, that stale pending request could be accepted by another coach. |
| Recommended solution | Enforce inside the request-creation transaction with a client-row lock; add a DB-level guard if practical (e.g. a generated `active_request_client_id` driven by a denormalized active flag is not possible across tables). Document as app-level with tests. |
| Business decision? | No. |

---

## C. Optional Improvements — Medium (fix or explicitly accept)

| ID | Severity | Affected | Problem | Recommended solution | Business decision? |
|---|---|---|---|---|---|
| M-01 | Medium | `workout_sessions` | No unique `(client_id, session_date)`; multiple sessions/day allowed. | Decide (OD-04); add UNIQUE if one session/day. | **Yes (OD-04)** |
| M-02 | Medium | `exercises` | No filterable attributes for SEARCH-02. | Add `muscle_group`/`equipment`/tags if search must filter. | **Yes (small UX/product)** |
| M-03 | Medium | `workout_schedules` | No `template_id`, `replaced_by_schedule_id`, `assigned_at`/`replaced_at`/`frozen_at`; SCHEDULE-15 reference cannot be reconstructed. | Add optional trace columns and lifecycle timestamps. | No |
| M-04 | Medium | `coach_codes` | No `updated_at`, `regenerated_by_user_id`, `revoked_reason`. | Add for audit consistency. | No |
| M-05 | Medium | `join_requests` | No terminal "closed" state or resolution metadata for REL-29. | Resolve via OD-02; add `resolved_by_user_id`/timestamps. | **Yes (OD-02)** |
| M-06 | Medium | `coach_client_relationships` | `ended_reason` values `coach_deleted`/`client_deleted` unreachable (cascade). | Remove, or change account FKs to preserve history (OD-05). | **Yes (OD-05)** |
| M-07 | Medium | `audit_logs` | `target_id NOT NULL`; no `actor_id` index. | Make `target_id` nullable; add `(actor_id, created_at)` index. | No |
| M-08 | Medium | `exercise_media` / new | No storage quota representation for MEDIA-10. | Add `coach_storage_usage` table or computed view; decide quota in OD-07. | **Partly (OD-07)** |
| M-09 | Medium | `exercise_media` | No CHECK for upload vs external link / mime consistency. | Add CHECK constraints. | No |
| M-10 | Medium | `exercises` | Public exercise names can duplicate. | Add partial/functional uniqueness or accept. | **Yes (product preference)** |
| M-11 | Medium | framework tables | `jobs`/`failed_jobs`/`cache` missing if DB queue/cache used. | Choose queue/cache drivers or add tables. | No |
| M-12 | Medium | `users` | Single-Owner protection / multiple owners not enforced. | Resolve OD-01; add guard if single owner. | **Yes (OD-01)** |

---

## D. Optional Improvements — Low (optimization / cleanliness)

| ID | Severity | Affected | Problem | Recommended solution |
|---|---|---|---|---|
| L-01 | Low | `03-relationships-and-constraints.md` | Says 27 relationships but lists 28. | Correct the count. |
| L-02 | Low | `05-business-rules-mapping.md` | AUTH-03 says "010/011/012/015 (8 digits)"; correct is 11-digit local or `+20` + 10 digits. | Fix wording. |
| L-03 | Low | `audit_logs.created_at` etc. | `TIMESTAMP` 2038 limit for long-lived audit/history. | Use `DATETIME` for audit/history created_at. |
| L-04 | Low | days/exercises tables | `sort_order` duplicates allowed. | Optionally UNIQUE per parent. |
| L-05 | Low | `schedule_date_overrides` | Standalone `INDEX(override_date)` low selectivity. | Drop unless cross-schedule date queries planned. |
| L-06 | Low | `users.remember_token` | Unused for token-only API. | Remove or document. |
| L-07 | Low | `workout_schedules` | `replaced` vs `archived` semantics undocumented. | Document the transition matrix (personal history vs coach replacement). |
| L-08 | Low | `workout_sets` | `is_completed DEFAULT TRUE` may mis-mark autosaved partial sets. | Default `FALSE`; set on explicit completion. |

---

## E. Priority Order (recommended execution)

1. **C-02** (change exercise FKs to `RESTRICT`) — smallest change with the biggest data-safety benefit, and it removes H-08's double cascade.
2. **C-01 + C-04 + H-07** (domain services + transactions for delete/deactivate/terminate/restore) — the core lifecycle engine.
3. **C-03 + H-01 + H-02** (composite FKs / ownership) — close the authorization gaps.
4. **H-03 + H-04 + H-09** (CHECK constraints, set type discriminator, token/notification cleanup).
5. **H-05 + H-06 + H-10** (phone, code usability, request-while-active).
6. **M-01…M-12** (decide/accept; several need owner input).
7. **L-01…L-08** (documentation and polish).

---

## F. Classification Summary

| Category | Count |
|---|---|
| Critical | 4 |
| High | 10 |
| Medium | 12 |
| Low | 8 |
| **Total issues** | **34** |
| Business decisions required | 9 (OD-01 … OD-09) |
| Purely technical | 30 |
| Technical but linked to a business decision | 4 (M-01, M-05, M-06, M-12; plus H-09/OD-06, M-08/OD-07) |

> **Readiness rule:** do not write migrations until all Critical and High issues are resolved or explicitly accepted in writing by the owner. Medium issues may be deferred only with a recorded decision.
