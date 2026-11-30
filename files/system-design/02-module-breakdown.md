# FitGolden — Functional Module Breakdown & Boundaries
**Document ID:** `02-module-breakdown`  
**Revision:** 2.1 (Architectural Revision & Boundary Hardening) · **Date:** November 2026  
**Parent Document:** `01-system-architecture.md`  
**Reference Document:** `FitGolden — PRD Section 04: Business Rules.md`  
**Author:** Senior Software Architect & System Analyst  

---

## Table of Contents
1. [Overview & Design Principles](#1-overview--design-principles)
2. [Detailed Module Catalog (17 Functional Modules)](#2-detailed-module-catalog)
3. [Module Dependency Overview](#3-module-dependency-overview)
4. [Clarified Module Boundaries & Overlap Resolutions](#4-clarified-module-boundaries--overlap-resolutions)
5. [Critical Cross-Module Workflows](#5-critical-cross-module-workflows)
6. [Suggested Implementation Phasing](#6-suggested-implementation-phasing)

---

## 1. Overview & Design Principles

The FitGolden application backend is designed as a **Modular Monolith** in Laravel. It is decomposed into **17 cohesive functional modules**.

### Architectural Contract per Module
To ensure total decoupling and maintainability without microservice overhead, every module explicitly defines:
- **Owns:** What business responsibilities, data entities, and invariants this module owns.
- **Depends On:** Which upstream modules it calls or queries.
- **Publishes:** Which domain events it emits upon state changes.
- **Consumes:** Which domain events it subscribes to.

---

## 2. Detailed Module Catalog

---

### Module 01: Authentication & Account Recovery
- **Owns:** User identity authentication, password security, session/token lifecycle, rate-limited login, and Owner-assisted temporary password resets.
- **Depends On:** Module 02 (`User Management`), Module 17 (`Audit Logging`).
- **Publishes:** `UserLoggedInEvent`, `UserLoggedOutEvent`, `PasswordChangedEvent`.
- **Consumes:** None.
- **Main Features & Operations:**
  - Client public registration (Full Name, Phone Number, Password).
  - Multi-role login (Owner, Coach, Client) via canonical Egyptian mobile number and password.
  - Active session and token invalidation upon logout, password change, deactivation, or deletion.
  - Owner-assisted password recovery: setting temporary passwords and enforcing password change upon first login (`must_change_password`).
- **Main Actors:** Visitor (registration/login), Owner, Coach, Client.
- **Governing Business Rules:**
  - `BR-AUTH-001` (Registration fields: Full Name, Phone, Password).
  - `BR-AUTH-002` (Egyptian mobile numbers only: 010, 011, 012, 015 + 8 digits).
  - `BR-AUTH-003` (Canonical E.164 normalization: `+20...`).
  - `BR-AUTH-004` (Global phone uniqueness across all accounts).
  - `BR-AUTH-007` (Strictly no OTP or email verification in MVP).
  - `BR-AUTH-010` (Enforced password change on first login for temporary passwords).
  - `BR-AUTH-013` (Instant token invalidation upon logout).
  - `BR-AUTH-015` (Owner-assisted password recovery; Owner's account recovered via CLI only).
- **Main Data Entities:** `users`, `personal_access_tokens` (if token-based).
- **Access Restrictions:**
  - Visitors can only register as Client and log in.
  - Users cannot alter their registered phone number in MVP (ACCOUNT-20).

---

### Module 02: User Management
- **Owns:** The core user directory, account statuses (`active`, `deactivated`), user profile metadata, and password update operations.
- **Depends On:** Module 06 (`Coach-Client Relationships` — for dynamic client operational state resolution).
- **Publishes:** `UserProfileUpdatedEvent`.
- **Consumes:** `RelationshipStartedEvent`, `RelationshipEndedEvent` (to resolve dynamic client state).
- **Main Features & Operations:**
  - User profile retrieval with dynamic operational state computation (`Client Free` vs `Client With Coach`).
  - Account status tracking (`active` vs `deactivated`).
  - Name and password updates by authenticated users.
- **Main Actors:** Owner (administrative management), Coach (self), Client (self).
- **Governing Business Rules:**
  - `BR-ROLE-001` (Every account has exactly one role: Owner, Coach, Client).
  - `BR-ROLE-002` (Client states: Free vs With Coach are operational states, not roles).
  - `BR-ROLE-008` (Client state is server-controlled and derived from relationship events).
  - `BR-ACCOUNT-012` (Users can change their name and password; cannot change phone number).
- **Main Data Entities:** `users`.
- **Access Restrictions:**
  - A user can only edit their own profile name and password.
  - Owner can inspect client account data (name, phone, status, state, registration date) but **never** client workout data (OWNER-07).

---

### Module 03: Coach Management
- **Owns:** Coach provisioning, coach-specific account setup, and initial workspace initialization.
- **Depends On:** Module 02 (`User Management`), Module 04 (`Coach Codes`), Module 17 (`Audit Logging`).
- **Publishes:** `CoachCreatedEvent`.
- **Consumes:** None.
- **Main Features & Operations:**
  - Owner provisioning of Coach accounts (Coach Name, Phone Number, Initial Temporary Password).
  - Triggering initial Coach Code generation in Module 04 upon coach creation.
  - Initializing coach private workspace containers.
- **Main Actors:** Owner (creator/manager), Coach.
- **Governing Business Rules:**
  - `BR-AUTH-008` (Coaches cannot self-register; created exclusively by Owner).
  - `BR-AUTH-009` (Owner assigns initial temporary password).
  - `BR-ROLE-011` (Coaches operate in strict multi-tenant isolation; zero cross-coach access).
- **Main Data Entities:** `users` (`role = 'coach'`).
- **Boundary Clarification:** Module 03 handles coach creation and coach-specific profile administration. It does **not** handle coach deactivation or deletion; those centralized lifecycle actions belong exclusively to Module 16.

---

### Module 04: Coach Codes
- **Owns:** Generation, management, regeneration, validation, and status tracking of unique Coach Codes.
- **Depends On:** Module 02 (`User Management`), Module 17 (`Audit Logging`).
- **Publishes:** `CoachCodeRegeneratedEvent`, `CoachCodeRevokedEvent`.
- **Consumes:** `CoachDeletedEvent`, `CoachDeactivatedEvent`.
- **Main Features & Operations:**
  - Automated cryptographic generation of random alphanumeric Coach Codes (e.g. `FG-7K4M2Q`).
  - Owner-triggered code regeneration (invalidates old code immediately; preserves pending requests).
  - Public code validation (verifies code exists and coach is active, returning Coach Name).
- **Main Actors:** Owner (regeneration), Client Free (lookup), Coach (viewing own code).
- **Governing Business Rules:**
  - `BR-REL-001` (Unique random code per coach generated by Owner).
  - `BR-REL-002` (Coaches cannot alter their assigned code).
  - `BR-REL-003` (Validation verifies active code and active coach, returning coach name).
  - `BR-REL-004` (Invalid/inactive codes return a generic error without leaking account state).
  - `BR-REL-005` (Coach deletion permanently revokes code).
  - `BR-REL-006` (Coach deactivation renders code temporarily unusable).
  - `BR-REL-007` (Owner regeneration revokes old code immediately; pending requests remain valid).
- **Main Data Entities:** `coach_codes`.
- **Access Restrictions:**
  - Only Owner can trigger code regeneration.
  - Coach has read-only access to their own active code.

---

### Module 05: Join Requests
- **Owns:** Submission, status transitions, cooldown verification, and automatic expiration of client join requests.
- **Depends On:** Module 04 (`Coach Codes`), Module 02 (`User Management`), Module 14 (`Notifications`).
- **Publishes:** `JoinRequestCreatedEvent`, `JoinRequestCancelledEvent`, `JoinRequestExpiredEvent`.
- **Consumes:** `CoachDeletedEvent`, `CoachDeactivatedEvent`, `ClientDeletedEvent`.
- **Main Features & Operations:**
  - Submitting join requests using a validated Coach Code.
  - Tracking request lifecycle: `Pending`, `Accepted`, `Rejected`, `Cancelled`, `Expired`.
  - Client cancellation of own pending request.
  - Automated 14-day expiration via background cron job (`php artisan requests:expire`).
  - Enforcing 7-day cooldown on re-requesting the same coach after rejection.
  - Enforcing daily request limit (maximum 3 requests per 24 hours per client).
- **Main Actors:** Client Free (submit, cancel), Coach (view incoming, accept, reject).
- **Governing Business Rules:**
  - `BR-REL-008` (Client Free can submit request tied to client and target coach).
  - `BR-REL-009` (Client can have at most ONE pending request platform-wide).
  - `BR-REL-010` (Client With Coach cannot submit join requests).
  - `BR-REL-012` (Creating request triggers in-app notification to coach).
  - `BR-REL-013` (Maximum 3 join requests per day per client).
  - `BR-REL-014` (Client can cancel their own pending request).
  - `BR-REL-015` (Automatic expiration after 14 days; notifies client).
  - `BR-REL-016` (7-day rejection cooldown for the same client-coach pair).
- **Main Data Entities:** `join_requests`.
- **Access Restrictions:**
  - Client can only view/cancel their own requests.
  - Coach can only view/process requests targeted to their own Coach Code.

---

### Module 06: Coach-Client Relationships
- **Owns:** Official coaching relationship records, atomic acceptance orchestration, relationship termination, and immediate access boundary enforcement.
- **Depends On:** Module 05 (`Join Requests`), Module 10 (`Workout Schedules` — for schedule freezing/purging), Module 14 (`Notifications`), Module 17 (`Audit Logging`).
- **Publishes:** `RelationshipStartedEvent`, `RelationshipEndedEvent`.
- **Consumes:** `CoachDeletedEvent`, `CoachDeactivatedEvent`, `ClientDeletedEvent`.
- **Main Features & Operations:**
  - Atomic acceptance of join requests inside database transactions with pessimistic row locking.
  - Freezing client's active personal schedule upon relationship start (SCHEDULE-20).
  - Terminating relationships (initiated by Coach, Client, Owner, or upon Coach deactivation/deletion).
  - Purging coach-assigned schedules upon termination (REL-31).
  - Restoring client's frozen personal schedule upon termination (SCHEDULE-14).
  - Immediate revocation of former coach's access to client data (REL-23).
- **Main Actors:** Coach (accept, terminate), Client (terminate), Owner (admin terminate).
- **Governing Business Rules:**
  - `BR-REL-018` (Acceptance creates active relationship and transitions client to Client With Coach).
  - `BR-REL-021` (Acceptance is atomic: verifies request pending, coach active, client free).
  - `BR-REL-023` (A Client is linked to no more than ONE active coach at a time).
  - `BR-REL-024` (Either Coach or Client can terminate the relationship directly without mutual consent).
  - `BR-REL-025` (Owner can administratively terminate any active relationship).
  - `BR-REL-026` (Termination immediately revokes former coach access to client workout data).
- **Main Data Entities:** `coach_client_relationships`.
- **Access Restrictions:**
  - Coach can only see relationships where `coach_id = Auth::id()`.
  - Client can only see relationships where `client_id = Auth::id()`.

---

### Module 07: Exercise Library
- **Owns:** Exercise catalog definitions, categorization, exercise types, public vs private visibility rules, and soft-archival lifecycle.
- **Depends On:** Module 02 (`User Management`), Module 08 (`Exercise Media Management`).
- **Publishes:** `ExerciseCreatedEvent`, `ExerciseUpdatedEvent`, `ExerciseArchivedEvent`, `ExerciseDeletedEvent`.
- **Consumes:** `CoachDeletedEvent` (triggers deletion of private exercises).
- **Main Features & Operations:**
  - Owner management of the Public Exercise Library (Create, Read, Update, Archive).
  - Coach management of their own Private Exercise Library (Create, Read, Update, Archive).
  - Client browsing of Public Exercise Library.
  - Read-only inspection of Coach Private Libraries by the Owner (OWNER-05).
  - Soft-archival lifecycle (`is_archived = true`): hidden from new pickers but preserved in existing templates, schedules, and history.
  - Live propagation: edits to an exercise apply live everywhere it is actively used (LIB-12).
- **Main Actors:** Owner (Public Library admin, Private Library inspector), Coach (Private Library manager), Client (Public Library browser).
- **Governing Business Rules:**
  - `BR-LIB-001` (One shared Public Library managed exclusively by Owner).
  - `BR-LIB-002` (Every Coach has an isolated Private Library).
  - `BR-LIB-003` (Owner has read-only visibility into Coach Private Libraries; cannot edit).
  - `BR-LIB-004` (Deleting an exercise archives it; stays in existing templates and schedules).
  - `BR-LIB-005` (Edits to exercise name, description, media apply live everywhere used).
  - `BR-LIB-006` (Archived exercise physically deleted only when unreferenced or coach deleted).
- **Main Data Entities:** `exercises`.
- **Boundary Clarification:** Module 07 owns exercise definitions and metadata. It delegates physical file handling, storage, and streaming to Module 08.

---

### Module 08: Exercise Media Management
- **Owns:** Physical media handling, direct image upload, direct video upload, external HTTPS video link validation, private media storage, protected streaming delivery, and compensating file deletion.
- **Depends On:** Module 07 (`Exercise Library`), Module 06 (`Coach-Client Relationships` — for streaming authorization).
- **Publishes:** `MediaUploadedEvent`, `MediaDeletedEvent`.
- **Consumes:** `ExerciseDeletedEvent` (triggers post-commit file purge).
- **Main Features & Operations:**
  - Direct image upload processing and server-side validation (MIME, size).
  - **Direct video upload processing and server-side validation (Confirmed MVP Capability, PRD §6.1, MEDIA-02, MEDIA-03).**
  - External video link validation (strict HTTPS validation; YouTube/Vimeo/CDN).
  - Two-phase upload workflow with compensating file deletion if database insert fails.
  - Post-commit physical file deletion via retryable background queue.
  - Protected media streaming endpoint: serves private exercise files only to authorized users.
- **Main Actors:** Owner (Public media uploader), Coach (Private media uploader), Client (Media consumer).
- **Governing Business Rules:**
  - `BR-LIB-007` (Exercises support images).
  - `BR-LIB-008` (Exercises support videos: direct video uploads and external HTTPS links in MVP).
  - `BR-LIB-009` (External links must be HTTPS and validated safely).
  - `BR-LIB-010` (Private media served only to owning Coach, Owner, and active assigned Clients).
  - `BR-LIB-011` (Server-side upload validation for MIME types and sizes).
- **Main Data Entities:** `exercise_media`.
- **Access Restrictions:**
  - Private media files are never placed in the public web root.
  - Streaming controller denies access if the client does not have an active schedule containing that exercise.

---

### Module 09: Workout Templates
- **Owns:** Reusable weekly workout program archetypes created and maintained by coaches.
- **Depends On:** Module 03 (`Coach Management`), Module 07 (`Exercise Library`).
- **Publishes:** `TemplateCreatedEvent`, `TemplateUpdatedEvent`, `TemplateDeletedEvent`.
- **Consumes:** `CoachDeletedEvent` (cascades template deletion).
- **Main Features & Operations:**
  - Creating, editing, and archiving coach-owned workout templates.
  - Structuring templates across weekdays (Saturday through Friday) with rest days.
  - Prescribing target exercises, sets, reps, weight, duration, or distance.
  - Validating that selected exercises belong to the Public Library or the Coach's own Private Library.
- **Main Actors:** Coach.
- **Governing Business Rules:**
  - `BR-WORKOUT-001` (Coach creates reusable weekly workout templates).
  - `BR-WORKOUT-002` (Templates belong strictly to the creating Coach).
  - `BR-WORKOUT-003` (Coach selects exercises from Public Library and own Private Library).
  - `BR-WORKOUT-004` (Template defines weekly structure: days and exercises with targets).
  - `BR-WORKOUT-007` (Coach cannot view or manage another coach's templates).
- **Main Data Entities:** `workout_templates`, `workout_template_days`, `workout_template_exercises`.
- **Access Restrictions:**
  - Only the owning Coach can view or edit their templates.
  - Owner and Clients cannot browse Coach templates (OWNER-09).

---

### Module 10: Workout Schedules
- **Owns:** Concrete weekly workout schedules followed by clients (Coach-assigned schedules and Client Free personal routines).
- **Depends On:** Module 09 (`Workout Templates`), Module 07 (`Exercise Library`), Module 06 (`Coach-Client Relationships`), Module 14 (`Notifications`).
- **Publishes:** `ScheduleAssignedEvent`, `ScheduleUpdatedEvent`, `ScheduleFrozenEvent`, `ScheduleRestoredEvent`, `ScheduleRemovedEvent`.
- **Consumes:** `RelationshipStartedEvent` (freezes personal schedule), `RelationshipEndedEvent` (purges coach schedule, restores personal schedule).
- **Main Features & Operations:**
  - Assigning a template to a client via deep cloning (creating an independent `workout_schedule`).
  - Coach editing of assigned schedules independently of the originating template.
  - Client Free building personal workout routines using Public Library exercises.
  - Freezing Client Free personal schedule upon entering a relationship (SCHEDULE-20).
  - Restoring frozen personal schedule upon relationship termination (SCHEDULE-14).
  - Purging Coach-assigned schedules upon relationship termination (REL-31).
- **Main Actors:** Coach (assigning/editing assigned schedules), Client (viewing assigned / managing personal).
- **Governing Business Rules:**
  - `BR-SCHEDULE-001` (Recurring weekly schedule organized by weekdays; week starts Saturday).
  - `BR-SCHEDULE-002` (Client With Coach has at most ONE active assigned schedule).
  - `BR-SCHEDULE-004` (Client Free can build personal schedule from Public Library only).
  - `BR-SCHEDULE-005` (Client Free has at most ONE active personal schedule).
  - `BR-SCHEDULE-006` (Personal schedule is frozen when accepted by coach; kept, hidden, inactive).
  - `BR-SCHEDULE-007` (Frozen personal schedule is restored when client returns to Client Free).
  - `BR-SCHEDULE-008` (Coach-assigned schedule is removed when relationship ends; REL-31).
  - `BR-WORKOUT-005` (Assigning template creates independent copy; mutations to template never affect assigned schedule).
- **Main Data Entities:** `workout_schedules`, `workout_schedule_days`, `workout_schedule_exercises`.
- **Access Restrictions:**
  - Client With Coach cannot edit assigned schedule or create personal schedules (SCHEDULE-06).
  - Coach can only assign and edit schedules for their own active clients.

---

### Module 11: Schedule Customization (Date Overrides)
- **Owns:** Date-specific overrides that customize a specific calendar date without modifying the weekly recurring plan.
- **Depends On:** Module 10 (`Workout Schedules`), Module 07 (`Exercise Library`), Module 12 (`Workout Tracking` — to verify date lock).
- **Publishes:** `ScheduleDateOverriddenEvent`, `ScheduleDateOverrideRemovedEvent`.
- **Consumes:** None.
- **Main Features & Operations:**
  - Coach setting a date-specific override for a client on a concrete calendar date (`Africa/Cairo`).
  - Overriding a date to replace the routine with custom exercises OR marking it as a rest day.
  - Automatic fallback: removing an override restores the standard weekly routine for that day.
  - Date locking: dates that already have logged workout sets cannot be modified or overridden.
  - Past date protection: overrides cannot be applied to past calendar dates.
- **Main Actors:** Coach, Client (consumer).
- **Governing Business Rules:**
  - `BR-SCHEDULE-009` (Weekly plan edits apply from next day onward; never to past dates).
  - `BR-SCHEDULE-010` (Date override replaces whole day workout or marks rest day; wins over weekly plan).
  - `BR-SCHEDULE-011` (Dates with logged sets are locked against schedule changes).
  - `BR-SCHEDULE-012` (Past dates cannot be edited or overridden).
  - `BR-SCHEDULE-013` (Calendar dates use `Africa/Cairo` timezone; week starts Saturday).
- **Main Data Entities:** `schedule_date_overrides`, `schedule_override_exercises`.
- **Access Restrictions:**
  - Only the assigning Coach can add/remove overrides on active client schedules.

---

### Module 12: Workout Tracking
- **Owns:** The set-by-set recording, updating, autosaving, and snapshot capture of actual workout performance.
- **Depends On:** Module 10 (`Workout Schedules`), Module 07 (`Exercise Library`), Module 06 (`Coach-Client Relationships` — for coach view authorization).
- **Publishes:** `WorkoutSessionStartedEvent`, `WorkoutSetLoggedEvent`, `WorkoutSetUpdatedEvent`, `WorkoutSessionCompletedEvent`.
- **Consumes:** None.
- **Main Features & Operations:**
  - Initializing daily workout sessions for today or the past 7 days (TRACK-28).
  - Capturing immutable snapshots of exercise name and type at initial logging (TRACK-19).
  - Real-time autosave of individual sets.
  - Adding or removing sets dynamically compared to target prescriptions.
  - Validation of performance inputs tailored to the 4 exercise types (Weight & Reps, Bodyweight, Duration, Distance).
  - Client editing of saved performance records, marking `is_edited = true` and recording `last_updated_at`.
- **Main Actors:** Client (sole author).
- **Governing Business Rules:**
  - `BR-TRACK-001` (Supports 4 exercise types: Weight & Reps, Bodyweight, Duration, Distance).
  - `BR-TRACK-002` (Set-by-set individual records; autosaved per set).
  - `BR-TRACK-003` (Field rules: Weight & Reps requires weight in kg and reps; Bodyweight requires reps with optional added weight; Duration requires seconds; Distance requires km with optional duration).
  - `BR-TRACK-004` (Client can add or remove sets compared with prescribed targets).
  - `BR-TRACK-005` (Client can edit saved sets; records `last_updated_at`; Coach sees edited indicator).
  - `BR-TRACK-006` (Coach CANNOT edit client performance records; Client is sole author).
  - `BR-TRACK-008` (Logged exercises store exercise name and type snapshot; immutable history).
  - `BR-TRACK-009` (Client can log workouts for today and the previous 7 days only).
- **Main Data Entities:** `workout_sessions`, `logged_exercises`, `workout_sets`.
- **Access Restrictions:**
  - Only the performing Client can record, edit, or delete workout sets (TRACK-27).
  - Coach has read-only access while the relationship is active (COACH-06).
  - Owner has zero access (OWNER-07).

---

### Module 13: Performance & History
- **Owns:** Aggregated workout history retrieval, past performance lookup, and training streak/day derivations.
- **Depends On:** Module 12 (`Workout Tracking`), Module 06 (`Coach-Client Relationships`).
- **Publishes:** None.
- **Consumes:** None.
- **Main Features & Operations:**
  - Querying client workout history by date, week, or exercise.
  - Providing previous performance lookup during active workout logging (TRACK-26).
  - Deriving completed training days from logged workout sessions.
  - Rendering historical records using immutable snapshots even if exercises or coach accounts have been deleted.
- **Main Actors:** Client (own history), Coach (active clients' history).
- **Governing Business Rules:**
  - `BR-PROGRESS-001` (Clients retain access to own workout history and progress permanently).
  - `BR-PROGRESS-002` (Coach can view workout history of active clients only).
  - `BR-PROGRESS-004` (Coach loses access immediately when relationship terminates; REL-23).
  - `BR-PROGRESS-005` (MVP progress scope: per-exercise history, training days, previous performance).
  - `BR-TRACK-007` (History preserved after relationship end, coach deletion, exercise archive).
- **Main Data Entities:** `workout_sessions`, `logged_exercises`, `workout_sets`.
- **Access Restrictions:**
  - Coaches can only query history for clients who currently have `status = 'active'`.
  - Platform Owner has zero access to workout history (OWNER-07).

---

### Module 14: Notifications
- **Owns:** Dispatching, persisting, debouncing, and managing read/unread state of in-app notifications.
- **Depends On:** Module 02 (`User Management`).
- **Publishes:** `NotificationDispatchedEvent`, `NotificationReadEvent`.
- **Consumes:** Subscribes to events across modules:
  - `JoinRequestCreatedEvent` (notifies Coach).
  - `RelationshipStartedEvent` (notifies Client).
  - `JoinRequestRejectedEvent` (notifies Client).
  - `JoinRequestExpiredEvent` (notifies Client).
  - `RelationshipEndedEvent` (notifies affected party).
  - `ScheduleAssignedEvent` / `ScheduleUpdatedEvent` (batched notification to Client).
  - `CoachDeletedEvent` / `CoachDeactivatedEvent` (notifies affected clients).
  - `ClientDeletedEvent` (notifies linked coach).
- **Main Features & Operations:**
  - Storing notifications in the database with read/unread flags (`read_at`).
  - Batching schedule update notifications within a 15-minute debounce window (SCHEDULE-16).
  - Querying unread notifications and badge counters.
  - Marking notifications as read.
- **Main Actors:** Owner, Coach, Client (recipients).
- **Governing Business Rules:**
  - `BR-NOTIF-001` (In-app notifications persisted in database; NO SMS, email, or push in MVP).
  - `BR-NOTIF-002` (Users receive notifications relevant only to their authorized account).
  - `BR-NOTIF-003` (Distinguishes read and unread notifications).
  - `BR-NOTIF-004` to `BR-NOTIF-012` (Defines specific trigger events).
  - `BR-SCHEDULE-003` (Schedule updates within short window are batched into one notification).
- **Main Data Entities:** `notifications`.
- **Access Restrictions:**
  - Users can only fetch and update their own notifications.

---

### Module 15: Owner Administration
- **Owns:** Owner-facing administrative dashboard views, platform analytics, and orchestrating administrative actions through domain services.
- **Depends On:** Module 02 (`User Management`), Module 03 (`Coach Management`), Module 04 (`Coach Codes`), Module 06 (`Coach-Client Relationships`), Module 07 (`Exercise Library`), Module 16 (`Account Deactivation & Deletion`), Module 17 (`Audit Logging`).
- **Publishes:** None (delegates action execution to respective modules).
- **Consumes:** None.
- **Main Features & Operations:**
  - System dashboard metrics and user directory queries.
  - Filtering users by role, state, and status.
  - Triggering Coach account creation via Module 03.
  - Triggering Coach Code regeneration via Module 04.
  - Triggering account deactivation/deletion via Module 16.
  - Triggering administrative relationship termination via Module 06.
  - Managing Public Exercise Library content via Module 07.
  - Inspecting Coach Private Libraries in read-only mode via Module 07.
  - Setting temporary passwords for user account recovery via Module 01.
- **Main Actors:** Owner.
- **Governing Business Rules:**
  - `BR-ROLE-010` (Owner accesses client account data only; NEVER workout data).
  - `BR-LIB-001` (Owner manages Public Exercise Library).
  - `BR-LIB-003` (Owner inspects Coach Private Libraries in read-only mode).
  - `BR-REL-007` (Owner regenerates Coach Codes).
  - `BR-REL-025` (Owner terminates relationships administratively).
  - `BR-AUTH-015` (Owner sets temporary passwords for recovery).
- **Main Data Entities:** None directly (aggregates data from other modules).
- **Boundary Clarification:** Module 15 is strictly an **orchestrator and presenter** for the Owner. It does not contain independent account lifecycle or relationship termination logic; it calls Module 03, Module 06, and Module 16.

---

### Module 16: Account Deactivation & Deletion
- **Owns:** Centralized account deactivation, reactivation, and permanent deletion workflows, along with their mandatory transactional side-effects.
- **Depends On:** Module 02 (`User Management`), Module 04 (`Coach Codes`), Module 05 (`Join Requests`), Module 06 (`Coach-Client Relationships`), Module 07 (`Exercise Library`), Module 08 (`Exercise Media Management`), Module 10 (`Workout Schedules`), Module 14 (`Notifications`), Module 17 (`Audit Logging`).
- **Publishes:** `CoachDeactivatedEvent`, `CoachReactivatedEvent`, `CoachDeletedEvent`, `ClientDeactivatedEvent`, `ClientReactivatedEvent`, `ClientDeletedEvent`.
- **Consumes:** None (invoked by User self-delete or Owner admin).
- **Main Features & Operations:**
  - Client voluntary self-deletion with confirmation (ACCOUNT-01, 15).
  - Coach voluntary self-deletion with confirmation (ACCOUNT-04).
  - Owner administrative deactivation and reactivation of Coach and Client accounts.
  - Owner administrative deletion of Coach and Client accounts.
  - Orchestrating deletion side-effects inside database transactions:
    - Invalidate all active tokens/sessions.
    - Delete coach-assigned schedules (REL-31).
    - Restore affected clients' frozen personal schedules (SCHEDULE-20).
    - Close pending requests and terminate relationships.
    - Purge coach private exercises and queue media files for deletion.
- **Main Actors:** Owner, Coach (self-delete), Client (self-delete).
- **Governing Business Rules:**
  - `BR-ACCOUNT-001` (Client self-deletion permanently deletes data: profile, personal schedules, logs).
  - `BR-ACCOUNT-002` (Deleting client ends active relationship, notifies coach, closes pending requests).
  - `BR-ACCOUNT-003` (Coach deletion removes profile, private library, templates, assigned schedules).
  - `BR-ACCOUNT-004` (Coach deletion does NOT delete clients; clients become Free, keep history, restore personal schedule; REL-31, ACCOUNT-07).
  - `BR-ACCOUNT-005` (Coach deactivation blocks login, immediately ends active relationships, keeps library stored; code becomes unusable; ACCOUNT-08 to 14).
  - `BR-ACCOUNT-006` (Client deactivation blocks login, immediately ends active relationship, keeps history).
  - `BR-ACCOUNT-008` (The Owner account CANNOT be deleted through the application; ACCOUNT-18).
  - `BR-ACCOUNT-011` (Permanent deletion takes effect immediately in the application; backups kept 30 days).
- **Main Data Entities:** `users`, `coach_codes`, `join_requests`, `coach_client_relationships`, `workout_schedules`, `personal_access_tokens`.
- **Access Restrictions:**
  - The Owner account cannot be deleted via API.

---

### Module 17: Audit Logging
- **Owns:** Recording, persisting, and querying an immutable audit trail of administrative and security events.
- **Depends On:** Module 02 (`User Management`).
- **Publishes:** None.
- **Consumes:** Subscribes to administrative events (`CoachCreatedEvent`, `CoachDeactivatedEvent`, `CoachDeletedEvent`, `RelationshipEndedEvent`, `CoachCodeRegeneratedEvent`, `PasswordChangedEvent`).
- **Main Features & Operations:**
  - Capturing administrative actions: actor ID, action name, target type, target ID, IP address, and non-sensitive metadata.
  - Owner viewing and filtering of audit log entries.
- **Main Actors:** Owner (viewer), System Services (writer).
- **Governing Business Rules:**
  - `BR-AUDIT-001` (Administrative actions logged: creation, deactivation, reactivation, deletion, resets, regenerations, terminations).
  - `BR-AUDIT-002` (Owner can view audit log).
  - `BR-AUDIT-003` (Entries store identifiers and action only; strictly NO workout data or passwords).
- **Main Data Entities:** `audit_logs`.
- **Access Restrictions:**
  - Only Owner can view audit logs. Audit log entries are immutable (no updates or deletes via API).

---

## 3. Module Dependency Overview

```mermaid
graph TD
    %% Core Identity Layer
    M01[01. Auth & Recovery] --> M02[02. User Management]
    M02 --> M03[03. Coach Management]
    M02 --> M04[04. Coach Codes]
    
    %% Relationship Layer
    M04 --> M05[05. Join Requests]
    M02 --> M05
    M05 --> M06[06. Relationships]
    M02 --> M06
    
    %% Content Layer
    M02 --> M07[07. Exercise Library]
    M07 --> M08[08. Media Management]
    M06 -.->|streaming auth| M08
    M03 --> M09[09. Workout Templates]
    M07 --> M09
    
    %% Execution Layer
    M09 --> M10[10. Workout Schedules]
    M06 --> M10
    M07 --> M10
    M10 --> M11[11. Schedule Customization]
    M07 --> M11
    
    %% Tracking & History Layer
    M10 --> M12[12. Workout Tracking]
    M07 --> M12
    M12 --> M13[13. Performance & History]
    M06 -.->|view auth| M13
    
    %% Administration & Lifecycle Layer
    M15[15. Owner Admin] --> M02
    M15 --> M03
    M15 --> M04
    M15 --> M06
    M15 --> M07
    M15 --> M16[16. Deactivation & Deletion]
    
    M16 --> M02
    M16 --> M04
    M16 --> M05
    M16 --> M06
    M16 --> M07
    M16 --> M08
    M16 --> M10
    
    %% Cross-Cutting Infrastructure
    M05 -.->|events| M14[14. Notifications]
    M06 -.->|events| M14
    M10 -.->|events| M14
    M16 -.->|events| M14
    
    M01 -.->|events| M17[17. Audit Logging]
    M03 -.->|events| M17
    M04 -.->|events| M17
    M06 -.->|events| M17
    M16 -.->|events| M17

    classDef core fill:#e1f5fe,stroke:#0288d1,stroke-width:1px;
    classDef rel fill:#e8f5e9,stroke:#388e3c,stroke-width:1px;
    classDef content fill:#fff3e0,stroke:#f57c00,stroke-width:1px;
    classDef tracking fill:#fce4ec,stroke:#c2185b,stroke-width:1px;
    classDef admin fill:#f3e5f5,stroke:#7b1fa2,stroke-width:1px;
    classDef infra fill:#efebe9,stroke:#5d4037,stroke-width:1px;

    class M01,M02,M03,M04 core;
    class M05,M06 rel;
    class M07,M08,M09,M10,M11 content;
    class M12,M13 tracking;
    class M15,M16 admin;
    class M14,M17 infra;
```

---

## 4. Clarified Module Boundaries & Overlap Resolutions

### 4.1 Module 03 (Coach Management) vs. Module 15 (Owner Admin) vs. Module 16 (Deactivation & Deletion)
- **Previous Ambiguity:** Unclear which module handles coach deletion, deactivation, and administrative actions.
- **Strict Boundary Resolution:**
  - **Module 03 (Coach Management):** Exclusively owns Coach **provisioning** (initial account creation, workspace bootstrapping). It contains no deletion logic.
  - **Module 15 (Owner Administration):** The **entry point and orchestrator** for Owner UI workflows. It provides admin dashboards and user directories. When an Owner clicks "Deactivate Coach", Module 15 delegates directly to Module 16. Module 15 contains zero lifecycle business logic.
  - **Module 16 (Account Deactivation & Deletion):** The **authoritative execution engine** for account lifecycle transitions. It encapsulates the complex domain rules for both Coach and Client deactivation, reactivation, and permanent deletion (including schedule restoration and token purging).

### 4.2 Module 07 (Exercise Library) vs. Module 08 (Exercise Media Management)
- **Previous Ambiguity:** Media handling mixed with exercise catalog definitions.
- **Strict Boundary Resolution:**
  - **Module 07 (Exercise Library):** Owns exercise definitions, names, descriptions, exercise types, and soft-archival (`is_archived`). It has no awareness of storage disks, file streams, or MIME validations.
  - **Module 08 (Exercise Media Management):** Owns binary uploads, video validation, private disk storage, protected video streaming, and compensating file deletion.

---

## 5. Critical Cross-Module Workflows

### 5.1 Coach Account Deletion Workflow (Module 16 Orchestration)
```mermaid
sequenceDiagram
    autonumber
    actor Owner as Owner (via M15)
    participant M16 as M16: Deactivation & Deletion
    participant M06 as M06: Relationships
    participant M10 as M10: Schedules
    participant M07 as M07: Exercise Library
    participant M08 as M08: Media Management
    participant M04 as M04: Coach Codes
    participant M14 as M14: Notifications
    participant M17 as M17: Audit Logging

    Owner->>M16: Trigger DeleteCoachAccount(coach_id)
    
    rect rgb(245, 245, 245)
        Note over M16: Database Transaction Block
        M16->>M06: Query affected active clients
        M16->>M10: DELETE FROM workout_schedules WHERE coach_id = coach_id (REL-31)
        Note over M10: Client workout_sessions remain 100% intact (schedule_id=NULL)
        M16->>M10: UPDATE workout_schedules SET status='active' WHERE type='personal' AND status='frozen' (SCHEDULE-20)
        M16->>M06: UPDATE coach_client_relationships SET status='terminated'
        M16->>M07: SELECT file paths FROM exercise_media for coach private exercises
        M16->>M07: DELETE coach private exercises
        M16->>M04: Revoke coach code
        M16->>M16: DELETE coach user record
        M16->>M17: Write coach_deleted audit log
        Note over M16: Commit Database Transaction
    end

    Note over M16: Post-Commit Execution (afterCommit)
    M16->>M14: Queue in-app notification to all affected clients
    M16->>M08: Queue DeleteMediaFilesJob for private exercise media
```

---

### 5.2 Relationship Termination Workflow (Module 06 Orchestration)
```mermaid
sequenceDiagram
    autonumber
    actor Actor as Coach, Client, or Owner
    participant M06 as M06: Relationships
    participant M10 as M10: Schedules
    participant M12 as M12: Tracking
    participant M14 as M14: Notifications

    Actor->>M06: TerminateRelationship(rel_id)
    rect rgb(245, 245, 245)
        Note over M06: Database Transaction Block
        M06->>M06: Set relationship status='terminated', ended_at=NOW()
        M06->>M10: DELETE coach-assigned schedule (REL-31)
        Note over M12: workout_sessions.schedule_id set to NULL;<br/>Workout logs permanently preserved!
        M06->>M10: Restore client's personal schedule: status='active' (SCHEDULE-20)
        Note over M06: Commit Database Transaction
    end
    M06->>M14: Dispatch RelationshipEndedNotification (afterCommit)
    Note over M06: Former Coach access revoked immediately on next request
```

---

## 6. Suggested Implementation Phasing

To assist development sequencing while honoring the Master PRD's scope, the 17 modules are organized into three implementation phases. **All features described below are confirmed MVP requirements; phasing reflects build sequence only.**

| Phase | Core Goal | Included Modules | PRD Alignment |
|---|---|---|---|
| **Phase 1: Core Foundation & Tracking** | Phone auth, Coach Codes, Join Requests, Relationships, Private Library with direct image and video uploads, Direct schedule assignment, Set-by-set tracking & history, Core notifications. | M01 (Auth), M02 (Users), M03 (Coach), M04 (Codes), M05 (Requests), M06 (Relationships), M07 (Private Library), M08 (Direct image/video upload & streaming), M10 (Coach schedule direct), M12 (Tracking), M13 (History), M14 (Core notifications). | **Milestone M1** (Coach-led core flow) |
| **Phase 2: Templates, Overrides & Governance** | Public Exercise Library, Reusable workout templates, Personal schedules (Free mode), Date overrides, Schedule freezing/restoring, Account deactivation & deletion, Audit logs. | M07 (Public Library), M09 (Templates), M10 (Personal schedules), M11 (Date overrides), M14 (Extended notifications), M15 (Owner admin), M16 (Deactivation & deletion), M17 (Audit logs). | **Milestone M2** (Public mode, overrides, governance) |
| **Phase 3: Search Polish & Quota Enforcement** | Coach storage quota enforcement (MEDIA-10), Advanced search and filtering across libraries and clients. | M07 (Search & filtering), M08 (Coach storage quota tracking). | **Milestone M3** (Search polish & quotas — still MVP) |
