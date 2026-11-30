# FitGolden — Database Architecture & Overview
**Document ID:** `01-database-architecture`  
**Revision:** 2.0 (Post-Review Alignment) · **Date:** November 2026  
**Target Engine:** MySQL 8.0+ / MariaDB 10.4+ · **Backend:** Laravel REST API (PHP 8.2+)  

---

## 1. Executive Summary & Design Principles

FitGolden is an independent fitness platform connecting independent fitness coaches with clients, while simultaneously empowering independent trainees ("Client Free"). The architecture consists of a standalone Laravel REST API backend and a React frontend.

Following architectural review, the database design adheres to these core engineering principles:

1. **Single Authentication Entity (`users`):**  
   A single, shared `users` table authenticates all platform actors (`Owner`, `Coach`, `Client`). Role-based access control (RBAC) and permissions are enforced at the application and policy layer without fragmenting authentication across separate tables.

2. **Dynamically Derived Client State (Single Source of Truth):**  
   A Client has two operational states: `Client Free` and `Client With Coach`. Rather than storing a mutable `client_state` column on `users` (which creates dual source of truth and desynchronization risks), **client state is derived directly from the existence of an active relationship in `coach_client_relationships`**. When a relationship terminates or a coach account is deleted/deactivated, the client instantly and automatically returns to `Client Free` with zero risk of state drift.

3. **Absolute Historical Data Integrity (Zero-Data-Loss Invariant):**  
   Workout logs represent the client's permanent athletic record. Archival of an exercise, termination of a relationship, or deletion of a coach account will **never** destroy or corrupt a client's workout history. This is guaranteed through **immutable snapshots** (`exercise_name_snapshot`, `exercise_type_snapshot`) in `logged_exercises` and loose referential coupling (`ON DELETE SET NULL`) on historical logs.

4. **Strict Schedule Lifecycle & Decoupling:**  
   - Workout Templates are reusable archetypes. Assigning a template creates an independent, deep clone as a `workout_schedule`.
   - **PRD REL-31 Compliance:** When a relationship ends (for any reason, including coach deletion or deactivation), the Coach-assigned schedule is removed from the client's account.
   - **PRD SCHEDULE-20 Compliance:** The client's personal schedule is frozen upon joining a coach and automatically restored when returning to `Client Free`.

5. **Safe Relational Deletion (Eliminating FK Deadlocks):**  
   Foreign keys are calibrated so that deleting a Coach or an archived exercise never crashes due to `RESTRICT` violations on tables that are scheduled for cascade deletion anyway.

6. **Distinction Between Product Requirements & Technical Choices:**  
   We strictly distinguish confirmed product rules (PRD Section 03 v1.2) from proposed technical selections (such as Laravel Sanctum or Database Notifications).

---

## 2. High-Level Architectural Modules

```
┌────────────────────────────────────────────────────────────────────────┐
│                        FITGOLDEN DATABASE SYSTEM                       │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
    ┌───────────────────────────────┼───────────────────────────────┐
    │                               │                               │
┌───▼────────────────┐    ┌─────────▼──────────┐    ┌───────────────▼──┐
│  1. Authentication │    │  2. Coach Codes &  │    │  3. Libraries &  │
│     & Accounts     │    │     Relationships  │    │     Media        │
│                    │    │                    │    │                  │
│ • users            │    │ • coach_codes      │    │ • exercises      │
│                    │    │ • join_requests    │    │ • exercise_media │
│                    │    │ • relationships    │    │                  │
└───┬────────────────┘    └─────────┬──────────┘    └───────────────┬──┘
    │                               │                               │
    ├───────────────────────────────┼───────────────────────────────┤
    │                               │                               │
┌───▼────────────────┐    ┌─────────▼──────────┐    ┌───────────────▼──┐
│  4. Workout        │    │  5. Workout        │    │  6. Workout      │
│     Templates      │    │     Schedules      │    │     Tracking     │
│                    │    │                    │    │                  │
│ • templates        │    │ • schedules        │    │ • sessions       │
│ • template_days    │    │ • schedule_days    │    │ • logged_exercises│
│ • template_exercises│   │ • schedule_exercises│   │ • workout_sets   │
│                    │    │ • schedule_overrides│   │                  │
│                    │    │ • override_exercises│   │                  │
└───┬────────────────┘    └─────────┬──────────┘    └───────────────┬──┘
    │                               │                               │
    └───────────────────────────────┼───────────────────────────────┘
                                    │
                    ┌───────────────┴───────────────┐
                    │                               │
            ┌───────▼──────────┐            ┌───────▼──────────┐
            │ 7. Audit Logging │            │ 8. Framework     │
            │                  │            │    Infrastructure│
            │ • audit_logs     │            │ • notifications  │
            │                  │            │ • personal_tokens│
            └──────────────────┘            └──────────────────┘
```

---

## 3. Reconciled Table Inventory

The FitGolden database architecture consists of **20 tables in total**:
- **18 Core Application Domain Tables** (Essential business entities derived from PRD).
- **2 Laravel Framework Support Tables** (Infrastructure choices for notifications and API tokens).

### A. Core Application Domain Tables (18 Tables)

| # | Table Name | Module | Primary Responsibility | Key Connections | Relational Rationale |
|---|---|---|---|---|---|
| 1 | `users` | Auth & Accounts | Central identity table for Owner, Coach, and Client accounts. Stores canonical Egyptian phone numbers, hashed passwords, roles, and account statuses. | 1:N with coach_codes, join_requests, relationships, exercises, templates, schedules, sessions, audit_logs. | Single shared authentication table approved across the project. Eliminates multi-table auth overhead. |
| 2 | `coach_codes` | Codes & Relationships | Stores unique random codes assigned to coaches (e.g. `FG-7K4M2Q`). Tracks active code vs revoked/regenerated history. | N:1 with `users` (Coach). 1:N with `join_requests`. | Directly satisfies PRD REL-01, REL-02, and REL-07 (regeneration without breaking existing requests). |
| 3 | `join_requests` | Codes & Relationships | Manages requests sent by Free Clients to coaches via coach codes. Tracks states: pending, accepted, rejected, cancelled, expired. | N:1 with `users` (Client), N:1 with `users` (Coach), N:1 with `coach_codes`. | Implements the connection lifecycle, 14-day auto-expiry, 7-day rejection cooldown, and 3-requests/day limit. |
| 4 | `coach_client_relationships` | Codes & Relationships | Records formal coaching relationships. Enforces the strict rule: **at most ONE active coach per client**. | N:1 with `users` (Coach), N:1 with `users` (Client). | Single source of truth for Client State (`free` vs `with_coach`) and coach authorization. |
| 5 | `exercises` | Libraries & Media | Unified catalog for Public Exercise Library (Owner, `coach_id IS NULL`) and Private Libraries (`coach_id = Coach ID`). | N:1 with `users` (Coach, nullable). 1:N with `exercise_media`, `workout_template_exercises`, `workout_schedule_exercises`. | Unifies exercise definitions while isolating private from public libraries. Supports soft archival (`is_archived`). |
| 6 | `exercise_media` | Libraries & Media | Stores media metadata (images and video links/uploads) attached to exercises. | N:1 with `exercises`. | Separates media attributes from core exercise metadata. Supports multiple images/videos per exercise cleanly. |
| 7 | `workout_templates` | Workout Templates | Reusable weekly workout routines created and owned by a Coach. | N:1 with `users` (Coach). 1:N with `workout_template_days`. | Allows coaches to design reusable program archetypes without binding directly to specific client calendars. |
| 8 | `workout_template_days` | Workout Templates | Represents the training days (Saturday–Friday) inside a reusable workout template. | N:1 with `workout_templates`. 1:N with `workout_template_exercises`. | Structures the weekly split of a template (e.g., Push Day, Pull Day, Leg Day). |
| 9 | `workout_template_exercises` | Workout Templates | Target exercises assigned to a template day with planned sets, reps, weight, duration, or distance. | N:1 with `workout_template_days`, N:1 with `exercises`. | Prescribes planned exercise targets within a reusable template. |
| 10 | `workout_schedules` | Workout Schedules | Concrete assigned workout programs (Coach-assigned or Free Client personal schedule). | N:1 with `users` (Client), N:1 with `users` (Coach, nullable), N:1 with `coach_client_relationships` (nullable). | Completely decouples assigned client plans from originating templates; manages active, frozen, replaced, and archived states. |
| 11 | `workout_schedule_days` | Workout Schedules | Weekly training days (Saturday–Friday) of an assigned workout schedule, including rest days. | N:1 with `workout_schedules`. 1:N with `workout_schedule_exercises`. | Represents the client's recurring weekly routine structure. |
| 12 | `workout_schedule_exercises` | Workout Schedules | Prescribed exercises and target parameters for each day in a client's workout schedule. | N:1 with `workout_schedule_days`, N:1 with `exercises`. | Prescribes the target sets, reps, and weights that the client will see when training. |
| 13 | `schedule_date_overrides` | Workout Schedules | Date-specific overrides for a concrete calendar date (Africa/Cairo time) that replace the weekly routine or set a rest day. | N:1 with `workout_schedules`. 1:N with `schedule_override_exercises`. | Implements PRD requirement SCHEDULE-18 (customizing a specific calendar date without altering the weekly recurring schedule). |
| 14 | `schedule_override_exercises` | Workout Schedules | Target exercises prescribed specifically for a date-specific override day. | N:1 with `schedule_date_overrides`, N:1 with `exercises`. | Stores target exercises when a coach replaces a specific date's routine with a custom workout. |
| 15 | `workout_sessions` | Workout Tracking & History | Concrete training workout session performed by a client on a specific calendar date (today or past 7 days). | N:1 with `users` (Client), N:1 with `workout_schedules` (nullable). 1:N with `logged_exercises`. | Top-level anchor for actual training performance records. Persists even if schedules or relationships are deleted. |
| 16 | `logged_exercises` | Workout Tracking & History | An exercise executed during a workout session. Holds immutable snapshots of exercise name and type. | N:1 with `workout_sessions`, N:1 with `exercises` (nullable). 1:N with `workout_sets`. | Preserves historical integrity (TRACK-19) so history remains readable if the library exercise is archived or coach deleted. |
| 17 | `workout_sets` | Workout Tracking & History | Individual set performance records (autosaved per set). Stores actual weight, reps, duration, distance, and edit history. | N:1 with `logged_exercises`. | Enables granular set-by-set logging (TRACK-04, 08–10), autosave, and individual set modification tracking (`is_edited`). |
| 18 | `audit_logs` | Security & Audit | Administrative audit trail recording actor, action, target entity, IP address, and timestamp. | N:1 with `users` (Actor, nullable). Polymorphic target. | Implements AUDIT-01 to AUDIT-03. Records administrative interventions without exposing personal workout data. |

---

### B. Laravel Framework Support Tables (2 Tables)

| # | Table Name | Purpose | PRD & Technical Status |
|---|---|---|---|
| 19 | `notifications` | Standard Laravel database notifications table for persistent in-app notifications. | **Confirmed Requirement** (PRD Section 12.10: "Laravel Database Notifications"). |
| 20 | `personal_access_tokens` | Laravel Sanctum API tokens table for managing client authentication sessions. | **Technical Proposal** (Standard Laravel choice for stateless REST API tokens). |

*(Note on `password_reset_tokens`: Removed from MVP domain tables because account recovery in FitGolden MVP is Owner-assisted via temporary passwords without public reset links or OTP).*

---

## 4. Key Lifecycle Rules & Architectural Guarantees

### A. The Client State Machine (Derived State)
- Client accounts have two operational states: `Client Free` and `Client With Coach`.
- **Derivation Rule:**
  $$\text{Client State} = \begin{cases} \text{Client With Coach} & \text{if } \exists \text{ active relationship in } \texttt{coach\_client\_relationships} \\ \text{Client Free} & \text{otherwise} \end{cases}$$
- This eliminates all state desynchronization bugs. When a relationship is terminated, the client is dynamically and instantly `Client Free`.

```mermaid
stateDiagram-v2
    [*] --> Client_Free: Registration (Default)
    Client_Free --> Pending_Join_Request: Submit Code (join_requests)
    Pending_Join_Request --> Client_Free: Cancelled / Expired / Rejected
    Pending_Join_Request --> Client_With_Coach: Coach Accepts Request
    note right of Client_With_Coach
        1. Relationship created with status='active'
        2. Personal schedule frozen
    end note
    Client_With_Coach --> Client_Free: Relationship Ended
    note right of Client_Free
        1. Relationship status='terminated'
        2. Coach-assigned schedule deleted (REL-31)
        3. Frozen personal schedule restored (SCHEDULE-20)
        4. Workout history 100% preserved (TRACK-17)
    end note
```

### B. Coach Deletion & Relationship Termination Rules
1. **Relationship Ended Normally (Coach, Client, or Owner):**
   - `coach_client_relationships.status` is set to `'terminated'`, `ended_at = NOW()`.
   - Former coach's access to the client's workout data is revoked instantly (REL-23).
   - Any coach-assigned schedule assigned under this relationship is deleted (REL-31).
   - The client's frozen personal schedule is restored (`status = 'active'`).
   - The client's workout sessions (`workout_sessions`, `logged_exercises`, `workout_sets`) remain 100% preserved (`sessions.schedule_id` becomes `NULL`).
2. **Coach Account Permanently Deleted (ACCOUNT-04 to 07):**
   - Active relationships are terminated; pending requests are closed.
   - Coach's templates, template exercises, and private library exercises are deleted.
   - Any coach-assigned schedules on client accounts are deleted (`workout_schedules.coach_id` has `ON DELETE CASCADE`).
   - Clients automatically become `Client Free`, their frozen personal schedules are restored, and their past workout logs remain completely intact.
