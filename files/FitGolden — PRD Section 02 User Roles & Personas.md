# FitGolden — PRD Section 02: User Roles & Personas

**Version:** 1.1 (revises 1.0) · **Status:** Draft · **Date:** November 2026 · **Parent Document:** FitGolden — Product Requirements Document

*Status markers: (Confirmed) approved decision. (Proposed) suggested in review and applied here, pending final confirmation. (Open) unresolved.*

---

## Change Log (v1.0 → v1.1)

| # | Section | Change | Status |
| --- | --- | --- | --- |
| 1 | 2.2.1, 2.5, 2.6 | Owner sees client account data only, never workout data; administrative actions are logged in the Audit Log | Confirmed |
| 2 | 2.3.1 | Removed the contradictory 'end any active relationship' feature from Client Free | Proposed |
| 3 | 2.2.2, 2.2.3, 2.5 | Account deletion is direct with confirmation (no request step); Coach gets own-account settings and deletion | Proposed (aligns with the confirmed rule that users delete their own accounts) |
| 4 | 2.2.2 | Coach cannot edit client performance records ('by default' removed) | Proposed |
| 5 | 2.2.1 | Removed 'Activate' (no activation state exists) | Proposed |
| 6 | 2.3.2, 2.4 | Removed the communication goal; there is no communication feature in the MVP | Proposed |
| 7 | 2.1, 2.3.1, 2.5, 2.6 | Added Visitor, pending Join Request indicator, and new access principles | Proposed |
| 8 | 2.4 | Added context-of-use assumptions to personas | Proposed |
| 9 | 2.8 | Open questions reorganized and extended | Open |

---

# 02. User Roles & Personas

## 2.1 Overview

FitGolden supports three primary account roles:

1. Owner
2. Coach
3. Client

Each role has different responsibilities, permissions, and access levels within the platform.

The Client role has two operational states:

- Client Free
- Client With Coach

These are not separate account roles. They represent two different usage states of the same Client account.

In addition, the system recognizes the **Visitor (Proposed)**: an unauthenticated user who can only register as a Client and log in. The Visitor is not an account role and has no access to any platform content, including the Public Exercise Library.

The system must enforce role-based access control and relationship-based permissions to ensure that users can only access the data and operations they are authorized to use.

## 2.2 Role Definitions

### 2.2.1 Owner

**Role Description**

The Owner is the platform owner and primary administrator of FitGolden.

The Owner is responsible for managing the platform's users, coaches, public exercise content, and overall administrative operations.

The Owner does not represent a gym or fitness center and does not manage coaches as employees.

**Primary Goals**

- Maintain control over the platform.
- Manage coach and client accounts.
- Maintain the quality and organization of the Public Exercise Library.
- Monitor the platform's users and administrative activities.
- Manage Coach Codes and coach-client relationships when necessary.

**Responsibilities**

1. Create coach accounts.
2. View client account information and manage client accounts.
3. Deactivate, reactivate, and delete accounts.
4. Generate and manage unique Coach Codes.
5. Manage the Public Exercise Library.
6. View Coach Private Libraries in read-only mode.
7. Administratively terminate coach-client relationships.
8. Review administrative actions in the Audit Log (Should Have).

**Permissions**

| Feature | Permission |
| --- | --- |
| View Owner Dashboard | Full Access |
| Manage Coach Accounts | Full Access |
| View Client Account Information | Allowed: name, phone number, account status, client state, linked coach, registration date (Confirmed) |
| Manage Client Accounts (deactivate, reactivate, delete) | Allowed |
| View Client Workout Data (schedules, performance logs, weights, progress) | Not Allowed (Confirmed) |
| Manage Coach Codes | Full Access |
| Manage Public Exercise Library | Create / Read / Update / Delete |
| View Coach Private Libraries | Read Only |
| Edit Coach Private Libraries | Not Allowed |
| Deactivate / Reactivate Accounts | Allowed (client deactivation behavior: Open) |
| Delete Accounts | Allowed (see restriction on the Owner account) |
| End Coach-Client Relationships | Allowed |
| View Audit Log | Allowed (Should Have) |

**Restrictions**

- The Owner cannot modify exercises inside a Coach Private Library.
- The Owner cannot view client workout data. Administrative access is limited to account data.
- The Owner does not automatically become part of a coach-client relationship.
- The Owner's administrative access must not be confused with a coach's access to client workout data.
- Client accounts are created through self-registration; the Owner does not create client accounts in the MVP (Proposed).
- The Owner account cannot be deleted through the application in the MVP (Proposed).

**Policy note (Proposed):** The restriction on workout data is enforced in the application. Because the platform operator has technical access to the database, the same commitment must be stated in the privacy policy.

---

### 2.2.2 Coach

**Role Description**

A Coach is an independent fitness trainer who uses FitGolden to manage their own coaching activities.

Each Coach has a dedicated private workspace and manages their own exercise library, workout templates, clients, and assigned workout schedules.

Coaches operate independently and are not restricted to a particular gym or geographical location.

**Primary Goals**

- Organize coaching activities in one place.
- Manage clients efficiently.
- Build and reuse workout programs.
- Maintain a personal exercise library.
- Assign personalized workout schedules.
- Monitor client performance and training progress.

**Responsibilities**

1. Access and manage their private workspace.
2. Manage their own Private Exercise Library.
3. Add, edit, and delete private exercises.
4. Create and manage Workout Templates.
5. View their own clients.
6. View and process pending Join Requests.
7. Accept or reject Join Requests.
8. Assign workout schedules to clients.
9. Customize assigned workout schedules.
10. Monitor client workout performance and progress while the relationship is active.
11. End a client relationship directly.
12. Manage their own account settings, including the password, and delete their own account with confirmation (Proposed).

**Permissions**

| Feature | Permission |
| --- | --- |
| View Coach Dashboard | Full Access |
| Manage Own Private Exercise Library | Create / Read / Update / Delete |
| View Public Exercise Library | Allowed |
| Use Public Library Exercises in Own Templates | Open (see 2.8) |
| Manage Workout Templates | Create / Read / Update / Delete |
| View Own Clients | Allowed |
| View Pending Join Requests | Allowed |
| Accept / Reject Join Requests | Allowed |
| Assign Client Workout Schedules | Allowed |
| Edit Assigned Client Schedules | Allowed |
| View Client Workout Performance | While Relationship Is Active |
| View Client Progress and History | While Relationship Is Active |
| Edit Client Performance Records | Not Allowed (Proposed) |
| Manage Own Account Settings | Allowed (Proposed) |
| Delete Own Account | Allowed, with confirmation (Proposed) |
| Manage Another Coach's Clients | Not Allowed |
| Access Another Coach's Private Library | Not Allowed |
| Manage Coach Accounts | Not Allowed |

**Restrictions**

- A Coach cannot create their own account through public registration.
- Coach accounts are created by the Owner.
- A Coach can only manage their own workspace and clients.
- A Coach cannot access another Coach's private data.
- A Coach cannot access a client's data after the relationship ends.
- A Coach cannot change their assigned Coach Code.
- A Coach cannot modify the Public Exercise Library.
- A Coach cannot access or manage clients who are not linked to them.
- A Coach cannot edit a client's performance records; the client is the only author of their own records (Proposed).

---

### 2.2.3 Client

**Role Description**

A Client is a person who uses FitGolden to organize and track their fitness activities.

Clients can use the platform independently or connect with an independent Coach.

The Client account supports two operational states:

- Client Free
- Client With Coach

A Client can only have one active Coach relationship at a time.

**Primary Goals**

- Access exercise information and media.
- Organize personal workout schedules.
- Follow workout programs assigned by a Coach.
- Record actual workout performance.
- Track training history and progress.
- Maintain access to personal training records.

**Responsibilities**

1. Manage their own account.
2. Browse the Public Exercise Library.
3. View exercise descriptions, images, and videos.
4. Create personal workout schedules when in Client Free state.
5. Follow assigned schedules when linked to a Coach.
6. Record actual workout performance set by set.
7. View workout history and progress.
8. Edit saved performance records to correct mistakes.
9. Submit Join Requests to Coaches.
10. End an active Coach relationship directly.
11. Delete their own account with confirmation (Proposed wording; replaces 'request or perform account deletion').

The Client's available features depend on their current relationship state.

---

## 2.3 Client States

### 2.3.1 Client Free

**Description**

A Client Free is a Client who does not currently have an active Coach relationship.

This state allows the user to use FitGolden independently without depending on a Coach.

**Pending Join Request indicator (Proposed):** A Client Free may have at most one pending Join Request. It is an indicator on the Client Free state, not a separate state, and it changes what the dashboard shows. Whether the client can cancel a pending request, and whether it expires, is Open (see 2.8).

**Goals**

- Build a personal workout routine.
- Explore exercises independently.
- Track personal workout performance.
- Maintain a personal training history.

**Available Features**

1. Access the Client Dashboard.
2. Browse the Public Exercise Library.
3. View exercise images and videos.
4. Create personal Workout Schedules.
5. Select exercises from the Public Exercise Library.
6. Define target Sets, Reps, and Weights.
7. Record actual workout performance.
8. Edit saved workout performance records.
9. View workout history and progress.
10. Enter a Coach Code and submit a Join Request.
11. View the status of a pending Join Request.
12. Manage personal account settings and delete the account with confirmation.

**Restrictions**

- Cannot create or manage a Coach Private Library.
- Cannot access Coach workspaces.
- Cannot access another Client's data.
- Cannot assign workout schedules to other users.

---

### 2.3.2 Client With Coach

**Description**

A Client With Coach is a Client who has an active relationship with exactly one Coach.

The Coach is responsible for creating and managing the Client's assigned workout schedule.

**Goals**

- Follow a personalized workout program.
- Understand the assigned exercises.
- Record actual performance accurately.
- Monitor personal training history and progress.
- Make training results visible to the Coach through recorded performance.

**Available Features**

1. Access the Client Dashboard.
2. View the assigned workout schedule.
3. View exercise descriptions, images, and videos.
4. Record actual performance for each set.
5. Edit saved performance records to correct mistakes.
6. View personal workout history.
7. View training progress.
8. View training days and assigned workout sessions.
9. Receive in-app notifications.
10. End the Coach relationship directly.
11. Manage personal account settings and delete the account with confirmation.

**Restrictions**

- Cannot create an independent personal Workout Schedule while linked to a Coach.
- Cannot modify the Coach's assigned schedule.
- Cannot access the Coach's private workspace.
- Cannot access another Client's information.
- Cannot submit another Join Request while an active Coach relationship exists.

**Relationship Dependency**

The Client's access to Coach-related features depends on the active Coach-Client relationship.

If the relationship ends:

- The Client returns to Client Free.
- The Client retains their personal workout history and performance records.
- The former Coach immediately loses access to the Client's data.
- The Client can create a personal workout schedule again.

---

## 2.4 User Personas

The following personas represent the primary usage patterns FitGolden is designed to support.

They are functional personas based on the product requirements, not validated demographic profiles. Their assumptions, including the contexts of use below, should be reviewed during the pilot with real users.

### Persona 01 — Platform Owner

**Role:** Owner

**Profile**

The platform administrator responsible for operating FitGolden and maintaining its users and shared content.

**Goals**

- Manage the platform without depending on developers for routine administrative operations.
- Create and control Coach accounts.
- Maintain the Public Exercise Library.
- Ensure that users have appropriate access.
- Handle administrative account and relationship issues.

**Needs**

- A clear administrative dashboard.
- User and Coach management tools.
- Coach Code management.
- Public Exercise Library management.
- Visibility into account statuses, limited to account data.
- Administrative controls for account deactivation and deletion.

**Context of Use (Assumption to Validate):** Mostly a computer, in short administrative sessions.

**Typical Scenario**

The Owner creates a new Coach account, assigns an initial password, generates a unique Coach Code, and provides the login credentials to the Coach.

Later, the Owner adds new exercises to the Public Exercise Library and may deactivate a Coach account if necessary.

---

### Persona 02 — Independent Fitness Coach

**Role:** Coach

**Profile**

A fitness trainer who works independently and manages their own clients.

The Coach may work with clients from different locations and does not need to belong to a specific gym.

**Goals**

- Organize all clients in one workspace.
- Create reusable workout programs.
- Maintain a personal exercise collection.
- Assign customized workout schedules.
- Monitor client performance without relying on manual spreadsheets or scattered messages.

**Needs**

- A dedicated Coach Dashboard.
- Private Exercise Library management.
- Workout Template creation.
- Client list and client details.
- Join Request management.
- Workout schedule assignment and customization.
- Client performance and progress views.

**Context of Use (Assumption to Validate):** Both phone and computer; schedule building is likely done on a larger screen.

**Typical Scenario**

A Coach receives a Join Request from a new Client.

After accepting the request, the Coach opens the Client's profile, creates or selects a Workout Template, assigns it to the Client, and monitors recorded workout performance over time.

---

### Persona 03 — Independent Trainee

**Role:** Client Free

**Profile**

A person who wants to organize personal training activities without currently working with a Coach.

**Goals**

- Find and understand exercises.
- Build a personal workout routine.
- Record actual training performance.
- Review previous workout sessions.
- Monitor personal progress.

**Needs**

- A simple Client Dashboard.
- Access to the Public Exercise Library.
- Clear exercise descriptions and media.
- Personal Workout Schedule creation.
- Simple set-by-set workout logging.
- Workout history and progress views.

**Context of Use (Assumption to Validate):** Mainly a phone, often during training at the gym, with a connection that may be unstable. This favors very quick set entry.

**Typical Scenario**

A Client registers on FitGolden and starts as Client Free.

The Client browses the Public Exercise Library, creates a personal weekly workout schedule, and records actual weight and repetitions during each training session.

---

### Persona 04 — Coach-Connected Trainee

**Role:** Client With Coach

**Profile**

A person who works with an independent Coach and uses FitGolden to follow an assigned training program and record workout results.

**Goals**

- Follow the Coach's assigned workout plan.
- Understand how each exercise should be performed.
- Record actual performance accurately.
- Review previous results.
- Track training progress over time.

**Needs**

- A simple view of the assigned workout schedule.
- Clear exercise information and media.
- Easy set-by-set performance logging.
- Access to workout history.
- Clear indication of training days and completed sessions.
- Notifications when the Coach updates the workout schedule.

**Context of Use (Assumption to Validate):** Same as Persona 03: a phone at the gym, possibly with an unstable connection.

**Typical Scenario**

A Client enters a Coach Code and submits a Join Request.

After the Coach accepts the request, the Client receives access to the assigned workout schedule and starts recording actual performance for each exercise.

---

## 2.5 Role and Permission Summary

The following table provides a high-level overview of access permissions.

| Capability | Visitor | Owner | Coach | Client Free | Client With Coach |
| --- | --- | --- | --- | --- | --- |
| Register as Client | Yes | N/A | N/A | N/A | N/A |
| Log In | Yes | Yes | Yes | Yes | Yes |
| Access Own Dashboard | No | Yes | Yes | Yes | Yes |
| Manage Coach Accounts | No | Yes | No | No | No |
| Manage Client Accounts | No | Yes | No | No | No |
| View Client Account Information | No | Yes (account data only) | Own active clients (fields: Open) | Own data | Own data |
| Manage Public Exercise Library | No | Full | Read | Read | Read |
| Manage Private Exercise Library | No | View Only | Own Library | No | No |
| Create Workout Templates | No | No | Yes | No | No |
| Create Personal Schedule | No | No | No | Yes | No |
| Assign Client Schedule | No | No | Own Clients | No | No |
| View Client Workout Data | No | No | Own Active Clients | Own Data | Own Data |
| Record Workout Performance | No | No | No | Yes | Yes |
| Submit Join Request | No | No | No | Yes | No |
| Manage Join Requests | No | No | Own Requests | No | No |
| End Coach-Client Relationship | No | Admin Control | Own Clients | N/A | Own Relationship |
| Delete Own Account | No | No (see 2.2.1) | Yes, with confirmation | Yes, with confirmation | Yes, with confirmation |

**Important:** This table represents the intended high-level permissions. Exact data access and administrative exceptions will be specified in the Functional Requirements and Authorization sections.

---

## 2.6 Core Access Control Principles

The following principles must be enforced throughout the application:

1. **Role-Based Access:** Every account must have an assigned role: Owner, Coach, or Client.
2. **Client State-Based Access:** Client features depend on whether the account is Client Free or Client With Coach.
3. **Coach Data Isolation:** A Coach can only access their own private workspace, library, templates, and active clients.
4. **Client Data Ownership:** Clients retain access to their own workout history and personal performance records.
5. **Relationship-Based Authorization:** A Coach can access a Client's coaching-related data only while an active relationship exists.
6. **Immediate Access Revocation:** When a Coach-Client relationship ends, the former Coach must immediately lose access to the Client's protected data.
7. **Public Content Access:** The Public Exercise Library is shared and accessible to all authenticated user roles according to their permissions.
8. **Server-Side Enforcement:** Permissions must be validated by the Laravel backend. Hiding frontend pages or buttons is not sufficient authorization.
9. **No Cross-Coach Access:** Coaches must never access another Coach's private data or clients.
10. **Owner Least Privilege (Confirmed):** The Owner can access client account data only, never workout data. Administrative actions are logged in the Audit Log (Should Have).
11. **Immediate Effect on Active Sessions (Proposed):** Deactivation, deletion, and relationship termination take effect on every request, including for users who are already logged in. Authorization is checked per request, not only at login.
12. **Server-Controlled Client State (Proposed):** A client cannot set their own state. The state changes only through relationship events: acceptance and termination.
13. **Atomic Single Relationship (Proposed):** The rule of one active coach per client must hold even under concurrent requests, and is enforced by the backend.
14. **Visitor Boundary (Proposed):** An unauthenticated Visitor can only register and log in.

---

## 2.7 User Experience Considerations

The interface should reflect the different goals and responsibilities of each persona.

### Owner Experience

- Administrative interface focused on management and control.
- Clear user status and account actions, limited to account data.
- Easy access to Coach Code and Public Exercise Library management.

### Coach Experience

- Workspace focused on clients and training management.
- Quick access to pending Join Requests.
- Easy exercise and workout template management.
- Clear overview of client training activity.

### Client Free Experience

- Simple interface focused on exercise discovery and personal workout creation.
- Easy access to the Public Exercise Library.
- Straightforward workout logging.
- Clear display of a pending Join Request when one exists.

### Client With Coach Experience

- Workout-first interface.
- Clear display of assigned training days.
- Minimal steps to record workout performance.
- Easy access to exercise media and training history.

### General UI Requirements

- Arabic-only interface in the MVP.
- Right-to-left (RTL) layout.
- Mobile-first responsive design.
- Consistent navigation and terminology.
- Clear distinction between Client Free and Client With Coach states.

---

## 2.8 Open Questions and Dependencies

The following details remain unresolved and must be addressed in the relevant PRD sections. They must not be assumed during UI/UX or implementation without an approved product decision.

1. Account recovery without OTP or mandatory email.
2. Whether the Coach must change the initial password on first login.
3. Whether a Coach can use Public Library exercises in templates: directly, by copying into the private library, or not at all.
4. Whether a client can cancel a pending Join Request, and whether pending requests expire.
5. Which client details a Coach sees before accepting a Join Request (name, phone number).
6. What happens to a Client Free personal schedule when the Client joins a Coach, and who keeps the Coach-assigned schedule after the relationship ends.
7. How the first Owner account is created, whether there is more than one Owner, and protection of the only Owner account.
8. Whether the Owner can see Coach templates and assigned schedules (only Private Libraries are confirmed).
9. What deactivation means for a client account.
10. The exact account settings available to each role.
11. The exact dashboard metrics and information displayed to each persona.
12. The exact behavior of Coach Code regeneration and deactivation, and Join Request limits.

**Closed in v1.1:**

- Owner access to client workout data: not allowed; account data only.
- Coach editing of client performance records: not allowed.

---

**End of Section 02 — User Roles & Personas**
