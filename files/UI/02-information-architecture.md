# FitGolden — UI/UX Phase 1: Information Architecture

**Version:** 1.0 · **Status:** Draft for review · **Date:** November 2026
**Companion document:** `01-design-foundation.md`

This document defines how FitGolden is organized and how each role moves through it. It covers role-based structure, navigation, the screen inventory, high-level user journeys, and screen relationships. It contains no screen layouts, mockups, or code.

---

## Table of Contents

1. [Sources, Conventions, and Limitations](#1-sources-conventions-and-limitations)
2. [A. Role-Based Application Structure](#2-a-role-based-application-structure)
3. [B. Navigation Hierarchy](#3-b-navigation-hierarchy)
4. [C. Complete Screen Inventory](#4-c-complete-screen-inventory)
5. [D. Role & Access-Aware Navigation](#5-d-role--access-aware-navigation)
6. [E. User Journey Overview](#6-e-user-journey-overview)
7. [F. Information Architecture Diagrams](#7-f-information-architecture-diagrams)
8. [G. Screen Relationships](#8-g-screen-relationships)
9. [Review: Consistency, Completeness, and Unresolved Issues](#9-review-consistency-completeness-and-unresolved-issues)

---

## 1. Sources, Conventions, and Limitations

### 1.1 Sources read

| Source | Status |
|---|---|
| `FitGolden_Master_PRD.md` | Read in full. |
| `FitGolden — PRD Section 04: Business Rules.md` | Read in full. (The brief names it with an underscore, `Section 04_ Business Rules`. The file in the workspace uses a colon.) |
| `files/database-design/` | **Not available.** |
| `files/system-design/` | **Not available.** |
| `files/database-design-audit/` | **Not available.** |

Because the database design, system design, and audit documents were not available, the screen inventory was not checked against the data structure or the module boundaries. It relies on the PRD and Business Rules only.

The UI/UX Pro Max skill's search database was not available. The structural recommendations here come from the skill's built-in navigation rules (predictable back behavior, at most five bottom-navigation items, deep linking, no overloaded navigation) and general practice, not from database matches.

### 1.2 Conventions

| Marker | Meaning |
|---|---|
| **Documented** | The screen or behavior follows from a PRD requirement or Business Rule, cited by ID. |
| **Recommendation (R)** | My proposal. It is not a requirement and needs approval. |
| **MS** | Milestone from the PRD (M1, M2, M3). The PRD calls milestones a proposed build order. Every item stays in the MVP. |
| **Open** | The PRD or Business Rules leave it undecided. It is not assumed here. |
| **Should Have** | Lower priority in the PRD. |

Terminology follows the PRD: **Client Free** and **Client With Coach** (the brief says "Free Client").

### 1.3 Screen IDs

`SH-` shared, `OW-` Owner, `CO-` Coach, `CL-` Client. Journey IDs: `CJ-` Client, `KJ-` Coach, `OJ-` Owner.

---

## 2. A. Role-Based Application Structure

The three roles have different jobs, different data boundaries, and different devices. They do not share one navigation structure.

| Role | Job in the product | Primary device (assumption) | Structure | Reasoning |
|---|---|---|---|---|
| **Owner** | Administer the platform: create Coaches, manage accounts, manage Coach Codes, manage the Public Library, assist account recovery. | Computer, short sessions (Master PRD 9.2, persona 01) | **Admin console** organized by object (Coaches, Users, Library, Audit Log). | The Owner works on objects and lists, not on training. Few destinations, deep detail pages. The Owner never sees workout data (OWNER-07, BR-ROLE-010), so no training area exists in this structure. |
| **Coach** | Run a coaching practice: handle requests, manage Clients, keep a private library, build templates, assign and edit schedules, monitor performance. | Phone and computer (persona 02) | **Practice workspace** organized by Clients first, then Library and Programs. | The Client is the Coach's central object. Almost every Coach task starts from a Client or from a pending request. Schedules and performance are reached through the Client, which also enforces that access ends with the relationship (REL-23). |
| **Client** | Follow a schedule, log sets, see history and progress, and optionally work with a Coach. | Phone, at the gym (personas 03 and 04) | **Training companion** organized by time and activity (Home, Schedule, Library, Progress), with the Coach relationship as a secondary area. | Clients return daily for one job: do today's workout. The structure is flat, short, and thumb-reachable, and adapts to the Client's state. |

Common to all roles: authentication screens, account settings, and the shared exercise screens.

Principles applied:

1. **Each role sees only its own destinations.** Areas a role can never use are hidden, not disabled, so there is nothing to misread.
2. **The Client's state shapes the navigation.** Client Free and Client With Coach differ in their schedule behavior and in one entry point (Join a Coach versus My Coach).
3. **Depth follows frequency.** The Client's daily path (Home, today's workout, logging) is one or two taps. Rare administrative actions sit deeper.
4. **Destructive and far-reaching actions live inside detail pages, never in the main navigation.** Examples: regenerate Coach Code, deactivate Coach, end relationship, delete account.

---

## 3. B. Navigation Hierarchy

Navigation patterns here are structural. The visual navigation design belongs to the next phase.

### 3.1 Owner

| Aspect | Definition |
|---|---|
| Pattern | Desktop: persistent sidebar on the start side (right in RTL) from the `lg` breakpoint. Mobile: top bar with a drawer. Few destinations, so the drawer stays short. |
| Main navigation | Dashboard · Coaches · Users · Public Library (M2) · Audit Log (M2, Should Have) |
| Navigation groups | **People:** Coaches, Users. **Content:** Public Library. **Administration:** Audit Log. |
| Secondary navigation | Coaches: list, then Coach Details sections (Overview, Coach Code, Private Library read-only (M2), Actions). Users: lookup list, then Client account details. |
| Important destinations | Create Coach (primary action on Coaches), Coach Code regenerate (inside Coach Details), set temporary password (inside Coach Details and Client account details). |
| Account and profile | Account menu in the top bar: Account Settings, Log out. |
| Notification access | **None.** The PRD defines no notification events for the Owner (NOTIF-04 to NOTIF-15 target Coaches and Clients). No bell is shown (R). |
| Milestone note | M1 has Dashboard, Coaches, and a minimal Users lookup by phone (OWNER-08). M2 adds the Public Library, full user management, and the Audit Log. |

### 3.2 Coach

| Aspect | Definition |
|---|---|
| Pattern | Desktop: persistent sidebar from `lg`. Mobile: bottom navigation (at most five items) plus a header with the notification bell and the account menu. |
| Main navigation | Dashboard · Clients · Exercises · Templates (M2) |
| Navigation groups | **Clients:** active Clients and pending Join Requests. **Library:** My exercises and Public Library (M2). **Programs:** Templates (M2). Schedules and performance are reached from a Client, not from the main navigation. |
| Secondary navigation | Clients: segmented between **Active Clients** and **Join Requests** (with a pending count). Client Details: **Overview · Schedule · Performance**. Exercises: **My exercises · Public Library (M2)**. Templates: list, then Template Builder. |
| Important destinations | Join Requests (also reachable from the Dashboard and from notifications), Client Schedule, Client Performance, own Coach Code (shown on the Dashboard, REL-07). |
| Account and profile | Account menu in the header (desktop and mobile): Account Settings, Log out. |
| Notification access | Bell in the header at all sizes, with an unread count (NOTIF-10). It opens Notifications (SH-05). |
| Milestone note | M1 bottom navigation has three items (Home, Clients, Exercises). Templates appear in M2. Navigation items appear only when their feature exists. |

### 3.3 Client

| Aspect | Definition |
|---|---|
| Pattern | Mobile: bottom navigation with four or five items. Header with the notification bell and the account menu. Desktop: the same items as a top bar or narrow side rail around a centered content column. |
| Main navigation (both states) | Home · Schedule · Library (M2) · Progress · More |
| Navigation groups | **Train:** Home, Schedule. **Learn:** Library. **Review:** Progress (history and progress as two views of one tab). **Account:** More. |
| Secondary navigation | Schedule: week overview, then a day, then an exercise. Progress: segmented between **History** and **Progress**. More: Coach area, Account Settings, Log out. |
| Differences by state | **Client Free:** Schedule shows the personal schedule and offers its builder (M2). More and Home offer **Join a Coach**. **Client With Coach:** Schedule shows the assigned schedule read-only. More and Home offer **My Coach**. Personal schedule creation and Join a Coach are not shown. |
| Important destinations | Today's workout (Home to Daily Workout), Exercise Logging, Join a Coach (Free), My Coach (With Coach), Notifications. |
| Workout flow | During exercise logging the bottom navigation is hidden to give room and avoid accidental taps (R). A clear exit returns to the Daily Workout. |
| Account and profile | Account menu in the header and Account Settings under More. |
| Notification access | Bell in the header with an unread count (NOTIF-10). |
| Milestone note | M1 Client navigation has Home, Schedule (assigned schedule), Progress, and More. Library and the personal schedule builder arrive in M2, so a Client Free in M1 mainly uses Join a Coach. |

---

## 4. C. Complete Screen Inventory

### 4.1 Verification of the screens suggested in the brief

Every suggested item was checked against the PRD and Business Rules before inclusion.

| Suggested in the brief | Decision | Reason |
|---|---|---|
| Login | Included as SH-01 | AUTH-12, AUTH-13. |
| Client Registration | Included as SH-02 | AUTH-01 to AUTH-06. |
| Account Recovery | **No separate screen.** Guidance text on SH-01 (R). Owner actions in OW-04 and OW-06. | Recovery is Owner-assisted only (AUTH-17, BR-AUTH-016). There is no self-service form to design. |
| Profile and Account Settings | Included as SH-04 | ACCOUNT-20. |
| Notifications | Included as SH-05 (Coach and Client only) | NOTIF-01 to NOTIF-15. No Owner events are defined. |
| Owner: Dashboard | Included as OW-01 | OWNER-01. Content is open (OPEN-15). |
| Owner: Coach Management | Included as OW-02 | OWNER-03. |
| Owner: Create Coach | Included as OW-03 | AUTH-07, AUTH-08. |
| Owner: Coach Details | Included as OW-04 | OWNER-03, OWNER-05, REL-07. |
| Owner: Client/User Management | Included as OW-05 and OW-06 | OWNER-02, OWNER-07. A list and a details screen. |
| Owner: Public Exercise Library | Merged into SH-06 (public scope) | One library screen serves several roles. |
| Owner: Exercise Management | Merged into SH-08 (Exercise Editor) | One editor serves Owner and Coach. |
| Owner: Coach Code Management | **No standalone screen.** Part of OW-03 and OW-04. | REL-01 and REL-07 define code generation and regeneration as Owner actions. A separate screen is not justified. |
| Owner: Administrative Actions | **No standalone screen.** Actions inside OW-04 and OW-06, plus the Audit Log (OW-07). | The PRD defines these as actions on accounts and relationships. |
| Coach: Dashboard | Included as CO-01 | COACH-01. |
| Coach: Clients | Included as CO-02 | COACH-02. |
| Coach: Client Details | Included as CO-03 | COACH-02, COACH-06. |
| Coach: Join Requests | Included as CO-04 | COACH-03, REL-14 to REL-17. |
| Coach: Public Exercise Library | Merged into SH-06 (public scope, read-only) | LIB-04. |
| Coach: Private Exercise Library | Merged into SH-06 (private scope) | LIB-06, LIB-07. |
| Coach: Exercise Details | Included as SH-07 (shared) | LIB-05, MEDIA-05. |
| Coach: Workout Templates | Included as CO-05 | WORKOUT-01 to WORKOUT-03. |
| Coach: Template Builder | Included as CO-06 | WORKOUT-04, WORKOUT-05, WORKOUT-12. |
| Coach: Client Workout Schedules | Included as CO-07 | SCHEDULE-01 to SCHEDULE-08. |
| Coach: Schedule Editor | Included as CO-08 | SCHEDULE-03, SCHEDULE-05, SCHEDULE-18. |
| Coach: Client Performance and History | Included as CO-09 | PROGRESS-02, TRACK-14. |
| Client: Dashboard | Included as CL-01 | CLIENT-01, CLIENT-02. |
| Client: Weekly Workout Schedule | Included as CL-02 | SCHEDULE-01, SCHEDULE-04. |
| Client: Daily Workout Details | Included as CL-03 | SCHEDULE-04, TRACK-06. |
| Client: Workout Session | **No separate screen.** It is the flow from CL-03 through CL-04, one exercise after another. | TRACK-06 describes finishing one exercise and moving to the next. No session summary or completion screen is required, and what counts as a recorded workout is open (BR-PROGRESS-002). |
| Client: Set Logging | Included as CL-04 (Exercise Logging) | TRACK-03 to TRACK-11. |
| Client: Exercise Details | Included as SH-07 (shared) | MEDIA-05. |
| Client: Personal Schedule Builder | Included as CL-05 | SCHEDULE-09 to SCHEDULE-12. |
| Client: Join Coach | Included as CL-06 | REL-03, REL-08. |
| Client: Join Request Status | **Merged into CL-06** as a state of the same screen | One topic (enter code, then confirm, then pending, then outcome). A second screen would duplicate it. Can be split if you prefer. |
| Client: Workout History | Included as CL-08 | TRACK-12, TRACK-13, TRACK-15. |
| Client: Basic Progress | Included as CL-09 | PROGRESS-06. |
| *Added:* Set New Password | Included as SH-03 | AUTH-11 requires a password change at first login for Owner-set passwords. |
| *Added:* Audit Log | Included as OW-07 (Should Have, M2) | AUDIT-01 to AUDIT-03. |
| *Added:* My Coach | Included as CL-07 (**Recommendation**) | REL-20 lets a Client end the relationship, but no requirement names a screen. A small relationship screen gives the action a home. |

### 4.2 Shared screens

| ID | Screen | Target role | Purpose | Main information displayed | Main actions | Related modules and requirements | Important access restrictions | Journeys | MS | Basis |
|---|---|---|---|---|---|---|---|---|---|---|
| SH-01 | Login | Visitor (all roles log in here) | Authenticate by phone and password and route to the role's workspace. | Phone and password fields, generic error area, link to registration, a short note that password recovery goes through the Owner. | Log in. Go to registration. | Authentication, Security. BR-AUTH-010, 011, 016, 017. AUTH-12, 13, 15, 17. SEC-01, 03. | Visitors only. Deactivated accounts cannot log in (BR-AUTH-017). No self-service reset (AUTH-17). CAPTCHA and rate limits apply. | CJ-01, KJ-01, OJ-01 | M1 | Documented. The recovery note is a recommendation. |
| SH-02 | Client Registration | Visitor | Create a Client account. | Full name, phone number, password, CAPTCHA, guidance on the accepted phone format and password policy. | Register. | Authentication. BR-AUTH-001 to 006, 015. AUTH-01 to 06, 19, 21. SEC-01. | Visitors only. Coaches cannot register (AUTH-07). Coach Code is not part of registration (AUTH-05). No OTP (AUTH-06). Egyptian mobile numbers only (AUTH-03). | CJ-01 | M1 | Documented |
| SH-03 | Set New Password | Coach, Client (after an Owner-set password) | Replace a temporary password at first login. | New password, confirmation, password guidance. | Set password. | Authentication. BR-AUTH-009. AUTH-11, AUTH-17. | Shown only for a temporary password set by the Owner (new Coach account or reset). | KJ-01, CJ-01, OJ-07 | M1 | Documented |
| SH-04 | Account Settings | All roles | Manage the user's own account. | Name, phone number (read-only), password change, delete-account entry. | Change name. Change password (current password required). Delete account with confirmation. | Authentication, Account. BR-AUTH-012, 018. BR-ACCOUNT-002, 007, 013, 014. ACCOUNT-20, ACCOUNT-15. | Users cannot change the phone number (ACCOUNT-20). The Owner account cannot be deleted in the app (ACCOUNT-18). Deletion needs explicit confirmation. | CJ-08, KJ-09, OJ-06 | M1 (deletion M2) | Documented. Showing the phone read-only is a recommendation. |
| SH-05 | Notifications | Coach, Client | Read in-app notifications and go to the related item. | Notification list with read and unread state, event description, time. | Open the related destination. Mark as read (R). | Notifications. BR-NOTIF-001 to 014. NOTIF-01 to 15. | Own notifications only (NOTIF-09). Not provided for the Owner (no events defined). | CJ-02, CJ-05, CJ-08, KJ-03, KJ-09 | M1 (some events M2) | Documented |
| SH-06 | Exercise Library | Owner, Coach, Client | Browse exercises in one of two scopes. **Public:** Owner manages, Coach and Client read. **Private:** Coach manages their own, Owner views a Coach's read-only. | Exercise list with name, type, media thumbnail, and source. Search and filtering (Should Have, M3). | Open an exercise. Create an exercise (Owner in Public, Coach in own Private). | Library and Media. BR-LIB-001 to 007. LIB-01 to 10. OWNER-04, 05. COACH-04. SEARCH-01, 02. | Visitors none. Clients and Coaches never see another Coach's Private Library. Owner has no edit rights on a Private Library. Archived exercises are not listed (BR-LIB-007). | CJ-03, KJ-04, OJ-04 | M1 (private), M2 (public) | Documented |
| SH-07 | Exercise Details | Owner, Coach, Client | View one exercise in full. | Name, description, media (images, videos, external links), exercise type, source (public or private). | Role-dependent: edit or archive (Owner for public, Coach for own private). Others view only. | Library and Media. BR-LIB-005, 011 to 016. MEDIA-05, MEDIA-08. | Files of a private exercise reach only the owning Coach, the Owner (read-only), and Clients with an active relationship whose assigned schedule includes it (BR-LIB-016, Proposed). | CJ-05, CJ-06, KJ-04 | M1 | Documented |
| SH-08 | Exercise Editor | Owner (Public), Coach (own Private) | Create or edit an exercise. | Name, description, exercise type, media upload or external link, validation messages. | Save. Archive (the "delete" action, BR-LIB-007). Add media. | Library and Media. BR-LIB-005, 007, 008, 011 to 014, 017 to 019. LIB-02, 07. MEDIA-03, 04. | Only the library's owner can edit. Direct video upload and limits are open (OPEN-11). | KJ-04, OJ-04 | M1 (images), M3 (direct video) | Documented |

### 4.3 Owner screens

| ID | Screen | Target role | Purpose | Main information displayed | Main actions | Related modules and requirements | Important access restrictions | Journeys | MS | Basis |
|---|---|---|---|---|---|---|---|---|---|---|
| OW-01 | Owner Dashboard | Owner | Entry point to administration. | Shortcuts to Coaches, Users, Public Library, and Audit Log. Content is open (OPEN-15). | Navigate. | OWNER-01. OPEN-15. | Owner only. No workout data. | OJ-01 | M1 | Documented. Content open. |
| OW-02 | Coaches | Owner | List and find Coaches. | Coach name, phone number, account status (active or deactivated). | Open a Coach. Create a Coach. | Roles, Account. OWNER-03. BR-AUTH-008. ACCOUNT-08 to 14. | Owner only. | OJ-02, OJ-03 | M1 | Documented |
| OW-03 | Create Coach | Owner | Create a Coach account. | Coach name, phone number, initial password (temporary), Coach Code. | Create the account. | Authentication, Coach Codes. AUTH-07 to 11. REL-01. BR-AUTH-008, 009. | Egyptian mobile number, unique across roles (AUTH-03, AUTH-09). A Client cannot be converted into a Coach (AUTH-23). When the code is generated is open (UR-09). | OJ-03 | M1 | Documented |
| OW-04 | Coach Details | Owner | View and manage one Coach. | Name, phone number, account status, Coach Code, link to the Coach's Private Library (read-only). | Regenerate Coach Code. Deactivate or reactivate. Delete. Set a temporary password. Open the Private Library. | Coach Codes, Account, Audit. BR-REL-003, 006. BR-ACCOUNT-008, 009, 011, 012. OWNER-05, OWNER-08. REL-07. | Owner only. Cannot edit the Private Library and cannot see templates or assigned schedules (OWNER-09). Whether the screen lists the Coach's Clients is not specified. | OJ-02, OJ-03, OJ-05, OJ-07 | M1 (create, code, reset), M2 (deactivate, delete, library view) | Documented |
| OW-05 | Users | Owner | Find and list Clients, including lookup by phone. | Name, phone number, account status, Client state, linked Coach, registration date. | Search by phone. Open account details. | Roles, Account. OWNER-02, 07, 08. | Account data only (BR-ROLE-010). | OJ-06, OJ-07 | M1 (lookup), M2 (full list) | Documented |
| OW-06 | Client Account Details | Owner | View and administer one Client account. | The same account data fields as OW-05. | Set a temporary password. Deactivate or reactivate (Should Have). Delete. End the Coach relationship administratively. | OWNER-07, 08. REL-21. ACCOUNT-17, 19. BR-ACCOUNT-005, 006. | Owner only. **No workout data** (schedules, logs, weights, progress). | OJ-06, OJ-07 | M1 (reset), M2 (others) | Documented |
| OW-07 | Audit Log | Owner | Review administrative actions. | Actor, action, target ID, time. | Browse the log. | Audit. AUDIT-01 to 03. BR-AUDIT-001 to 005. | Owner only. Entries hold identifiers and the action only (AUDIT-03). **Should Have.** | OJ-02 to OJ-07 | M2 | Documented (Should Have) |

### 4.4 Coach screens

| ID | Screen | Target role | Purpose | Main information displayed | Main actions | Related modules and requirements | Important access restrictions | Journeys | MS | Basis |
|---|---|---|---|---|---|---|---|---|---|---|
| CO-01 | Coach Dashboard | Coach | Entry point to the practice. | Access to pending Join Requests, an overview of Client activity, the Coach's own Coach Code. Content is open (OPEN-15). | Go to requests, Clients, exercises. | COACH-01. REL-07. Master PRD 9.3. OPEN-15. | Coach only. | KJ-01, KJ-03 | M1 | Documented. Content open. |
| CO-02 | Clients | Coach | List the Coach's active Clients. | Client names and status. Which fields are shown is open. | Open a Client. Search (Should Have, M3). | Roles, Relationships. COACH-02. BR-ROLE-008. SEARCH-03. | Own active Clients only. A Client disappears from the list when the relationship ends (REL-23). | KJ-02, KJ-09 | M1 | Documented |
| CO-03 | Client Details | Coach | Hub for one Client. | Client profile fields (open, OBD-10), relationship status, entries to schedule and performance. | Open Schedule (CO-07). Open Performance (CO-09). End the relationship with confirmation. | COACH-02, COACH-06. REL-19. BR-REL-023, 027. | Only while the relationship is active. Access ends immediately afterwards. | KJ-02, KJ-08, KJ-09 | M1 | Documented |
| CO-04 | Join Requests | Coach | Process pending requests. | For each pending request: the Client's name and phone number. | Accept. Reject. | Join Requests. COACH-03. REL-14 to 17, 28. BR-REL-015 to 018. | Only requests sent with the Coach's own code. Acceptance is atomic and can fail if the Client is no longer eligible. | KJ-03 | M1 | Documented |
| CO-05 | Workout Templates | Coach | List the Coach's templates. | Template names and summaries. | Create a template. Open. Delete. | Templates. WORKOUT-01 to 03. BR-WORKOUT-001, 002. | Own templates only. The Owner cannot see templates (OWNER-09). | KJ-05 | M2 | Documented |
| CO-06 | Template Builder | Coach | Create or edit a template. | Weekly structure (days), exercises from the Public and own Private libraries, targets (sets, repetitions, target weights where applicable). | Add and order exercises. Set targets. Save. | Templates. WORKOUT-04, 05, 12. BR-WORKOUT-003 to 005. | Own templates only. Archived exercises cannot be chosen. | KJ-05 | M2 | Documented |
| CO-07 | Client Schedule | Coach | See and manage a Client's assigned schedule. | The active assigned schedule: weekly plan, date overrides, dates that are locked because sets were logged. | Open the Schedule Editor. Assign a template (M2). | Schedules, Templates. SCHEDULE-01 to 08, 15 to 18. WORKOUT-07, 08, 10, 11. BR-SCHEDULE-001 to 011. | Own active Clients only. One active assigned schedule at a time (SCHEDULE-15, Proposed). | KJ-06, KJ-07 | M1 (view and build), M2 (templates, overrides) | Documented |
| CO-08 | Schedule Editor | Coach | Edit a Client's schedule. | Weekly plan by weekday (the week starts on Saturday), date-specific overrides including rest days. | Edit the weekly plan (applies from the next day). Add or remove a date override. Save (the Client is notified, batched). | Schedules. SCHEDULE-03, 05, 18. BR-SCHEDULE-003 to 009. | Past dates and dates with logged sets cannot be changed (R3, R4). Whether today can be changed is open (OBD-09). | KJ-06, KJ-07 | M1 (weekly plan), M2 (overrides) | Documented |
| CO-09 | Client Performance and History | Coach | Monitor a Client's training, read-only. | Logged sets by date, per-exercise history, training days, previous performance, edited indicator (Should Have). | Browse. There are no edit actions. | Progress, Tracking. PROGRESS-02, 04, 06. TRACK-14, 18, 25, 27. BR-PROGRESS-006. BR-TRACK-015. | Own active Clients only. Read-only. Access ends with the relationship. | KJ-08 | M1 | Documented |

### 4.5 Client screens

| ID | Screen | Target role | Purpose | Main information displayed | Main actions | Related modules and requirements | Important access restrictions | Journeys | MS | Basis |
|---|---|---|---|---|---|---|---|---|---|---|
| CL-01 | Client Dashboard | Client Free, Client With Coach | State-aware home. | **Client Free:** today's personal workout if any, pending Join Request status if any, entry to Join a Coach. **Client With Coach:** today's assigned workout, relationship summary, and an empty state if no schedule is assigned yet. Full content is open (OPEN-15). | Open today's workout. Open the schedule. Join a Coach (Free). | CLIENT-01, 02. SCHEDULE-04, 17. BR-ROLE-006, 012. | A Client With Coach never sees personal schedule creation. A Client Free never sees Coach-only areas. | CJ-01 to CJ-08 | M1 | Documented. Content open. |
| CL-02 | Weekly Schedule | Client Free, Client With Coach | See the week's plan. | Weekly plan by weekday (the week starts on Saturday), rest-day overrides, today highlighted. | Open a day. **Client Free:** edit through the builder (CL-05). | SCHEDULE-01 to 04, 06, 11 to 13. BR-SCHEDULE-011 to 013. | Client With Coach: assigned schedule, read-only. Client Free: personal schedule. A frozen personal schedule is hidden while linked to a Coach (SCHEDULE-20). | CJ-03, CJ-05 | M1 (assigned), M2 (personal) | Documented |
| CL-03 | Daily Workout | Client Free, Client With Coach | See and start one day's workout. | The day's exercises with targets and whether each is logged. Rest-day state. | Open an exercise to log it (CL-04). Open exercise details (SH-07). Choose another date inside the logging window (today and the previous 7 days). | SCHEDULE-04. TRACK-06, 28. BR-TRACK-002, 012. | Own data only. | CJ-03, CJ-05, CJ-06 | M1 | Documented |
| CL-04 | Exercise Logging | Client Free, Client With Coach | Record sets for one exercise, one set at a time. | Exercise name and type, target sets, previous performance for the same exercise (Should Have), sets entered so far. | Enter set values by exercise type. Add or remove sets. Move to the next exercise. Edit a saved set. | TRACK-01 to 11, 20 to 24. BR-TRACK-001 to 011. | Own records only. A Coach cannot edit records (TRACK-27, Proposed). Fields follow the exercise type. | CJ-06 | M1 (Weight & Reps), M2 (other types) | Documented |
| CL-05 | Personal Schedule Builder | Client Free | Create and manage the personal schedule. | Exercises from the Public Library and targets (sets, repetitions, target weights where applicable). | Add exercises. Set targets. Save (the previous schedule is archived). | SCHEDULE-09 to 12. BR-SCHEDULE-012, 013. | **Client Free only.** Not available while With Coach. | CJ-03, CJ-04 | M2 | Documented. Schedule structure is open (IQ-02). |
| CL-06 | Join a Coach | Client Free | Enter a Coach Code and follow the request. | Code field, the Coach's name after validation, request status (Pending, Accepted, Rejected, Cancelled, Expired), limit messages. | Validate the code. Send the request. Cancel a pending request. | REL-03, 04, 08 to 13, 26, 27, 30. BR-REL-004 to 014. | **Client Free only** (REL-10). 3 requests per day, 7-day wait after a rejection. Invalid codes get one generic message (REL-04). | CJ-02 | M1 | Documented |
| CL-07 | My Coach | Client With Coach | See the relationship and end it. | Coach name, relationship status. | End the relationship (confirmation states the consequences). | REL-20, 22, 31. BR-REL-024, 026 to 029. | **Client With Coach only.** | CJ-08 | M1 | **Recommendation (R).** REL-20 needs an entry point but no requirement names this screen. |
| CL-08 | Workout History | Client Free, Client With Coach | Review past workouts by date. | Logged sets per date and exercise (name and type stored at logging time), Last Updated At on edited records. | Open a day. Edit a saved record. | TRACK-12, 13, 15 to 17, 19. PROGRESS-01, 05. | Own history. It stays after the relationship ends (TRACK-17). | CJ-07 | M1 | Documented |
| CL-09 | Progress | Client Free, Client With Coach | Basic progress. | Per-exercise history of past sessions, training days, previous performance. | Choose an exercise. Browse. | PROGRESS-01, 03, 06. BR-PROGRESS-001 to 004. | Own data. No personal records, volume, or advanced analytics in the MVP (BR-PROGRESS-004). What counts as a training day is open (BR-PROGRESS-002). | CJ-07 | M1 | Documented |

### 4.6 Screen counts

| Group | Screens | Documented | Recommendation |
|---|---|---|---|
| Shared (SH) | 8 | 8 | 0 |
| Owner (OW) | 7 | 7 | 0 |
| Coach (CO) | 9 | 9 | 0 |
| Client (CL) | 9 | 8 | 1 (CL-07) |
| **Total** | **33** | **32** | **1** |

By milestone: M1 holds the core (authentication, Owner and Coach administration, Join Requests, assigned schedules, logging, history, progress). M2 adds the Public Library, templates, personal schedules, overrides, Owner user management, deactivation and deletion flows, and the Audit Log. M3 adds direct video upload, search, and filtering.

---
