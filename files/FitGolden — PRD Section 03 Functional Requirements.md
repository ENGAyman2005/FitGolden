# FitGolden — PRD Section 03: Functional Requirements

**Version:** 1.1 (revises 1.0) · **Status:** Draft · **Date:** November 2026 · **Parent Document:** FitGolden — Product Requirements Document

*Legend. Status: **Base** = carried from v1.0. **Revised** = changed in v1.1. **New** = added in v1.1 (Proposed). **Confirmed** = decision confirmed in review. **Open** = unresolved (see 3.15). Milestones M1, M2, M3 are a Proposed build order for a single part-time developer, to be finalized in the MVP cut. Every item stays in the MVP.*

---

## Change Log (v1.0 → v1.1)

| # | Change | Status |
| --- | --- | --- |
| 1 | Exercise lifecycle: deleting a public or private exercise archives it. It stays in existing templates, schedules, and history; edits apply live; it is physically removed only when unreferenced or when the owning account is deleted | Confirmed |
| 2 | Minimal history snapshot: the exercise name and type are stored with every logged exercise | Confirmed |
| 3 | Synced with Section 02 v1.1: Owner sees client account data only (OWNER-07); coaches cannot edit client performance records (TRACK-27); account deletion is direct with confirmation, and confirmation is now Must Have; Audit Log, Visitor, and session rules added | Confirmed (Owner data) / Proposed (rest) |
| 4 | Priority and milestone are set per requirement instead of per section | Proposed |
| 5 | Join Requests: Cancelled and Expired statuses, client cancellation, atomic acceptance, handling when a coach or client is deactivated or deleted | Proposed |
| 6 | Notifications: read/unread is Must Have; events added for client-ended, Owner-ended, coach deactivated or deleted, and client deleted | Proposed |
| 7 | Auth: phone and Arabic-digit normalization, password policy, session invalidation on password change, one phone = one account | Proposed |
| 8 | Media: protected access to private files, safe external links, server-side upload validation, storage quota | Proposed |
| 9 | Schedules: one active assigned schedule per client, template as weekly structure, empty state, notification batching, proposed override rules, time zone | Proposed |
| 10 | Tracking: autosave per set, add or remove sets, units, validation, edited indicator, previous performance | Proposed |
| 11 | Accounts: client deactivation (Should Have) and deletion edge cases | Proposed |
| 12 | Open decisions list updated (3.15) | Open |

---

# 03. Functional Requirements

## 3.1 Introduction

This section defines what FitGolden must do, how users interact with its features, and what each role may or may not do. Requirements are organized by functional module. Each requirement has a unique ID, a description, a priority, a milestone, and a status.

**Priority**

| Priority | Meaning |
| --- | --- |
| Must | Essential for the initial MVP release. |
| Should | Important, but may be implemented after the core functionality. |
| Could | Optional; may be considered for a future release. |

**Milestones (Proposed, provisional)**

| Milestone | Scope |
| --- | --- |
| M1 | Coach-led core flow: auth, Owner-created coaches, Coach Codes, Join Requests, relationship lifecycle, private library with images and external video links, weekly schedules built directly by the coach, set-by-set tracking, history and editing, core notifications, basic security. |
| M2 | Public library, Client Free personal schedules, templates, date-specific overrides, Owner management features, deletion and deactivation flows, additional notifications, Audit Log. |
| M3 | Direct video upload, search and filtering, polish. |

---

# 3.2 Authentication and Account Management

## 3.2.1 Client Registration

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| AUTH-01 | Visitors can create Client accounts without an invitation; registration is public. | Must | M1 | Base |
| AUTH-02 | The registration form requires Full Name, Phone Number, and Password. | Must | M1 | Base |
| AUTH-03 | A phone number is unique across all accounts and roles. Duplicate registrations are rejected. The format is validated per the phone policy (OPEN-02). | Must | M1 | Revised |
| AUTH-04 | Every new Client starts as Client Free and is never linked to a Coach automatically. | Must | M1 | Base |
| AUTH-05 | A Coach Code is not part of registration; it is entered later through a Join Request. | Must | M1 | Base |
| AUTH-06 | The MVP requires no SMS or email OTP or verification for registration, for Free features, or for submitting a Join Request. | Must | M1 | Base |
| AUTH-19 | Phone numbers are normalized to one canonical format before validation, uniqueness checks, and login (local 01x and +20 forms are the same number). Arabic-Indic digits are converted to standard digits. | Must | M1 | New |
| AUTH-23 | One phone number belongs to one account. A Client cannot be converted into a Coach in the MVP: the Owner must use another phone number, or the Client must first delete their account and lose their history. | Must | M1 | New |

## 3.2.2 Coach Account Creation

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| AUTH-07 | Coaches cannot register themselves. Only the Owner creates Coach accounts. | Must | M1 | Base |
| AUTH-08 | When creating a Coach account the Owner provides Coach Name, Phone Number, and Initial Password. | Must | M1 | Base |
| AUTH-09 | Coach phone numbers are unique across all accounts; duplicates are rejected. | Must | M1 | Base |
| AUTH-10 | The Coach logs in with the phone number and initial password assigned by the Owner, who provides the credentials to the Coach. | Must | M1 | Base |
| AUTH-11 | Forcing a password change on the Coach's first login is not yet decided (OPEN-03). | Should | M1 | Open |

## 3.2.3 Login and Logout

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| AUTH-12 | All users log in with phone number and password, and the system identifies their role. | Must | M1 | Base |
| AUTH-13 | After login: Owner goes to the Owner Dashboard, Coach to the Coach Dashboard, Client to the Client Dashboard. | Must | M1 | Base |
| AUTH-14 | Users can log out; the active session or token is invalidated. | Must | M1 | Base |
| AUTH-15 | Invalid logins are rejected with a generic message that does not reveal whether a phone number is registered. Registration necessarily reveals duplicates; this accepted risk is mitigated by CAPTCHA and rate limiting (SEC-01, SEC-03). | Must | M1 | Revised |

## 3.2.4 Password Management and Account Recovery

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| AUTH-16 | Authenticated users can change their password after providing the current password. | Must | M1 | Base |
| AUTH-17 | Users who forget their password need a recovery process. The mechanism without mandatory OTP or email is not decided (OPEN-01). | Must | M1 | Open |
| AUTH-18 | Passwords are never stored in plain text; secure password hashing is used. | Must | M1 | Base |
| AUTH-21 | A password policy applies: a minimum length and rejection of very common passwords (exact values set in security design). | Must | M1 | New |
| AUTH-22 | Changing the password invalidates the user's other active sessions and tokens. | Must | M1 | New |

---

# 3.3 Role-Based Access and User Workspaces

## 3.3.1 General Access Control

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| ROLE-01 | Every account has exactly one role: Owner, Coach, or Client. | Must | M1 | Base |
| ROLE-02 | A Client account has one state: Client Free or Client With Coach. States are not roles. | Must | M1 | Base |
| ROLE-03 | Each role has a separate dashboard and workspace. | Must | M1 | Base |
| ROLE-04 | The Client Dashboard shows features according to the Client's state. | Must | M1 | Base |
| ROLE-05 | All protected actions are authorized by the Laravel backend. Hiding frontend pages or buttons is not security, and unauthorized API requests are rejected. | Must | M1 | Base |
| ROLE-06 | An unauthenticated Visitor can only register and log in. | Must | M1 | New |
| ROLE-07 | Deactivation, deletion, and relationship termination take effect on every request, including for users who are already logged in. | Must | M1 | New |
| ROLE-08 | Client state is controlled by the server and changes only through relationship events. | Must | M1 | New |
| ROLE-09 | The one-active-coach rule holds under concurrent requests and is enforced by the backend. | Must | M1 | New |

## 3.3.2 Owner Dashboard

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| OWNER-01 | A dedicated administrative dashboard for the Owner. | Must | M1 | Base |
| OWNER-02 | Access to user management for Coaches and Clients. | Must | M2 | Base |
| OWNER-03 | Access to Coach account management and Coach Code management. | Must | M1 | Base |
| OWNER-04 | Access to Public Exercise Library management. | Must | M2 | Base |
| OWNER-05 | View Coach Private Libraries in read-only mode. | Must | M2 | Base |
| OWNER-06 | The Owner cannot add, modify, or delete exercises inside a Coach Private Library. | Must | M2 | Base |
| OWNER-07 | The Owner can view client account data only: name, phone number, account status, client state, linked coach, registration date. The Owner never sees workout data. | Must | M2 | Confirmed |

## 3.3.3 Coach Dashboard

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| COACH-01 | An independent workspace for each Coach. | Must | M1 | Base |
| COACH-02 | View and manage their own active Clients. | Must | M1 | Base |
| COACH-03 | View and process pending Join Requests. | Must | M1 | Base |
| COACH-04 | Manage their own Private Library and browse the Public Library (public browsing arrives in M2). | Must | M1–M2 | Base |
| COACH-05 | Create Workout Templates (M2) and manage assigned Client schedules (M1). | Must | M1–M2 | Base |
| COACH-06 | View workout performance and progress of their own Clients while the relationship is active. | Must | M1 | Base |
| COACH-07 | A Coach cannot access another Coach's workspace, private exercises, templates, or Clients. | Must | M1 | Base |

## 3.3.4 Client Dashboard

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| CLIENT-01 | A dedicated dashboard for every Client. | Must | M1 | Base |
| CLIENT-02 | The dashboard changes according to whether the Client is Free or With Coach, and shows a pending Join Request when one exists. | Must | M1 | Revised |
| CLIENT-03 | The Client can access their own profile and workout records. | Must | M1 | Base |
| CLIENT-04 | A Client cannot access another Client's information, schedules, or performance records. | Must | M1 | Base |

---

# 3.4 Coach Codes and Coach-Client Relationships

## 3.4.1 Coach Code Management

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| REL-01 | A unique Coach Code is generated for every Coach and managed by the Owner. | Must | M1 | Base |
| REL-02 | A Coach Code stays fixed during normal operation; Coaches cannot change their own codes. | Must | M1 | Base |
| REL-03 | When a Client enters a code, the system validates that the code exists, its Coach account exists, the Coach is active, and the code is currently usable. | Must | M1 | Base |
| REL-04 | Invalid or inactive codes are rejected without creating a Join Request. The response is one generic message that does not reveal whether the code exists or the Coach is inactive. | Must | M1 | Revised |
| REL-05 | When a Coach account is permanently deleted, its code is revoked and no longer usable. | Must | M2 | Base |
| REL-06 | While a Coach is deactivated, the code stays associated with the account but is unusable until reactivation. | Must | M2 | Base |
| REL-07 | The Owner has administrative control over Coach Codes. Regeneration, disabling, reactivation, and usage limits are not decided (OPEN-12). | Should | M2 | Open |

## 3.4.2 Join Request Creation

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| REL-08 | A Client Free can enter a Coach Code and submit a Join Request tied to the Client and the target Coach. | Must | M1 | Base |
| REL-09 | A Client has at most one pending Join Request; further requests are rejected while one is pending. | Must | M1 | Base |
| REL-10 | A Client with an active Coach relationship cannot submit a Join Request. | Must | M1 | Base |
| REL-11 | A Join Request has one status: Pending, Accepted, Rejected, Cancelled, or Expired. | Must | M1 | Revised |
| REL-12 | After successful validation the system creates a pending Join Request and notifies the Coach. | Must | M1 | Base |
| REL-13 | Abuse prevention applies to Join Request creation, including request limits and rate limiting. | Must | M1 | Base |
| REL-26 | The Client can cancel their own pending Join Request, which then allows a new request. | Must | M1 | New |
| REL-27 | Pending Join Requests expire after a period (the period is OPEN-16). | Should | M2 | New |

## 3.4.3 Join Request Processing

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| REL-14 | The Coach can view pending Join Requests submitted with their code. | Must | M1 | Base |
| REL-15 | On acceptance: the request becomes Accepted, an active relationship is created, the Client becomes Client With Coach, and the Client is notified in-app. | Must | M1 | Base |
| REL-16 | On rejection: the request becomes Rejected, no relationship is created, the Client stays Client Free, and the Client is notified in-app. | Must | M1 | Base |
| REL-17 | A Coach can only accept or reject Join Requests directed to their own code. | Must | M1 | Base |
| REL-28 | Acceptance is atomic: in one transaction the backend verifies the request is still Pending, the Coach is active, and the Client still exists and is still Client Free. Repeated submissions have no extra effect. | Must | M1 | New |
| REL-29 | When a Coach is deactivated or deleted, their pending Join Requests are closed and the Clients are notified. When a Client is deleted, their pending request is removed. | Must | M2 | New |

## 3.4.4 Relationship Lifecycle

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| REL-18 | A Client is linked to no more than one Coach at a time. | Must | M1 | Base |
| REL-19 | A Coach can end an active relationship with one of their Clients without the Client's approval. | Must | M1 | Base |
| REL-20 | A Client With Coach can end the relationship without the Coach's approval. | Must | M1 | Base |
| REL-21 | The Owner can administratively terminate any active relationship. | Must | M2 | Base |
| REL-22 | After termination the Client returns to Client Free, keeps their workout history, and can create a personal schedule again. | Must | M1 | Base |
| REL-23 | When a relationship ends, the former Coach immediately loses access to the Client's protected data, schedules, performance records, weights, and progress. | Must | M1 | Base |
| REL-24 | When the Coach ends a relationship, the Client is notified in-app. | Must | M1 | Base |
| REL-25 | The system keeps the status of each relationship to decide whether access is active or terminated. | Must | M1 | Base |

---

# 3.5 Exercise Library Management

FitGolden has two libraries, separate in ownership and management permissions: the Public Exercise Library and each Coach's Private Exercise Library.

## 3.5.1 Public Exercise Library

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| LIB-01 | One shared Public Exercise Library exists. | Must | M2 | Base |
| LIB-02 | Only the Owner can add, view, edit, and delete (archive, see LIB-11) public exercises. | Must | M2 | Revised |
| LIB-03 | All Clients can browse and view public exercises. | Must | M2 | Base |
| LIB-04 | Coaches can browse and view public exercises. | Must | M2 | Base |
| LIB-05 | An exercise stores name, description, media, and exercise type. Further attributes are defined in detailed design. | Must | M1 | Base |

## 3.5.2 Coach Private Exercise Library

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| LIB-06 | Every Coach has a separate Private Exercise Library. | Must | M1 | Base |
| LIB-07 | A Coach can add, view, edit, and delete (archive, see LIB-11) their own exercises. | Must | M1 | Revised |
| LIB-08 | A Coach cannot view or manage another Coach's private library. | Must | M1 | Base |
| LIB-09 | The Owner can view Coach Private Libraries without modifying them. | Must | M2 | Base |
| LIB-10 | The system distinguishes public exercises from coach-owned private exercises. | Must | M1 | Base |

## 3.5.3 Exercise Lifecycle

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| LIB-11 | Deleting an exercise (public or private) archives it: it disappears from library lists and from selection for new use, but stays in existing templates, assigned schedules, and history. | Must | M1 | Confirmed |
| LIB-12 | Edits to an exercise's name, description, or media apply live everywhere the exercise is used. | Must | M1 | Confirmed |
| LIB-13 | An archived exercise is physically removed only when nothing references it, or when its owning account is permanently deleted. History stays readable through the snapshot in TRACK-19. | Must | M2 | Confirmed |

## 3.5.4 Exercise Media

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| MEDIA-01 | Exercises support images. | Must | M1 | Base |
| MEDIA-02 | Exercises support videos. In M1 through external links, in M3 also through direct upload. | Must | M1–M3 | Revised |
| MEDIA-03 | Authorized users upload images and videos directly: the Owner to the Public Library, each Coach to their own Private Library. Direct image upload arrives in M1 and direct video upload in M3. Direct video upload remains part of the MVP and is not excluded. | Must | M1–M3 | Revised |
| MEDIA-04 | External image and video links are supported. Only https links are accepted, and they are validated and displayed safely, with no arbitrary embedding of untrusted content. | Must | M1 | Revised |
| MEDIA-05 | Clients and Coaches can view available exercise media when viewing exercises or schedules. | Must | M1 | Base |
| MEDIA-06 | Exercise media follows the ownership and access permissions of its exercise. | Must | M1 | Base |
| MEDIA-07 | Uploaded media is stored so authorized users can retrieve it later. Storage provider, limits, video processing, and delivery are technical decisions (OPEN-11). | Must | M1 | Base |
| MEDIA-08 | Files of a private exercise are served only to authorized users: the owning Coach, the Owner (read-only), and Clients with an active relationship whose assigned schedule includes the exercise. File URLs must not be public or guessable. | Must | M1 | New |
| MEDIA-09 | Uploads are validated on the server for file type and size. | Must | M1 | New |
| MEDIA-10 | A storage quota applies per Coach (value to be set), because the platform has no revenue. | Should | M3 | New |

---

# 3.6 Workout Templates

## 3.6.1 Template Management

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| WORKOUT-01 | A Coach can create reusable Workout Templates. | Must | M2 | Base |
| WORKOUT-02 | Each template belongs to the Coach who created it. | Must | M2 | Base |
| WORKOUT-03 | A Coach can create, view, edit, and delete their own templates. | Must | M2 | Base |
| WORKOUT-04 | A Coach selects template exercises directly from the Public Library and their own Private Library. | Must | M2 | Confirmed |
| WORKOUT-05 | A Coach defines the workout structure and targets: sets, repetitions, and target weights where applicable. | Must | M2 | Base |
| WORKOUT-06 | A Coach cannot access or manage another Coach's templates. | Must | M2 | Base |
| WORKOUT-12 | A template defines a weekly structure: days and, for each day, exercises with targets. | Must | M2 | New |

## 3.6.2 Assigning Templates to Clients

| ID | Requirement | Pri | MS | Status |
| --- | --- | --- | --- | --- |
| WORKOUT-07 | A Coach can assign a template to one of their active Clients. | Must | M2 | Base |
| WORKOUT-08 | Assignment creates an independent copy as the Client's assigned schedule; it does not stay dependent on the template. | Must | M2 | Base |
| WORKOUT-09 | Changes to the template never modify previously assigned schedules. | Must | M2 | Base |
| WORKOUT-10 | A Coach can edit each active Client's assigned schedule independently. | Must | M1 | Base |
| WORKOUT-11 | A Coach can assign schedules only to Clients with an active relationship with that Coach. | Must | M1 | Base |
