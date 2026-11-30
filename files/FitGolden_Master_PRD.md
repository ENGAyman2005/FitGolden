# FitGolden — Master Product Requirements Document (PRD)

**Status:** Draft · **Date:** November 2026 · **Product Type:** Responsive Web Application

---

## Table of Contents

1. [Document Information](#1-document-information)
2. [Product Overview](#2-product-overview)
3. [Product Vision & Goals](#3-product-vision--goals)
4. [Problem Statement](#4-problem-statement-assumptions-to-validate)
5. [Target Audience](#5-target-audience)
6. [Product Scope & MVP Scope](#6-product-scope--mvp-scope)
7. [Out of Scope](#7-out-of-scope)
8. [Business Model & Constraints](#8-business-model--constraints)
9. [User Roles & Personas](#9-user-roles--personas)
10. [Roles, Responsibilities & Permissions](#10-roles-responsibilities--permissions)
11. [Client States (Client Free / Client With Coach)](#11-client-states-client-free--client-with-coach)
12. [Functional Requirements](#12-functional-requirements)
    - [12.1 Introduction](#121-introduction)
    - [12.2 Authentication & Account Management](#122-authentication--account-management)
    - [12.3 Roles & Workspaces](#123-roles--workspaces)
    - [12.4 Coach Codes & Relationships](#124-coach-codes--relationships)
    - [12.5 Exercise Libraries & Media](#125-exercise-libraries--media)
    - [12.6 Workout Templates](#126-workout-templates)
    - [12.7 Workout Schedules](#127-workout-schedules)
    - [12.8 Workout Tracking](#128-workout-tracking)
    - [12.9 Progress & History](#129-progress--history)
    - [12.10 Notifications](#1210-notifications)
    - [12.11 Account Deletion & Deactivation](#1211-account-deletion--deactivation)
    - [12.12 Security & Audit Log](#1212-security--audit-log)
    - [12.13 Search & Filtering](#1213-search--filtering)
    - [12.14 Functional Requirement Summary](#1214-functional-requirement-summary)
13. [Open Decisions](#13-open-decisions)
14. [Original Change Logs](#14-original-change-logs)
- [Appendix A. Glossary](#appendix-a-glossary)

---

## 1. Document Information

| Item | Detail |
|---|---|
| Document | FitGolden — Master Product Requirements Document (PRD) |
| Status | Draft |
| Date | November 2026 |
| Product Type | Responsive Web Application |
| Frontend | React |
| Backend | Laravel REST API |
| Database | MySQL |
| Interface Language | Arabic only (RTL) |

**Source documents merged**

| Source | Title | Version |
|---|---|---|
| Section 01 | FitGolden — PRD Section 01: Product Overview | 1.1 |
| Section 02 | FitGolden — PRD Section 02: User Roles & Personas | 1.1 |
| Section 03 | FitGolden — PRD Section 03: Functional Requirements | 1.2 |

**Merge conventions**

- This document merges the three sections without adding requirements, business rules, features, or decisions.
- All requirement IDs, priorities, milestones, and statuses are preserved exactly as written in the sources.
- Cross-references to source section numbers were updated to the merged numbering: Section 01 §1.14 is now 13.1, Section 02 §2.8 is now 13.2, Section 03 §3.15 is now 13.3, and Section 02 §2.2.1 is now 10.1.
- Inconsistencies between the sources are not resolved. They are listed in 13.4 Review Notes for later review.
- The original change logs of the three sources are kept in Section 14.

---

## 2. Product Overview

### 2.1 Product Description

FitGolden is an independent fitness platform designed to connect fitness coaches with clients and provide tools for managing workout programs, exercise libraries, and training progress.

The platform allows independent coaches to manage their own clients, create personalized workout schedules, organize private exercise libraries, and monitor client performance.

Clients can either use the platform independently as a **Client Free** or connect with a coach as a **Client With Coach** to receive personalized training programs and guidance.

FitGolden is not designed for a single gym or fitness center. It operates as an independent platform that supports coaches and clients regardless of their physical location.

### 2.2 Platform and Technical Direction

FitGolden will initially be developed as a Responsive Web Application.

The planned technical architecture is:

- **Frontend:** React.
- **Backend:** Laravel REST API.
- **Database:** MySQL.
- **Architecture:** Separate frontend and backend applications.

The interface must support mobile and desktop screen sizes, with particular attention to the mobile experience.

**Interface language (Confirmed):** The MVP interface is Arabic only, laid out right-to-left (RTL). English and a language switcher are not part of the MVP.

---

## 3. Product Vision & Goals

### 3.1 Product Vision

To provide an accessible and organized fitness platform where independent coaches can manage their coaching activities professionally, while clients can organize, follow, and track their fitness journeys independently or with a coach.

### 3.2 Product Goals

1. **Coach Management:** Provide independent coaches with dedicated workspaces to manage clients, exercises, and workout schedules.
2. **Client Management:** Enable clients to access workout programs, record performance, and maintain training history.
3. **Exercise Organization:** Provide a shared Public Exercise Library and separate Private Exercise Libraries for coaches.
4. **Workout Tracking:** Support detailed performance tracking at the individual set level.
5. **Flexible Usage:** Support both Client Free and Client With Coach.
6. **Progress Monitoring:** Preserve workout history and make training progress accessible.
7. **Simplicity and Mobile-First Experience (Proposed wording):** Provide a simple, responsive Arabic (RTL) experience suitable for users on mobile phones and computers.

### 3.3 Success Criteria (Proposed)

The numbers below are placeholders to be set by the Owner before the pilot.

- A coach can complete the core flow end to end: build a library and templates, receive and accept a Join Request, assign a schedule, and view the client's recorded sets.
- A client can record a full workout set by set from a mobile phone.
- History is preserved after a relationship ends or an exercise is removed, as specified in the business rules.
- No coach can access another coach's data, or the data of a client after the relationship ends.
- A pilot with [N] real coaches and [M] clients runs for [X] weeks without a blocking defect.

---

## 4. Problem Statement (Assumptions to Validate)

The following problems are working assumptions. They should be validated with real coaches and trainees before and during the pilot.

- Coaches manage client schedules through spreadsheets, messaging applications, or manually shared files.
- It is difficult to organize and reuse exercise libraries.
- There is no structured way to assign personalized workout programs.
- It is difficult to track actual performance for every workout set.
- Access to historical workout data and progress is limited.
- Clients without a personal coach lack a structured tool to manage their own training.

FitGolden aims to bring these activities together in one organized platform.

---

## 5. Target Audience

FitGolden has three primary user roles:

- **Owner:** Responsible for managing the platform, coaches, clients, and public exercise content.
- **Coach:** An independent fitness coach who manages a private workspace and their own clients.
- **Client:** A trainee who uses FitGolden independently (Client Free) or connects with a coach (Client With Coach).

Detailed permissions and user journeys are defined in Sections 9, 10, and 11.

---

## 6. Product Scope & MVP Scope

### 6.1 Product Scope

The initial product release (MVP) will include:

- Authentication and account management.
- Role-based access control.
- Owner, Coach, and Client workspaces.
- Coach Codes and Join Requests.
- Coach-client relationship management.
- Public and Private Exercise Libraries.
- Exercise images and videos, including direct uploads.
- Workout templates and personalized schedules.
- Weekly recurring workout plans and date-specific customization.
- Set-by-set workout performance tracking.
- Workout history and progress monitoring.
- In-app notifications.
- Account deletion and coach deactivation.
- Responsive Arabic (RTL) user interface.

### 6.2 Authentication and Basic Security Direction

The platform will prioritize simple phone-based registration and login for Egyptian users.

Client registration will require:

- Full Name.
- Phone Number.
- Password.

OTP verification will not be required in the MVP, either during registration or before sending a Join Request.

Instead, the platform will use abuse-prevention mechanisms such as:

- CAPTCHA.
- Rate Limiting.
- Unique phone number validation.
- Server-side validation.
- Temporary restrictions on suspicious activity.
- Join Request limits.
- Owner controls over Coach Codes.

**Open:** How a user recovers an account after forgetting the password, with no mandatory OTP or email, is not yet decided. Whether non-Egyptian phone numbers are accepted is also open (see 13.1).

Detailed security requirements will be defined in a dedicated section (see 12.12).

---

## 7. Out of Scope

The following features are excluded from the initial release:

- Native Android or iOS applications.
- Payment gateway and paid subscriptions, mandatory or optional.
- Advertising and marketplace features.
- Social networking and community features.
- Push notifications, email notifications, SMS notifications, and workout reminders.
- Advanced nutrition and supplement planning.
- Mandatory email or phone OTP verification.
- English or multi-language interface.

These features may be considered in future versions.

---

## 8. Business Model & Constraints

### 8.1 Business Model

FitGolden will initially operate as a free-to-use platform. No profit is targeted in the first years.

The MVP will not include:

- Mandatory payments from coaches or clients.
- A payment gateway.
- Paid coach subscriptions, mandatory or optional (Proposed wording).
- Advertising or marketplace commissions.

Potential monetization models may be explored in future product versions, based on actual platform usage and business needs.

### 8.2 Constraints (Proposed)

- The MVP is built by a single developer working part-time.
- The product is a responsive web application only.
- The product is free to use, with no revenue in the MVP, so running costs (especially storage and bandwidth for video) must stay within what the Owner can fund.
- The Arabic-only interface limits the MVP to Arabic-speaking users.

---

## 9. User Roles & Personas

### 9.1 Overview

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

### 9.2 User Personas

The following personas represent the primary usage patterns FitGolden is designed to support.

They are functional personas based on the product requirements, not validated demographic profiles. Their assumptions, including the contexts of use below, should be reviewed during the pilot with real users.

#### Persona 01 — Platform Owner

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

#### Persona 02 — Independent Fitness Coach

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

#### Persona 03 — Independent Trainee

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

#### Persona 04 — Coach-Connected Trainee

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

### 9.3 User Experience Considerations

The interface should reflect the different goals and responsibilities of each persona.

#### Owner Experience
- Administrative interface focused on management and control.
- Clear user status and account actions, limited to account data.
- Easy access to Coach Code and Public Exercise Library management.

#### Coach Experience
- Workspace focused on clients and training management.
- Quick access to pending Join Requests.
- Easy exercise and workout template management.
- Clear overview of client training activity.

#### Client Free Experience
- Simple interface focused on exercise discovery and personal workout creation.
- Easy access to the Public Exercise Library.
- Straightforward workout logging.
- Clear display of a pending Join Request when one exists.

#### Client With Coach Experience
- Workout-first interface.
- Clear display of assigned training days.
- Minimal steps to record workout performance.
- Easy access to exercise media and training history.

#### General UI Requirements
- Arabic-only interface in the MVP.
- Right-to-left (RTL) layout.
- Mobile-first responsive design.
- Consistent navigation and terminology.
- Clear distinction between Client Free and Client With Coach states.

---

## 10. Roles, Responsibilities & Permissions

### 10.1 Owner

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
|---|---|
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

### 10.2 Coach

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
|---|---|
| View Coach Dashboard | Full Access |
| Manage Own Private Exercise Library | Create / Read / Update / Delete |
| View Public Exercise Library | Allowed |
| Use Public Library Exercises in Own Templates | Open (see 13.2) |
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
- A Coach cannot edit a Client's performance records; the client is the only author of their own records (Proposed).

---

### 10.3 Client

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

### 10.4 Role and Permission Summary

The following table provides a high-level overview of access permissions.

| Capability | Visitor | Owner | Coach | Client Free | Client With Coach |
|---|---|---|---|---|---|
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
| Delete Own Account | No | No (see 10.1) | Yes, with confirmation | Yes, with confirmation | Yes, with confirmation |

**Important:** This table represents the intended high-level permissions. Exact data access and administrative exceptions are specified in the Functional Requirements (Section 12).

---

### 10.5 Core Access Control Principles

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

## 11. Client States (Client Free / Client With Coach)

### 11.1 Client Free

**Description**

A Client Free is a Client who does not currently have an active Coach relationship.

This state allows the user to use FitGolden independently without depending on a Coach.

**Pending Join Request indicator (Proposed):** A Client Free may have at most one pending Join Request. It is an indicator on the Client Free state, not a separate state, and it changes what the dashboard shows. Whether the client can cancel a pending request, and whether it expires, is Open (see 13.2).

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

### 11.2 Client With Coach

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

## 12. Functional Requirements

### 12.1 Introduction

This section defines what FitGolden must do, how users interact with its features, and what each role may or may not do. Requirements are organized by functional module. Each requirement has a unique ID, a description, a priority, a milestone, and a status.

*Legend. Status: **Base** = carried from v1.0. **Revised** = changed in v1.1. **New** = added in v1.1 (Proposed). **Confirmed** = decision confirmed in review. **Open** = unresolved (see 13.3). Milestones M1, M2, M3 are a Proposed build order for a single part-time developer, to be finalized in the MVP cut. Every item stays in the MVP.*

**Priority**

| Priority | Meaning |
|---|---|
| Must | Essential for the initial MVP release. |
| Should | Important, but may be implemented after the core functionality. |
| Could | Optional; may be considered for a future release. |

**Milestones (Proposed, provisional)**

| Milestone | Scope |
|---|---|
| M1 | Coach-led core flow: auth, Owner-created coaches, Coach Codes, Join Requests, relationship lifecycle, private library with images and external video links, weekly schedules built directly by the coach, set-by-set tracking, history and editing, core notifications, Owner password reset, basic security. |
| M2 | Public library, Client Free personal schedules, templates, date-specific overrides, Owner management features, deletion and deactivation flows, additional notifications, Audit Log. |
| M3 | Direct video upload, search and filtering, polish. |

---

### 12.2 Authentication & Account Management

#### 12.2.1 Client Registration

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| AUTH-01 | Visitors can create Client accounts without an invitation; registration is public. | Must | M1 | Base |
| AUTH-02 | The registration form requires Full Name, Phone Number, and Password. | Must | M1 | Base |
| AUTH-03 | A phone number is unique across all accounts and roles. Only Egyptian mobile numbers are accepted (010, 011, 012, or 015 followed by 8 digits, in local or +20 form). Duplicate registrations are rejected. | Must | M1 | Confirmed |
| AUTH-04 | Every new Client starts as Client Free and is never linked to a Coach automatically. | Must | M1 | Base |
| AUTH-05 | A Coach Code is not part of registration; it is entered later through a Join Request. | Must | M1 | Base |
| AUTH-06 | The MVP requires no SMS or email OTP or verification for registration, for Free features, or for submitting a Join Request. | Must | M1 | Base |
| AUTH-19 | Phone numbers are normalized and stored in one canonical international format (+20...) before validation, uniqueness checks, and login, so other countries can be allowed later by changing validation rules only. Arabic-Indic digits are converted to standard digits. | Must | M1 | Confirmed |
| AUTH-23 | One phone number belongs to one account. A Client cannot be converted into a Coach in the MVP: the Owner must use another phone number, or the Client must first delete their account and lose their history. | Must | M1 | New |

#### 12.2.2 Coach Account Creation

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| AUTH-07 | Coaches cannot register themselves. Only the Owner creates Coach accounts. | Must | M1 | Base |
| AUTH-08 | When creating a Coach account the Owner provides Coach Name, Phone Number, and Initial Password. | Must | M1 | Base |
| AUTH-09 | Coach phone numbers are unique across all accounts; duplicates are rejected. | Must | M1 | Base |
| AUTH-10 | The Coach logs in with the phone number and initial password assigned by the Owner, who provides the credentials to the Coach. | Must | M1 | Base |
| AUTH-11 | Any password set by the Owner (a new Coach account or a password reset) is temporary: the user must choose a new password at first login, so the Owner never knows the final password. | Must | M1 | Confirmed |

#### 12.2.3 Login and Logout

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| AUTH-12 | All users log in with phone number and password, and the system identifies their role. | Must | M1 | Base |
| AUTH-13 | After login: Owner goes to the Owner Dashboard, Coach to the Coach Dashboard, Client to the Client Dashboard. | Must | M1 | Base |
| AUTH-14 | Users can log out; the active session or token is invalidated. | Must | M1 | Base |
| AUTH-15 | Invalid logins are rejected with a generic message that does not reveal whether a phone number is registered. Registration necessarily reveals duplicates; this accepted risk is mitigated by CAPTCHA and rate limiting (SEC-01, SEC-03). | Must | M1 | Revised |

#### 12.2.4 Password Management and Account Recovery

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| AUTH-16 | Authenticated users can change their password after providing the current password. | Must | M1 | Base |
| AUTH-17 | Account recovery is Owner-assisted only in the MVP. The user contacts the Owner outside the app; the Owner verifies the user by contacting the registered phone number and sets a temporary password (AUTH-11, OWNER-08). The reset ends the user's active sessions and is recorded in the Audit Log. The Owner's own account is recovered with a server-side command, not through the application. | Must | M1 | Confirmed |
| AUTH-18 | Passwords are never stored in plain text; secure password hashing is used. | Must | M1 | Base |
| AUTH-21 | A password policy applies: a minimum length and rejection of very common passwords (exact values set in security design). | Must | M1 | New |
| AUTH-22 | Changing the password invalidates the user's other active sessions and tokens. | Must | M1 | New |

---

### 12.3 Roles & Workspaces

#### 12.3.1 General Access Control

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| ROLE-01 | Every account has exactly one role: Owner, Coach, or Client. | Must | M1 | Base |
| ROLE-02 | A Client account has one state: Client Free or Client With Coach. States are not roles. | Must | M1 | Base |
| ROLE-03 | Each role has a separate dashboard and workspace. | Must | M1 | Base |
| ROLE-04 | The Client Dashboard shows features according to the Client's state. | Must | M1 | Base |
| ROLE-05 | All protected actions are authorized by the Laravel backend. Hiding frontend pages or buttons is not security, and unauthorized API requests are rejected. | Must | M1 | Base |
| ROLE-06 | An unauthenticated Visitor can only register and log in. | Must | M1 | New |
| ROLE-07 | Deactivation, deletion, and relationship termination take effect on every request, including for users who are already logged in. | Must | M1 | New |
| ROLE-08 | Client state is controlled by the server and changes only through relationship events. | Must | M1 | New |
| ROLE-09 | The one-active-coach rule holds under concurrent requests and is enforced by the backend. | Must | M1 | New |

#### 12.3.2 Owner Dashboard

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| OWNER-01 | A dedicated administrative dashboard for the Owner. | Must | M1 | Base |
| OWNER-02 | Access to user management for Coaches and Clients. | Must | M2 | Base |
| OWNER-03 | Access to Coach account management and Coach Code management. | Must | M1 | Base |
| OWNER-04 | Access to Public Exercise Library management. | Must | M2 | Base |
| OWNER-05 | View Coach Private Libraries in read-only mode. | Must | M2 | Base |
| OWNER-06 | The Owner cannot add, modify, or delete exercises inside a Coach Private Library. | Must | M2 | Base |
| OWNER-07 | The Owner can view client account data only: name, phone number, account status, client state, linked coach, registration date. The Owner never sees workout data. | Must | M2 | Confirmed |
| OWNER-08 | The Owner can find a Coach or Client by phone number and set a temporary password for them (account recovery, AUTH-17). | Must | M1 | Confirmed |
| OWNER-09 | The Owner cannot see Coach templates or Coach-assigned schedules; only Private Libraries are visible. | Must | M2 | Confirmed |

#### 12.3.3 Coach Dashboard

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| COACH-01 | An independent workspace for each Coach. | Must | M1 | Base |
| COACH-02 | View and manage their own active Clients. | Must | M1 | Base |
| COACH-03 | View and process pending Join Requests. | Must | M1 | Base |
| COACH-04 | Manage their own Private Library and browse the Public Library (public browsing arrives in M2). | Must | M1–M2 | Base |
| COACH-05 | Create Workout Templates (M2) and manage assigned Client schedules (M1). | Must | M1–M2 | Base |
| COACH-06 | View workout performance and progress of their own Clients while the relationship is active. | Must | M1 | Base |
| COACH-07 | A Coach cannot access another Coach's workspace, private exercises, templates, or Clients. | Must | M1 | Base |

#### 12.3.4 Client Dashboard

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| CLIENT-01 | A dedicated dashboard for every Client. | Must | M1 | Base |
| CLIENT-02 | The dashboard changes according to whether the Client is Free or With Coach, and shows a pending Join Request when one exists. | Must | M1 | Revised |
| CLIENT-03 | The Client can access their own profile and workout records. | Must | M1 | Base |
| CLIENT-04 | A Client cannot access another Client's information, schedules, or performance records. | Must | M1 | Base |

---

### 12.4 Coach Codes & Relationships

#### 12.4.1 Coach Code Management

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| REL-01 | A unique, random Coach Code (for example FG-7K4M2Q: readable characters, not derived from the Coach's name) is generated for every Coach by an Owner action. | Must | M1 | Confirmed |
| REL-02 | A Coach Code stays fixed during normal operation; Coaches cannot change it. Only the Owner can regenerate it (REL-07). | Must | M1 | Revised |
| REL-03 | When a Client enters a code, the system validates that the code exists, its Coach account exists, the Coach is active, and the code is currently usable. On success it shows the Coach's name before the Client sends the request. | Must | M1 | Confirmed |
| REL-04 | Invalid or inactive codes are rejected without creating a Join Request. The response is one generic message that does not reveal whether the code exists or the Coach is inactive. | Must | M1 | Revised |
| REL-05 | When a Coach account is permanently deleted, its code is revoked and no longer usable. | Must | M2 | Base |
| REL-06 | While a Coach is deactivated, the code stays associated with the account but is unusable until reactivation. | Must | M2 | Base |
| REL-07 | The Owner can regenerate a Coach's code. The old code stops working immediately, pending Join Requests made with it stay valid, existing relationships are unaffected, the Coach sees the new code on their dashboard, and each regeneration is recorded in the Audit Log. | Must | M1 | Confirmed |

#### 12.4.2 Join Request Creation

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| REL-08 | A Client Free can enter a Coach Code and submit a Join Request tied to the Client and the target Coach. | Must | M1 | Base |
| REL-09 | A Client has at most one pending Join Request; further requests are rejected while one is pending. | Must | M1 | Base |
| REL-10 | A Client with an active Coach relationship cannot submit a Join Request. | Must | M1 | Base |
| REL-11 | A Join Request has one status: Pending, Accepted, Rejected, Cancelled, or Expired. | Must | M1 | Revised |
| REL-12 | After successful validation the system creates a pending Join Request and notifies the Coach. | Must | M1 | Base |
| REL-13 | Abuse prevention applies to Join Request creation: at most 3 requests per day per Client (default, configurable), plus the rate limiting in SEC-03 and SEC-07. | Must | M1 | Revised |
| REL-26 | The Client can cancel their own pending Join Request, which then allows a new request. | Must | M1 | Confirmed |
| REL-27 | A pending Join Request expires automatically after 14 days (default, configurable). Its status becomes Expired, the Client is notified (NOTIF-15), and it disappears from the Coach's list. | Must | M2 | Confirmed |
| REL-30 | After a rejection, the same Client cannot send a new request to the same Coach for 7 days (default, configurable). | Must | M2 | Confirmed |

#### 12.4.3 Join Request Processing

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| REL-14 | The Coach can view pending Join Requests submitted with their code, including the Client's name and phone number. | Must | M1 | Confirmed |
| REL-15 | On acceptance: the request becomes Accepted, an active relationship is created, the Client becomes Client With Coach, the Client's active personal schedule is frozen with a clear message (SCHEDULE-20), and the Client is notified in-app. | Must | M1 | Revised |
| REL-16 | On rejection: the request becomes Rejected, no relationship is created, the Client stays Client Free, and the Client is notified in-app. | Must | M1 | Base |
| REL-17 | A Coach can only accept or reject Join Requests directed to their own code. | Must | M1 | Base |
| REL-28 | Acceptance is atomic: in one transaction the backend verifies the request is still Pending, the Coach is active, and the Client still exists and is still Client Free. Repeated submissions have no extra effect. | Must | M1 | New |
| REL-29 | When a Coach is deactivated or deleted, their pending Join Requests are closed and the Clients are notified. When a Client is deleted, their pending request is removed. | Must | M2 | New |

#### 12.4.4 Relationship Lifecycle

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| REL-18 | A Client is linked to no more than one Coach at a time. | Must | M1 | Base |
| REL-19 | A Coach can end an active relationship with one of their Clients without the Client's approval. | Must | M1 | Base |
| REL-20 | A Client With Coach can end the relationship without the Coach's approval. | Must | M1 | Base |
| REL-21 | The Owner can administratively terminate any active relationship. | Must | M2 | Base |
| REL-22 | After termination the Client returns to Client Free, keeps their workout history, gets their frozen personal schedule back (SCHEDULE-20), and can create a personal schedule if they have none. | Must | M1 | Revised |
| REL-23 | When a relationship ends, the former Coach immediately loses access to the Client's protected data, schedules, performance records, weights, and progress. | Must | M1 | Base |
| REL-24 | When the Coach ends a relationship, the Client is notified in-app. | Must | M1 | Base |
| REL-25 | The system keeps the status of each relationship to decide whether access is active or terminated. | Must | M1 | Base |
| REL-31 | When a relationship ends for any reason, including Coach deactivation or deletion, the Coach-assigned schedule and any schedules it replaced are removed from the Client's account. The Client keeps only their workout history, which stays readable through the snapshot in TRACK-19. | Must | M1 | Confirmed |

---

### 12.5 Exercise Libraries & Media

FitGolden has two libraries, separate in ownership and management permissions: the Public Exercise Library and each Coach's Private Exercise Library.

#### 12.5.1 Public Exercise Library

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| LIB-01 | One shared Public Exercise Library exists. | Must | M2 | Base |
| LIB-02 | Only the Owner can add, view, edit, and delete (archive, see LIB-11) public exercises. | Must | M2 | Revised |
| LIB-03 | All Clients can browse and view public exercises. | Must | M2 | Base |
| LIB-04 | Coaches can browse and view public exercises. | Must | M2 | Base |
| LIB-05 | An exercise stores name, description, media, and exercise type. Further attributes are defined in detailed design. | Must | M1 | Base |

#### 12.5.2 Coach Private Exercise Library

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| LIB-06 | Every Coach has a separate Private Exercise Library. | Must | M1 | Base |
| LIB-07 | A Coach can add, view, edit, and delete (archive, see LIB-11) their own exercises. | Must | M1 | Revised |
| LIB-08 | A Coach cannot view or manage another Coach's private library. | Must | M1 | Base |
| LIB-09 | The Owner can view Coach Private Libraries without modifying them. | Must | M2 | Base |
| LIB-10 | The system distinguishes public exercises from coach-owned private exercises. | Must | M1 | Base |

#### 12.5.3 Exercise Lifecycle

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| LIB-11 | Deleting an exercise (public or private) archives it: it disappears from library lists and from selection for new use, but stays in existing templates, assigned schedules, and history. | Must | M1 | Confirmed |
| LIB-12 | Edits to an exercise's name, description, or media apply live everywhere the exercise is used. | Must | M1 | Confirmed |
| LIB-13 | An archived exercise is physically removed only when nothing references it, or when its owning account is permanently deleted. History stays readable through the snapshot in TRACK-19. | Must | M2 | Confirmed |
| LIB-14 | Inappropriate content in a public exercise is handled by the Owner editing it (edits apply live, LIB-12). Forced deletion of a referenced exercise is not provided. | Must | M2 | Confirmed |

#### 12.5.4 Exercise Media

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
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

### 12.6 Workout Templates

#### 12.6.1 Template Management

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| WORKOUT-01 | A Coach can create reusable Workout Templates. | Must | M2 | Base |
| WORKOUT-02 | Each template belongs to the Coach who created it. | Must | M2 | Base |
| WORKOUT-03 | A Coach can create, view, edit, and delete their own templates. | Must | M2 | Base |
| WORKOUT-04 | A Coach selects template exercises directly from the Public Library and their own Private Library. | Must | M2 | Confirmed |
| WORKOUT-05 | A Coach defines the workout structure and targets: sets, repetitions, and target weights where applicable. | Must | M2 | Base |
| WORKOUT-06 | A Coach cannot access or manage another Coach's templates. | Must | M2 | Base |
| WORKOUT-12 | A template defines a weekly structure: days and, for each day, exercises with targets. | Must | M2 | New |

#### 12.6.2 Assigning Templates to Clients

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| WORKOUT-07 | A Coach can assign a template to one of their active Clients. | Must | M2 | Base |
| WORKOUT-08 | Assignment creates an independent copy as the Client's assigned schedule; it does not stay dependent on the template. | Must | M2 | Base |
| WORKOUT-09 | Changes to the template never modify previously assigned schedules. | Must | M2 | Base |
| WORKOUT-10 | A Coach can edit each active Client's assigned schedule independently. | Must | M1 | Base |
| WORKOUT-11 | A Coach can assign schedules only to Clients with an active relationship with that Coach. | Must | M1 | Base |

---

### 12.7 Workout Schedules

#### 12.7.1 Coach-Assigned Schedules

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| SCHEDULE-01 | Recurring weekly workout schedules organized by weekdays. | Must | M1 | Base |
| SCHEDULE-02 | A Coach organizes a Client's training program across the days of the week. | Must | M1 | Base |
| SCHEDULE-03 | A Coach can customize a specific date without changing the general weekly plan. | Must | M2 | Base |
| SCHEDULE-04 | A Client With Coach can view their currently assigned schedule. | Must | M1 | Base |
| SCHEDULE-05 | A Coach can edit an assigned schedule while the relationship is active. | Must | M1 | Base |
| SCHEDULE-06 | A Client With Coach cannot create or independently modify the assigned schedule. | Must | M1 | Base |
| SCHEDULE-07 | When a Coach adds or updates a Client's schedule, the Client is notified in-app. | Must | M1 | Base |
| SCHEDULE-08 | An assigned schedule belongs to the specific Client assignment and stays independent of the original template. | Must | M1 | Base |
| SCHEDULE-15 | A Client has one active assigned schedule at a time. Assigning a new template replaces it; the replaced schedule is kept as a reference only while the relationship lasts, then removed with it (REL-31). | Must | M1 | Revised |
| SCHEDULE-16 | Repeated edits to a schedule within a short window are batched into one notification to the Client (window to be set). | Should | M2 | Confirmed |
| SCHEDULE-17 | A Client With Coach who has no assigned schedule yet sees a clear empty state saying the Coach has not assigned one. | Must | M1 | New |
| SCHEDULE-18 | Override rules. R1: edits to the weekly plan apply from the next day onward, never to past dates. R2: a date-specific override replaces that date's whole workout or marks a rest day, wins over the weekly plan, and stays until the Coach removes it. R3: dates that already have logged sets are locked, and no schedule change affects them. R4: past dates cannot be edited or overridden. R5: removing an override restores the weekly plan for that date. | Must | M2 | Confirmed |
| SCHEDULE-19 | Calendar dates use one application time zone (Africa/Cairo) and timestamps are stored in UTC. The interface week starts on Saturday. | Must | M1 | Confirmed |

#### 12.7.2 Client Free Personal Schedules

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| SCHEDULE-09 | A Client Free can create a personal schedule without a Coach. | Must | M2 | Base |
| SCHEDULE-10 | A Client Free selects exercises from the Public Library when building a personal schedule. | Must | M2 | Base |
| SCHEDULE-11 | A Client Free defines targets: sets, repetitions, and target weights where applicable. | Must | M2 | Base |
| SCHEDULE-12 | A Client Free has one active personal schedule and can view and manage it. Creating a new one archives the previous one. | Must | M2 | Confirmed |
| SCHEDULE-13 | A Client With Coach cannot create a separate personal schedule while the relationship is active. | Must | M1 | Base |
| SCHEDULE-14 | After a relationship ends, the Client returns to Client Free and their frozen personal schedule is restored (SCHEDULE-20). | Must | M2 | Revised |
| SCHEDULE-20 | When a Client Free with an active personal schedule is accepted by a Coach, the personal schedule is frozen: kept, hidden, and inactive. A clear message explains this at acceptance. It is restored automatically when the Client returns to Client Free. | Must | M2 | Confirmed |

---

### 12.8 Workout Tracking

#### 12.8.1 Exercise Types and Set-by-Set Logging

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| TRACK-01 | Four exercise types are supported: Weight & Reps, Bodyweight, Duration, Distance. | Must | M1 | Base |
| TRACK-02 | The logging interface fits the exercise type, using the fields defined in TRACK-04 and TRACK-08 to TRACK-10. | Must | M1 | Revised |
| TRACK-03 | A Client records actual performance for each set separately. | Must | M1 | Base |
| TRACK-04 | For Weight & Reps exercises each set records actual weight (kg) and actual repetitions. | Must | M1 | Revised |
| TRACK-05 | Each set is stored as an individual record linked to its workout session and exercise. Example: set 1 is 40 kg x 12, set 2 is 45 kg x 10, set 3 is 50 kg x 8. | Must | M1 | Base |
| TRACK-06 | The Client completes logging for one exercise and moves to the next exercise in the workout. | Must | M1 | Base |
| TRACK-07 | Performance records belong to the Client who performed the workout. | Must | M1 | Base |
| TRACK-08 | Bodyweight: each set records repetitions, with an optional added weight (kg). | Must | M2 | Revised |
| TRACK-09 | Duration: each set records seconds, displayed as mm:ss, such as a plank. | Must | M2 | Revised |
| TRACK-10 | Distance: each set records distance in km, with an optional duration. | Must | M2 | Revised |
| TRACK-11 | The fields for all four types are fixed by TRACK-04 and TRACK-08 to TRACK-10. Any further attribute is decided in detailed design. | Must | M2 | Revised |
| TRACK-20 | Each set is saved as soon as it is entered. A Client who closes the app can resume without losing the sets already entered. | Must | M1 | New |
| TRACK-21 | A Client can add or remove sets compared with the target. | Must | M1 | New |
| TRACK-22 | MVP units: kilograms for weight and kilometers for distance. | Must | M1 | Confirmed |
| TRACK-23 | Numeric inputs are validated for sensible ranges and allow decimals where appropriate (values set in detailed design). | Must | M1 | New |
| TRACK-24 | Numeric inputs (weight, repetitions, duration, distance) accept Arabic-Indic digits. | Must | M1 | New |
| TRACK-28 | A Client can log a workout for today and for the previous 7 days. Edits to saved records stay possible (TRACK-15). | Should | M2 | Confirmed |

#### 12.8.2 Workout History and Editing

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| TRACK-12 | Completed workout performance records are preserved. | Must | M1 | Base |
| TRACK-13 | Clients can view their own workout history. | Must | M1 | Base |
| TRACK-14 | A Coach can view the workout history of their active Clients. | Must | M1 | Base |
| TRACK-15 | A Client can edit saved performance records to correct mistakes. | Must | M1 | Base |
| TRACK-16 | When a record is edited, its last modification time (Last Updated At) is stored. | Must | M1 | Base |
| TRACK-17 | History stays available to the Client after the relationship ends, after the Coach account is deleted, and after an exercise is archived or removed. | Must | M1 | Revised |
| TRACK-18 | The former Coach immediately loses access to the Client's history and performance records. | Must | M1 | Base |
| TRACK-19 | Each logged exercise stores the exercise name and type at logging time. History shows these stored values, so it stays understandable after the exercise or Coach is removed. Description and media are not snapshotted. | Must | M1 | Confirmed |
| TRACK-25 | The Coach sees an edited indicator next to records the Client has edited. | Should | M2 | New |
| TRACK-26 | While logging, the Client sees their previous performance for the same exercise. | Should | M2 | New |
| TRACK-27 | A Coach cannot edit a Client's performance records; the Client is the only author. This replaces OPEN-05. | Must | M1 | New |

---

### 12.9 Progress & History

*Merge note: the workout history and editing requirements (TRACK-12 to TRACK-19, TRACK-25 to TRACK-27) are listed in 12.8.2.*

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| PROGRESS-01 | Clients can access their own workout history and progress. | Must | M1 | Base |
| PROGRESS-02 | Coaches can monitor the progress of their active Clients. | Must | M1 | Base |
| PROGRESS-03 | Progress is derived from recorded workout performance. | Must | M1 | Base |
| PROGRESS-04 | Coach access to Client progress is limited to active relationships. | Must | M1 | Base |
| PROGRESS-05 | Clients keep their progress and history after the relationship ends. | Must | M1 | Base |
| PROGRESS-06 | In the first release, progress means: per-exercise history of past sessions with their sets, training days derived from logged workouts, and previous performance (TRACK-26). Personal records, training volume, and advanced analytics are not part of the MVP. | Must | M1 | Confirmed |

---

### 12.10 Notifications

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| NOTIF-01 | The system provides in-app notifications. | Must | M1 | Base |
| NOTIF-02 | Authenticated users can view notifications relevant to their accounts. | Must | M1 | Base |
| NOTIF-03 | Notifications are stored so users can see them after leaving and returning. | Must | M1 | Base |
| NOTIF-04 | A Client submits a Join Request -> the Coach is notified. | Must | M1 | Base |
| NOTIF-05 | A Coach accepts a Join Request -> the Client is notified. | Must | M1 | Base |
| NOTIF-06 | A Coach rejects a Join Request -> the Client is notified. | Must | M1 | Base |
| NOTIF-07 | A Coach ends a relationship -> the Client is notified. | Must | M1 | Base |
| NOTIF-08 | A Coach adds or updates a Client's schedule -> the Client is notified (batched, SCHEDULE-16). | Must | M1 | Base |
| NOTIF-09 | Users receive only notifications relevant to their own account and authorized relationships. | Must | M1 | Base |
| NOTIF-10 | Read and unread notifications are distinguished. | Must | M1 | Revised |
| NOTIF-11 | A Client ends a relationship -> the Coach is notified. | Should | M2 | New |
| NOTIF-12 | The Owner terminates a relationship, including by deactivating a Client -> the Coach and the Client are notified. | Must | M2 | Revised |
| NOTIF-13 | A Coach is deactivated or deleted -> the affected Clients are notified. | Must | M2 | New |
| NOTIF-14 | A Client deletes their account while With Coach -> the Coach is notified. | Should | M2 | New |
| NOTIF-15 | A Join Request expires -> the Client is notified. | Must | M2 | Confirmed |

**Implementation direction:** Laravel Database Notifications with a React notification interface.

**Out of scope for the MVP:** SMS, email, and push notifications, and workout reminders.

---

### 12.11 Account Deletion & Deactivation

#### 12.11.1 Client Accounts

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| ACCOUNT-01 | A Client can permanently delete their own account directly, after confirmation (ACCOUNT-15). | Must | M2 | Revised |
| ACCOUNT-02 | Deletion removes the account's data: profile, personal schedules, performance records, weights and repetitions, history, and progress. | Must | M2 | Base |
| ACCOUNT-03 | After deletion the Client can no longer access the account. | Must | M2 | Base |
| ACCOUNT-16 | Deleting a Client who is With Coach ends the relationship; the Coach loses access immediately and is notified (NOTIF-14). Deleting a Client with a pending Join Request removes that request. | Must | M2 | New |
| ACCOUNT-17 | The Owner can permanently delete Client accounts under the same data rules. | Must | M2 | New |
| ACCOUNT-19 | The Owner can deactivate and reactivate Client accounts: login is blocked, the active relationship ends immediately (as with Coach deactivation), and history is kept. | Should | M2 | Confirmed |

#### 12.11.2 Coach Accounts

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| ACCOUNT-04 | The Owner can permanently delete a Coach account, and a Coach can delete their own account after confirmation. | Must | M2 | Revised |
| ACCOUNT-05 | Deletion removes the Coach profile, Private Library, templates, workspace data, Coach Code, active relationships, and pending Join Requests. | Must | M2 | Revised |
| ACCOUNT-06 | Deleting a Coach does not delete their Clients' accounts. | Must | M2 | Base |
| ACCOUNT-07 | Affected Clients become Client Free, keep their history, get their frozen personal schedule back, and can create personal schedules. Their Coach-assigned schedule is removed (REL-31). | Must | M2 | Confirmed |

#### 12.11.3 Coach Deactivation

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| ACCOUNT-08 | The Owner can deactivate a Coach account without deleting it. | Must | M2 | Base |
| ACCOUNT-09 | A deactivated Coach cannot log in. | Must | M2 | Base |
| ACCOUNT-10 | Deactivation immediately ends the Coach's active relationships. | Must | M2 | Base |
| ACCOUNT-11 | Affected Clients keep their accounts and history. | Must | M2 | Base |
| ACCOUNT-12 | The deactivated Coach's account and Private Library stay stored. | Must | M2 | Base |
| ACCOUNT-13 | The Owner can reactivate a Coach. Relationships ended by deactivation are not restored. | Must | M2 | Revised |
| ACCOUNT-14 | The Coach Code stays fixed but is unusable while the Coach is deactivated. | Must | M2 | Base |

#### 12.11.4 Confirmation, Settings, and Owner Account

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| ACCOUNT-15 | Permanent deletion requires explicit confirmation. | Must | M2 | Revised |
| ACCOUNT-18 | The Owner account cannot be deleted through the application. | Must | M2 | New |
| ACCOUNT-20 | Users can change their name and password and delete their account. Users cannot change their phone number in the MVP (a known limitation: a lost number makes recovery hard). | Must | M1 | Confirmed |
| ACCOUNT-21 | Permanent deletion takes effect immediately in the application. Backups are kept for 30 days and then purged. This is stated in the privacy policy and reviewed legally before launch. | Must | M2 | Confirmed |

---

### 12.12 Security & Audit Log

#### 12.12.1 Automated Abuse Prevention

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| SEC-01 | CAPTCHA or an equivalent anti-bot mechanism protects sensitive public forms, including registration. | Must | M1 | Base |
| SEC-02 | CAPTCHA verification is done by the backend, not only the frontend. | Must | M1 | Base |
| SEC-03 | Rate limits apply to registration, login, Coach Code validation, Join Request creation, and other sensitive operations. Defaults (configurable): login 5 failed attempts per 15 minutes per phone and IP, then a 15-minute lock; registration 5 per hour per IP, with CAPTCHA; Coach Code validation 10 per hour; Join Requests 3 per day per Client. | Must | M1 | Confirmed |
| SEC-04 | Rate limiting considers IP address, phone number, and account where relevant. | Should | M1 | Base |
| SEC-05 | Duplicate phone numbers are prevented across accounts. | Must | M1 | Base |
| SEC-06 | The system can temporarily restrict repeated suspicious activity. | Must | M1 | Base |
| SEC-07 | Join Request abuse limits: 3 per day per Client and a 7-day wait before re-requesting the same Coach after a rejection (REL-13, REL-30). | Must | M1 | Revised |
| SEC-08 | The Owner can regenerate Coach Codes to respond to misuse (REL-07). | Must | M1 | Revised |
| SEC-09 | All important data is validated by the backend before processing or storage. | Must | M1 | Base |
| SEC-10 | Users cannot bypass permissions by calling API endpoints directly. | Must | M1 | Base |

#### 12.12.2 Authentication Security

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| SEC-11 | Passwords are stored with secure hashing. | Must | M1 | Base |
| SEC-12 | Repeated failed login attempts are restricted (default limits in SEC-03). | Must | M1 | Base |
| SEC-13 | Error messages do not expose sensitive account information (see AUTH-15 and REL-04). | Must | M1 | Base |
| SEC-14 | The MVP does not depend on SMS or email OTP for registration, login, or Join Requests. | Must | M1 | Base |
| SEC-15 | The application is served over HTTPS only, with secure session or token handling and expiry (details in technical design). | Must | M1 | New |

#### 12.12.3 Audit Log

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| AUDIT-01 | Administrative actions are logged: account creation, deactivation, reactivation, deletion, password resets, Coach Code regeneration, and relationship termination by the Owner. Each entry records actor, action, target ID, and time. | Should | M2 | Revised |
| AUDIT-02 | The Owner can view the log. | Should | M2 | New |
| AUDIT-03 | Entries hold identifiers and the action only, with no workout data and no unnecessary personal data, so permanent deletion stays consistent. | Should | M2 | New |

---

### 12.13 Search & Filtering

| ID | Requirement | Pri | MS | Status |
|---|---|---|---|---|
| SEARCH-01 | Search is available in the exercise libraries. | Should | M3 | Base |
| SEARCH-02 | Exercises can be filtered by relevant attributes. | Should | M3 | Base |
| SEARCH-03 | A Coach can search or filter their own client list. | Should | M3 | Base |
| SEARCH-04 | A Coach can identify pending Join Requests. | Should | M3 | Base |
| SEARCH-05 | The Owner can search or filter platform users. | Should | M3 | Base |

---

### 12.14 Functional Requirement Summary

| Module | Main Features | Priority | Milestone |
|---|---|---|---|
| Authentication | Registration, Coach creation, phone login, phone normalization, Owner-assisted recovery | Must | M1 |
| Account Management | Password change, deletion, deactivation | Must | M1–M2 |
| Role-Based Access | Workspaces, session and state rules | Must | M1–M2 |
| Coach Codes | Generation, validation, Owner controls | Must (controls Should) | M1–M2 |
| Join Requests | Submit, cancel, accept or reject, atomic acceptance | Must | M1 |
| Relationships | One active Coach, termination, access revocation | Must | M1–M2 |
| Public Library | Owner-managed shared library | Must | M2 |
| Private Library | Independent Coach libraries, archive lifecycle | Must | M1 |
| Exercise Media | Images, video links, direct uploads, protected access | Must | M1–M3 |
| Workout Templates | Reusable weekly templates | Must | M2 |
| Coach Schedules | Weekly (M1), date-specific (M2) | Must | M1–M2 |
| Client Free Schedules | Personal schedules | Must | M2 |
| Workout Tracking | Four types, set-by-set, autosave | Must | M1–M2 |
| Workout History | History, editing, snapshot | Must | M1 |
| Progress Monitoring | History views, previous performance | Must | M1–M2 |
| Notifications | In-app events | Must | M1–M2 |
| Security | CAPTCHA, rate limits, authorization, validation | Must | M1 |
| Audit Log | Administrative action log | Should | M2 |
| Search and Filtering | Libraries, Clients, Join Requests | Should | M3 |
| Advanced Analytics | Personal records, volume, advanced metrics | Not approved | — |

---

## 13. Open Decisions

This section keeps the open-decision lists of the three source documents as written. They overlap and are not fully consistent with each other; see 13.4 Review Notes.

### 13.1 Open Decisions from Section 01 (Product Overview)

1. Account recovery without mandatory OTP or email.
2. Whether non-Egyptian phone numbers are accepted.
3. Exact weekly schedule and date-specific override behavior.
4. What happens to a Client Free personal schedule when the client joins a coach.
5. Historical exercise snapshot strategy.
6. Which progress metrics are included in the first release.
7. Backup and permanent deletion policy.
8. Media storage, upload limits, and video delivery strategy.
9. Whether coaches must change their initial password on first login.
10. Coach Code controls: Owner regeneration or disabling, and Join Request limits.

### 13.2 Open Questions and Dependencies from Section 02 (User Roles & Personas)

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

**Closed in Section 02 v1.1:**

- Owner access to client workout data: not allowed; account data only.
- Coach editing of client performance records: not allowed.

### 13.3 Open Decisions and Dependencies from Section 03 (Functional Requirements)

Two decisions remain open and belong to later phases: media storage (technical planning) and dashboard content (UX design). All other decisions are closed. No unresolved behavior should be silently assumed by the development team.

| ID | Decision | Module | Status |
|---|---|---|---|
| OPEN-01 | Account recovery without OTP or mandatory email: Owner-assisted reset (AUTH-17) | Authentication | Closed |
| OPEN-02 | Non-Egyptian phone numbers: not accepted, Egyptian mobile numbers only (AUTH-03) | Authentication | Closed |
| OPEN-03 | Password change at first login: forced for any Owner-set password (AUTH-11) | Authentication | Closed |
| OPEN-04 | Owner access to workout data: none (OWNER-07) | Role-Based Access | Closed |
| OPEN-05 | Coach editing of performance records: not allowed (TRACK-27) | Workout Tracking | Closed (Proposed) |
| OPEN-06 | Schedules at relationship end and at joining: assigned schedule removed (REL-31), personal schedule frozen and restored (SCHEDULE-20) | Schedules | Closed |
| OPEN-07 | Weekly edit and override rules (SCHEDULE-18) | Schedules | Closed |
| OPEN-08 | Historical snapshot: exercise name and type (TRACK-19) | Workout History | Closed |
| OPEN-09 | Progress metrics (PROGRESS-06) | Progress Monitoring | Closed |
| OPEN-10 | Backup and deletion policy (ACCOUNT-21) | Account Management | Closed |
| OPEN-11 | Media storage, upload limits, video processing, and delivery | Exercise Media | Open: technical planning |
| OPEN-12 | Coach Code control: Owner regeneration (REL-07) | Relationships | Closed |
| OPEN-13 | Rate limits, CAPTCHA, and re-request wait (SEC-03, SEC-07), as configurable defaults | Security | Closed |
| OPEN-14 | Exercise type fields and units (TRACK-04, TRACK-08 to TRACK-10, TRACK-22) | Workout Tracking | Closed |
| OPEN-15 | Dashboard metrics and exact dashboard content | User Workspaces | Open: UX design |
| OPEN-16 | Join Request expiry: 14 days (REL-27) | Relationships | Closed |
| OPEN-17 | What the Client sees on code validation and what the Coach sees on a request (REL-03, REL-14) | Relationships | Closed |
| OPEN-18 | Personal schedules: one active (SCHEDULE-12) | Schedules | Closed |
| OPEN-19 | First day of the week: Saturday (SCHEDULE-19) | Schedules | Closed |
| OPEN-20 | Logging for past dates: today and the previous 7 days (TRACK-28) | Workout Tracking | Closed |
| OPEN-21 | Owner deactivating a Client (ACCOUNT-19) | Account Management | Closed |
| OPEN-22 | Owner visibility and public content moderation (OWNER-09, LIB-14) | Role-Based Access | Closed |
| OPEN-23 | Account settings per role (ACCOUNT-20) | Account Management | Closed |

### 13.4 Review Notes

These notes identify repeated or inconsistent statements found while merging. No conflict was resolved, and no source text was changed to resolve one.

| # | Where | Observation |
|---|---|---|
| RN-1 | 6.2 and 13.1 (Section 01) | Account recovery and non-Egyptian phone numbers are described as open, while Section 03 v1.2 closes them (AUTH-17, AUTH-03, OPEN-01, OPEN-02). |
| RN-2 | 13.1 | Items 1 to 7, 9, and 10 are closed in 13.3: 1 = OPEN-01, 2 = OPEN-02, 3 = OPEN-07, 4 = OPEN-06, 5 = OPEN-08, 6 = OPEN-09, 7 = OPEN-10, 9 = OPEN-03, 10 = OPEN-12 and OPEN-13. Item 8 is still open (OPEN-11). |
| RN-3 | 13.2 | Questions 1, 2, 4, 5, 6, 8, 9, 10, and 12 are closed in Section 03 v1.2 (AUTH-17; AUTH-11; REL-26 and REL-27; REL-03 and REL-14; REL-31 and SCHEDULE-20; OWNER-09; ACCOUNT-19; ACCOUNT-20; REL-07, SEC-03, and SEC-07). Question 3 corresponds to WORKOUT-04 (Confirmed). Question 11 corresponds to OPEN-15 (open). Question 7 (first Owner account, more than one Owner, protection of the only Owner account) is not listed in 13.3; ACCOUNT-18 and AUTH-17 touch on it but do not fully answer it. |
| RN-4 | 10.1, 10.2, 10.4, 11.1 | These sections still mark items as Open or Proposed that Section 03 v1.2 marks Confirmed: client deactivation behavior (ACCOUNT-19), Coach use of Public Library exercises in templates (WORKOUT-04), pending Join Request cancellation and expiry (REL-26, REL-27), and the Client details a Coach sees (REL-14 names the name and phone number on the request, while 10.4 says fields: Open). |
| RN-5 | 10.5 and 12.3.1 | The Core Access Control Principles overlap with ROLE-05 to ROLE-09, REL-23, and OWNER-07. Both are kept as written. |
| RN-6 | 6.2 and 12.12 | The abuse-prevention list in 6.2 overlaps SEC-01 to SEC-10. Both are kept as written. |
| RN-7 | 6.1 and 12.5.4 | 6.1 lists exercise videos with direct uploads in the MVP, while MEDIA-02 and MEDIA-03 place direct video upload in milestone M3. Milestones are a proposed build order and direct video upload stays in the MVP. Noted for clarity. |
| RN-8 | 12.1 | The status legend is defined relative to Section 03 v1.0 and v1.1, and statuses were not recalculated for v1.2. Rows changed in v1.2 show Revised, New, or Confirmed. The change logs in 14.3 and 14.4 record each change. |

---

## 14. Original Change Logs

Section numbers in these logs refer to the numbering of the source documents.

### 14.1 Section 01: Product Overview (v1.0 → v1.1)

| # | Section | Change | Status |
|---|---|---|---|
| 1 | 1.1, 1.4, 1.6 | Terminology unified: Free Mode → **Client Free** | Editorial |
| 2 | 1.2 | Problem statement labeled as assumptions to validate with real coaches | Proposed |
| 3 | 1.4 | Goal 7 renamed from Accessibility to **Simplicity and Mobile-First Experience** (revert if WCAG-level accessibility was intended) | Proposed |
| 4 | 1.7, 1.10 | Paid subscriptions are out of scope whether mandatory or optional | Proposed |
| 5 | 1.6, 1.8, 1.10 | UI language: **Arabic only (RTL)**; English and language switching are out of the MVP | Confirmed |
| 6 | 1.10 | Added email notifications and workout reminders, aligned with the MVP Scope document | Proposed |
| 7 | 1.11–1.13 | Added Constraints, Success Criteria, Glossary | Proposed |
| 8 | 1.9, 1.14 | Account recovery and non-Egyptian phone numbers listed as open decisions | Open |

### 14.2 Section 02: User Roles & Personas (v1.0 → v1.1)

| # | Section | Change | Status |
|---|---|---|---|
| 1 | 2.2.1, 2.5, 2.6 | Owner sees client account data only, never workout data; administrative actions are logged in the Audit Log | Confirmed |
| 2 | 2.3.1 | Removed the contradictory 'end any active relationship' feature from Client Free | Proposed |
| 3 | 2.2.2, 2.2.3, 2.5 | Account deletion is direct with confirmation (no request step); Coach gets own-account settings and deletion | Proposed (aligns with the confirmed rule that users delete their own accounts) |
| 4 | 2.2.2 | Coach cannot edit client performance records ('by default' removed) | Proposed |
| 5 | 2.2.1 | Removed 'Activate' (no activation state exists) | Proposed |
| 6 | 2.3.2, 2.4 | Removed the communication goal; there is no communication feature in the MVP | Proposed |
| 7 | 2.1, 2.3.1, 2.5, 2.6 | Added Visitor, pending Join Request indicator, and new access principles | Proposed |
| 8 | 2.4 | Added context-of-use assumptions to personas | Proposed |
| 9 | 2.8 | Open questions reorganized and extended | Open |

### 14.3 Section 03: Functional Requirements (v1.0 → v1.1)

| # | Change | Status |
|---|---|---|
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

### 14.4 Section 03: Functional Requirements (v1.1 → v1.2)

| # | Change | Status |
|---|---|---|
| 1 | Account recovery is Owner-assisted: the Owner sets a temporary password after verifying the user, any Owner-set password forces a change at first login, and the Owner reset screen moves to M1 | Confirmed |
| 2 | Phone numbers: Egyptian mobile numbers only, stored in one canonical international format | Confirmed |
| 3 | Coach Code: random, regenerated by the Owner; the Client sees the Coach's name on validation and the Coach sees the Client's name and phone on the request | Confirmed |
| 4 | Join Requests: Client cancellation, automatic expiry after 14 days with notification, 3 requests per day, 7 days before re-requesting after a rejection | Confirmed |
| 5 | Schedules: the Coach-assigned schedule is removed when the relationship ends; the personal schedule is frozen while With Coach and restored afterwards; one active personal schedule; override rules R1 to R5; the week starts on Saturday | Confirmed |
| 6 | Tracking: fields per exercise type, kg and km units, logging for today and the previous 7 days | Confirmed |
| 7 | Accounts: client deactivation ends the relationship; account settings; no phone change by users; deletion is immediate and backups are kept 30 days | Confirmed |
| 8 | Default rate limits for login, registration, code validation, and Join Requests | Confirmed |
| 9 | The Owner cannot see Coach templates or assigned schedules; inappropriate public content is handled by editing it | Confirmed |
| 10 | Open decisions: only media storage and dashboard content remain (3.15) | Open |

---

## Appendix A. Glossary

| Term | Meaning |
|---|---|
| Owner | Platform owner and administrator. |
| Coach | Independent trainer with a private workspace and their own clients. |
| Client Free | Client with no coach; uses the Public Exercise Library and personal schedules. |
| Client With Coach | Client linked to exactly one coach; follows the coach-assigned schedule. |
| Coach Code | Unique fixed code per coach, generated and managed by the Owner. |
| Join Request | Request created by a client using a Coach Code; the coach accepts or rejects it. |
| Public Exercise Library | Shared exercise library managed by the Owner. |
| Private Exercise Library | A coach's own exercise library, view-only for the Owner. |
| Workout Template | Reusable coach-created plan; assigning it creates an independent copy. |
| Workout Schedule | A plan a client follows, either personal (Client Free) or assigned by the coach. |

---

**End of FitGolden Master PRD**
