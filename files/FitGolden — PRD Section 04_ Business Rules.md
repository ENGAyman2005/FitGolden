# FitGolden — PRD Section 04: Business Rules

**Version:** 1.0 · **Status:** Draft · **Date:** November 2026 · **Parent Document:** FitGolden — Product Requirements Document (FitGolden_Master_PRD.md)

---

## Table of Contents

1. [Document Information and Purpose](#1-document-information-and-purpose)
2. [Method, Sources, and Rule Status](#2-method-sources-and-rule-status)
3. [Rule Format and ID Convention](#3-rule-format-and-id-convention)
4. [Business Rules](#4-business-rules)
   - [4.1 Authentication & Account Rules](#41-authentication--account-rules)
   - [4.2 Roles & Access Control Rules](#42-roles--access-control-rules)
   - [4.3 Coach Codes & Join Request Rules](#43-coach-codes--join-request-rules)
   - [4.4 Coach-Client Relationship Rules](#44-coach-client-relationship-rules)
   - [4.5 Exercise Library & Media Rules](#45-exercise-library--media-rules)
   - [4.6 Workout Template Rules](#46-workout-template-rules)
   - [4.7 Workout Schedule Rules](#47-workout-schedule-rules)
   - [4.8 Workout Tracking Rules](#48-workout-tracking-rules)
   - [4.9 Progress & History Rules](#49-progress--history-rules)
   - [4.10 Notification Rules](#410-notification-rules)
   - [4.11 Account Deletion & Deactivation Rules](#411-account-deletion--deactivation-rules)
   - [4.12 Security & Abuse Prevention Rules](#412-security--abuse-prevention-rules)
   - [4.13 Audit Log Rules](#413-audit-log-rules)
5. [Coverage Analysis](#5-coverage-analysis)
6. [Open Decisions & Unresolved Issues](#6-open-decisions--unresolved-issues)
7. [Rule Statistics](#7-rule-statistics)

---

## 1. Document Information and Purpose

This document identifies and records the business rules that govern how FitGolden operates. Business rules define the conditions, restrictions, validations, and decisions the system must always respect, regardless of user interface or technical implementation.

Functional Requirements (Master PRD, Section 12) describe what the system must do. Business Rules describe the conditions and constraints that govern how it behaves. The rules below were extracted from the requirements, not copied from them. Each rule points back to the requirement IDs it comes from.

This document is a business analysis. It contains no database design, API design, implementation detail, UI design, storage provider choice, or new product feature.

---

## 2. Method, Sources, and Rule Status

### 2.1 Sources and precedence

1. The whole Master PRD was read before writing.
2. Section 12 (Functional Requirements, from Section 03 v1.2) is the primary reference for the latest decisions.
3. Decisions marked Closed or Confirmed in Section 12 and 13.3 are respected and not reopened.
4. Open questions in Sections 13.1 and 13.2 (from Sections 01 and 02) were checked against Section 13.3 before use. Where they were already closed, the closing requirement was used.
5. A gap is recorded as an **Open Decision**. No rule was invented to fill a gap.

### 2.2 Rule status

| Status | Meaning |
|---|---|
| **Confirmed** | Explicitly established in the latest PRD. |
| **Proposed** | Suggested in the PRD but not formally confirmed. |
| **Derived** | A necessary logical consequence of confirmed requirements. The source requirements are named and no new behavior is introduced. |
| **Open Decision** | Cannot be finalized from the current PRD. |

### 2.3 How statuses were assigned

Statuses follow the status column of the Master PRD:

- Requirements marked **Base** or **Confirmed** give **Confirmed** rules.
- Requirements marked **New** give **Proposed** rules.
- Requirements marked **Revised** give **Proposed** rules, except where the revision only applies a requirement that is itself Confirmed (for example, LIB-02 and LIB-07 apply LIB-11). In that case the rule is **Confirmed** and the link is named.
- Requirements marked **Open**, and behavior the PRD does not specify, give **Open Decision**.
- Where a requirement has priority Should Have, the rule status shows it in brackets, for example **Proposed (Should Have)**. Audit Log rules keep the priority and status of AUDIT-01 to AUDIT-03.
- Default values (limits, periods) are kept as the PRD states them, as configurable defaults.

---

## 3. Rule Format and ID Convention

Every rule uses this format:

> **BR-XXX-000 — Title**
> - **Rule:** the governing statement.
> - **Condition:** when it applies.
> - **Expected Behavior:** what the system must do.
> - **Exception:** exceptions, or what the PRD leaves unspecified.
> - **Related Requirements:** source requirement IDs.
> - **Status:** Confirmed, Proposed, Derived, or Open Decision.

| Prefix | Module |
|---|---|
| BR-AUTH | Authentication & Account |
| BR-ROLE | Roles & Access Control |
| BR-REL | Coach Codes, Join Requests, and Relationships |
| BR-LIB | Exercise Library & Media |
| BR-WORKOUT | Workout Templates |
| BR-SCHEDULE | Workout Schedules |
| BR-TRACK | Workout Tracking |
| BR-PROGRESS | Progress & History |
| BR-NOTIF | Notifications |
| BR-ACCOUNT | Account Deletion & Deactivation |
| BR-SEC | Security & Abuse Prevention |
| BR-AUDIT | Audit Log |

Where the same rule would appear in two modules, it is defined once and the other module refers to it.

---

## 4. Business Rules

### 4.1 Authentication & Account Rules

Account role assignment is defined in BR-ROLE-001.

**BR-AUTH-001 — Public Client Registration**
- **Rule:** A Visitor can create a Client account without an invitation by providing Full Name, Phone Number, and Password.
- **Condition:** A Visitor submits the registration form.
- **Expected Behavior:** The system creates the account when the submission passes phone validation (BR-AUTH-002, BR-AUTH-003), CAPTCHA, and rate limits (BR-SEC-001, BR-SEC-004). A Coach Code is not part of registration; it is used later through a Join Request (BR-REL-007).
- **Exception:** None specified.
- **Related Requirements:** AUTH-01, AUTH-02, AUTH-05.
- **Status:** Confirmed.

**BR-AUTH-002 — Egyptian Mobile Number Validation and Normalization**
- **Rule:** Only Egyptian mobile numbers are accepted, and every number is normalized to one canonical international format before it is used.
- **Condition:** A phone number is submitted for registration, Coach account creation, or login.
- **Expected Behavior:** Accept numbers starting with 010, 011, 012, or 015 followed by 8 digits, in local or +20 form, and reject all others. Convert Arabic-Indic digits to standard digits. Use the normalized (+20) value for validation, uniqueness checks, and login.
- **Exception:** None in the MVP. Other countries can be allowed later by changing validation rules only.
- **Related Requirements:** AUTH-03, AUTH-19.
- **Status:** Confirmed.

**BR-AUTH-003 — Phone Number Uniqueness Across Roles**
- **Rule:** A phone number belongs to one account only, across all roles.
- **Condition:** A registration or Coach account creation uses a normalized number that already belongs to an account.
- **Expected Behavior:** The system must reject the attempt as a duplicate.
- **Exception:** None specified. Registration necessarily reveals that a number is registered; the accepted risk is mitigated by CAPTCHA and rate limiting (BR-SEC-001, BR-SEC-002).
- **Related Requirements:** AUTH-03, AUTH-09, AUTH-23, SEC-05.
- **Status:** Confirmed.

**BR-AUTH-004 — No Client-to-Coach Conversion**
- **Rule:** A Client account cannot be converted into a Coach account in the MVP.
- **Condition:** The Owner needs a Coach account for a phone number that already belongs to a Client.
- **Expected Behavior:** The Owner must use another phone number, or the Client must first delete their account and lose their history.
- **Exception:** None specified.
- **Related Requirements:** AUTH-23.
- **Status:** Proposed.

**BR-AUTH-005 — Default Client State**
- **Rule:** Every new Client starts as Client Free and is never linked to a Coach automatically.
- **Condition:** A Client account is created.
- **Expected Behavior:** The state is Client Free. A relationship exists only after an accepted Join Request (BR-REL-022).
- **Exception:** None.
- **Related Requirements:** AUTH-04, AUTH-05.
- **Status:** Confirmed.

**BR-AUTH-006 — No Mandatory Verification**
- **Rule:** The MVP does not require SMS or email OTP or verification.
- **Condition:** Registration, use of Free features, Join Request submission, or login.
- **Expected Behavior:** None of these depends on OTP or verification. Abuse is handled by the rules in 4.12.
- **Exception:** None.
- **Related Requirements:** AUTH-06, SEC-14.
- **Status:** Confirmed.

**BR-AUTH-007 — Client Accounts Created by Self-Registration Only**
- **Rule:** The Owner does not create Client accounts in the MVP.
- **Condition:** Owner administration of accounts.
- **Expected Behavior:** Client accounts come from self-registration (BR-AUTH-001).
- **Exception:** None specified.
- **Related Requirements:** AUTH-01; Master PRD 10.1 (Restrictions).
- **Status:** Proposed.

**BR-AUTH-008 — Coach Accounts Created Only by Owner**
- **Rule:** Coaches cannot register themselves. Only the Owner creates Coach accounts.
- **Condition:** A Coach account is needed.
- **Expected Behavior:** The Owner provides Coach Name, Phone Number, and Initial Password. The phone number is subject to BR-AUTH-002 and BR-AUTH-003. The Owner gives the credentials to the Coach, who logs in with them.
- **Exception:** None.
- **Related Requirements:** AUTH-07, AUTH-08, AUTH-09, AUTH-10.
- **Status:** Confirmed.

**BR-AUTH-009 — Temporary Passwords and First-Login Change**
- **Rule:** Any password set by the Owner (a new Coach account or a password reset) is temporary.
- **Condition:** A user logs in for the first time with an Owner-set password.
- **Expected Behavior:** The user must choose a new password at first login, so the Owner never knows the final password.
- **Exception:** None.
- **Related Requirements:** AUTH-11, AUTH-17, OWNER-08.
- **Status:** Confirmed.

**BR-AUTH-010 — Login and Logout**
- **Rule:** All users log in with phone number and password. The system identifies the role and sends the user to the matching dashboard.
- **Condition:** A login is submitted for an account that is eligible to log in (BR-AUTH-017).
- **Expected Behavior:** On valid credentials the Owner goes to the Owner Dashboard, the Coach to the Coach Dashboard, and the Client to the Client Dashboard. Logging out invalidates the active session or token.
- **Exception:** None.
- **Related Requirements:** AUTH-12, AUTH-13, AUTH-14.
- **Status:** Confirmed.

**BR-AUTH-011 — Generic Login Errors**
- **Rule:** Invalid logins are rejected with a generic message.
- **Condition:** A login uses invalid credentials.
- **Expected Behavior:** The message does not reveal whether the phone number is registered.
- **Exception:** The duplicate-number check at registration (BR-AUTH-003) necessarily reveals that a number is registered.
- **Related Requirements:** AUTH-15, SEC-13.
- **Status:** Proposed.

**BR-AUTH-012 — Password Change by Users**
- **Rule:** An authenticated user can change their password only after providing the current password.
- **Condition:** A user requests a password change.
- **Expected Behavior:** The change is rejected unless the current password is correct.
- **Exception:** None specified.
- **Related Requirements:** AUTH-16.
- **Status:** Confirmed.

**BR-AUTH-013 — Session Invalidation on Password Change**
- **Rule:** Changing a password invalidates the user's other active sessions and tokens.
- **Condition:** A password change succeeds.
- **Expected Behavior:** The user's other active sessions and tokens end.
- **Exception:** Handling of the current session is not specified.
- **Related Requirements:** AUTH-22.
- **Status:** Proposed.

**BR-AUTH-014 — Password Storage**
- **Rule:** Passwords are never stored in plain text.
- **Condition:** A password is stored or verified.
- **Expected Behavior:** Secure password hashing is used.
- **Exception:** None.
- **Related Requirements:** AUTH-18, SEC-11.
- **Status:** Confirmed.

**BR-AUTH-015 — Password Policy**
- **Rule:** Passwords must meet a policy with a minimum length and rejection of very common passwords.
- **Condition:** A password is set or changed.
- **Expected Behavior:** Passwords that fail the policy are rejected.
- **Exception:** The exact values are set in security design and are not specified in the PRD.
- **Related Requirements:** AUTH-21.
- **Status:** Proposed.

**BR-AUTH-016 — Owner-Assisted Account Recovery**
- **Rule:** Account recovery is Owner-assisted only in the MVP.
- **Condition:** A user forgets their password.
- **Expected Behavior:** The user contacts the Owner outside the app. The Owner verifies the user by contacting the registered phone number and sets a temporary password (BR-AUTH-009). The reset ends the user's active sessions and is recorded in the Audit Log (BR-AUDIT-001).
- **Exception:** The Owner's own account is recovered with a server-side command, not through the application.
- **Related Requirements:** AUTH-17, AUTH-11, OWNER-08.
- **Status:** Confirmed.

**BR-AUTH-017 — Account Status and Login Eligibility**
- **Rule:** Only an active account can log in.
- **Condition:** A login is attempted on a deactivated or deleted account.
- **Expected Behavior:** A deactivated Coach or Client cannot log in. A deleted account can no longer be accessed. The effect applies to already logged-in users immediately (BR-ROLE-005).
- **Exception:** None specified.
- **Related Requirements:** ACCOUNT-03, ACCOUNT-09, ACCOUNT-19, ROLE-07.
- **Status:** Derived (from ACCOUNT-03, ACCOUNT-09, ACCOUNT-19).

**BR-AUTH-018 — Account Settings**
- **Rule:** Users can change their name and password and delete their account. They cannot change their phone number in the MVP.
- **Condition:** A user opens account settings.
- **Expected Behavior:** Phone number changes are not offered to users.
- **Exception:** Known limitation: a lost number makes recovery hard.
- **Related Requirements:** ACCOUNT-20.
- **Status:** Confirmed.

**BR-AUTH-019 — Initial Owner Account and Number of Owner Accounts**
- **Rule:** Not specified in the PRD.
- **Condition:** Platform setup and Owner account provisioning.
- **Expected Behavior:** Cannot be determined. How the first Owner account is created, whether more than one Owner can exist, and how the only Owner account is protected are open. ACCOUNT-18 and AUTH-17 touch on this only partly.
- **Exception:** Not applicable.
- **Related Requirements:** ACCOUNT-18, AUTH-17; Master PRD 13.2 item 7.
- **Status:** Open Decision.

### 4.2 Roles & Access Control Rules

**BR-ROLE-001 — Single Role and Client States**
- **Rule:** Every account has exactly one role: Owner, Coach, or Client. Client Free and Client With Coach are states of a Client account, not roles.
- **Condition:** Any account.
- **Expected Behavior:** The role is assigned at account creation (Client by registration, Coach by the Owner). The Client Dashboard reflects the state.
- **Exception:** None.
- **Related Requirements:** ROLE-01, ROLE-02, ROLE-04.
- **Status:** Confirmed.

**BR-ROLE-002 — Server-Controlled Client State**
- **Rule:** A Client cannot set their own state.
- **Condition:** Any change of Client state.
- **Expected Behavior:** The state changes only through relationship events: acceptance and termination.
- **Exception:** None specified.
- **Related Requirements:** ROLE-08.
- **Status:** Proposed.

**BR-ROLE-003 — Backend Authorization**
- **Rule:** All protected actions are authorized by the backend. Hiding pages or buttons is not security.
- **Condition:** Any protected action or API request.
- **Expected Behavior:** Unauthorized requests are rejected, including direct API calls.
- **Exception:** None.
- **Related Requirements:** ROLE-05, SEC-10.
- **Status:** Confirmed.

**BR-ROLE-004 — Visitor Boundary**
- **Rule:** An unauthenticated Visitor can only register and log in.
- **Condition:** A request from an unauthenticated user.
- **Expected Behavior:** Access to any other content, including the Public Exercise Library, is refused.
- **Exception:** None specified.
- **Related Requirements:** ROLE-06; Master PRD 9.1 and 10.5.
- **Status:** Proposed.

**BR-ROLE-005 — Immediate Effect on Active Sessions**
- **Rule:** Deactivation, deletion, and relationship termination take effect on every request.
- **Condition:** One of these events occurs while the affected user is logged in.
- **Expected Behavior:** Authorization is checked per request, not only at login, so access ends immediately.
- **Exception:** None specified.
- **Related Requirements:** ROLE-07, REL-23.
- **Status:** Proposed.

**BR-ROLE-006 — Role-Based Workspaces**
- **Rule:** Each role has a separate dashboard and workspace, and the Client Dashboard shows features according to the Client's state.
- **Condition:** A user opens their workspace.
- **Expected Behavior:** Owner, Coach, and Client each see only their own workspace. A Client sees Client Free or Client With Coach features by state.
- **Exception:** None.
- **Related Requirements:** ROLE-03, ROLE-04, AUTH-13, CLIENT-01, OWNER-01.
- **Status:** Confirmed.

**BR-ROLE-007 — Coach Workspace Isolation**
- **Rule:** A Coach accesses only their own workspace, private library, templates, and Clients.
- **Condition:** A Coach requests data that belongs to another Coach.
- **Expected Behavior:** The request is refused.
- **Exception:** None.
- **Related Requirements:** COACH-01, COACH-07, LIB-08, WORKOUT-06.
- **Status:** Confirmed.

**BR-ROLE-008 — Coach Access Limited to Active Relationships**
- **Rule:** A Coach can access a Client's coaching data (schedules, performance records, weights, history, progress) only while the relationship with that Coach is active.
- **Condition:** A Coach requests data of a Client.
- **Expected Behavior:** Access is allowed only for own active Clients and ends immediately when the relationship ends (BR-REL-027).
- **Exception:** The Client's name and phone number are visible on a pending Join Request (BR-REL-015).
- **Related Requirements:** COACH-02, COACH-06, REL-23, TRACK-14, TRACK-18, PROGRESS-04.
- **Status:** Confirmed.

**BR-ROLE-009 — Client Data Ownership and Isolation**
- **Rule:** A Client accesses only their own profile, schedules, and performance records, and retains their own workout history.
- **Condition:** A Client requests data of another Client.
- **Expected Behavior:** The request is refused.
- **Exception:** None.
- **Related Requirements:** CLIENT-03, CLIENT-04, TRACK-07, PROGRESS-05.
- **Status:** Confirmed.

**BR-ROLE-010 — Owner Access Limited to Account Data**
- **Rule:** The Owner can view Client account data only: name, phone number, account status, client state, linked coach, and registration date.
- **Condition:** The Owner views a Client, a Coach, or a Coach's content.
- **Expected Behavior:** The Owner never sees workout data (schedules, performance logs, weights, progress) and cannot see Coach templates or Coach-assigned schedules. Private Libraries are visible read-only (BR-LIB-004).
- **Exception:** None.
- **Related Requirements:** OWNER-07, OWNER-09.
- **Status:** Confirmed.

**BR-ROLE-011 — Owner Administrative Scope and Relationship Boundary**
- **Rule:** The Owner administers the platform but is not automatically part of any Coach-Client relationship.
- **Condition:** Owner administration.
- **Expected Behavior:** The Owner manages Coach accounts, Client accounts, Coach Codes, and the Public Library, and can administratively terminate relationships (BR-REL-025). This access is not a Coach's access to Client workout data.
- **Exception:** None.
- **Related Requirements:** OWNER-02, OWNER-03, OWNER-04, REL-21; Master PRD 10.1 (Restrictions).
- **Status:** Confirmed.

**BR-ROLE-012 — State-Based Client Capabilities**
- **Rule:** A Client's capabilities depend on their state.
- **Condition:** A Client acts while Client Free or Client With Coach.
- **Expected Behavior:** Client Free can create a personal schedule (BR-SCHEDULE-012) and submit a Join Request (BR-REL-007). Client With Coach follows the assigned schedule, cannot create a personal schedule (BR-SCHEDULE-011), and cannot submit a Join Request (BR-REL-007).
- **Exception:** None.
- **Related Requirements:** CLIENT-02, ROLE-04, SCHEDULE-13, REL-10.
- **Status:** Derived (from SCHEDULE-13 and REL-10).

---

### 4.3 Coach Codes & Join Request Rules

**BR-REL-001 — Coach Code Uniqueness and Ownership**
- **Rule:** Every Coach has a unique, random Coach Code generated by an Owner action.
- **Condition:** A Coach Code is generated.
- **Expected Behavior:** The code is unique, uses readable characters, and is not derived from the Coach's name (example format: FG-7K4M2Q).
- **Exception:** When the code is generated relative to Coach account creation is not specified.
- **Related Requirements:** REL-01.
- **Status:** Confirmed.

**BR-REL-002 — Coach Code Stability**
- **Rule:** A Coach Code stays fixed during normal operation, and Coaches cannot change it.
- **Condition:** A Coach tries to change their own code.
- **Expected Behavior:** The change is refused. Only the Owner can regenerate a code (BR-REL-003).
- **Exception:** Regeneration by the Owner.
- **Related Requirements:** REL-02, REL-07.
- **Status:** Confirmed.

**BR-REL-003 — Coach Code Regeneration**
- **Rule:** The Owner can regenerate a Coach's code.
- **Condition:** The Owner regenerates a code, for example in response to misuse.
- **Expected Behavior:** The old code stops working immediately. Pending Join Requests made with the old code stay valid. Existing relationships are unaffected. The Coach sees the new code on their dashboard. The regeneration is recorded in the Audit Log (BR-AUDIT-001).
- **Exception:** None specified.
- **Related Requirements:** REL-07, SEC-08.
- **Status:** Confirmed.

**BR-REL-004 — Coach Code Validation**
- **Rule:** A code is usable only if the code exists, its Coach account exists, the Coach is active, and the code is currently usable.
- **Condition:** A Client enters a Coach Code.
- **Expected Behavior:** If all conditions hold, the system shows the Coach's name before the Client sends the request. Otherwise BR-REL-005 applies.
- **Exception:** None.
- **Related Requirements:** REL-03.
- **Status:** Confirmed.

**BR-REL-005 — Invalid Code Handling**
- **Rule:** Invalid or inactive codes are rejected without creating a Join Request.
- **Condition:** A code fails BR-REL-004.
- **Expected Behavior:** The response is one generic message that does not reveal whether the code exists or the Coach is inactive.
- **Exception:** None specified.
- **Related Requirements:** REL-04, SEC-13.
- **Status:** Proposed.

**BR-REL-006 — Coach Code Availability During Deactivation and Deletion**
- **Rule:** A deactivated Coach's code stays associated with the account but is unusable until reactivation. A deleted Coach's code is revoked.
- **Condition:** The Coach is deactivated, reactivated, or permanently deleted.
- **Expected Behavior:** The code is unusable while the Coach is deactivated, usable again after reactivation, and never usable after deletion.
- **Exception:** None.
- **Related Requirements:** REL-05, REL-06, ACCOUNT-14.
- **Status:** Confirmed.

**BR-REL-007 — Join Request Eligibility**
- **Rule:** Only a Client Free can submit a Join Request.
- **Condition:** The Client has an active Coach relationship or already has a pending Join Request.
- **Expected Behavior:** The system rejects the new request.
- **Exception:** A cancelled or expired request does not count as pending (BR-REL-008).
- **Related Requirements:** REL-08, REL-09, REL-10, REL-26, REL-27.
- **Status:** Confirmed.

**BR-REL-008 — One Pending Join Request per Client**
- **Rule:** A Client has at most one pending Join Request.
- **Condition:** The Client already has a pending request.
- **Expected Behavior:** Additional requests are rejected until the pending one is no longer pending.
- **Exception:** A request that is Cancelled or Expired is no longer pending.
- **Related Requirements:** REL-09, REL-11, REL-26, REL-27.
- **Status:** Confirmed.

**BR-REL-009 — Join Request Statuses**
- **Rule:** A Join Request has exactly one status: Pending, Accepted, Rejected, Cancelled, or Expired.
- **Condition:** Any Join Request.
- **Expected Behavior:** A new request is Pending. Other statuses follow BR-REL-010.
- **Exception:** The status a request takes when closed because a Coach is deactivated or deleted is not specified (BR-REL-019).
- **Related Requirements:** REL-11, REL-12, REL-15, REL-16, REL-27.
- **Status:** Proposed (REL-11 is Revised; Pending, Accepted, Rejected, and Expired are established by Confirmed requirements, and Cancelled appears in REL-11 only).

**BR-REL-010 — Valid Status Transitions**
- **Rule:** Only a Pending request can change status. Accepted, Rejected, Cancelled, and Expired are final.
- **Condition:** A status change is attempted.
- **Expected Behavior:** Pending to Accepted (Coach accepts, BR-REL-017). Pending to Rejected (Coach rejects, BR-REL-017). Pending to Cancelled (Client cancels, BR-REL-011). Pending to Expired (BR-REL-012). No other transition is specified.
- **Exception:** Closure or removal when a party becomes unavailable (BR-REL-019).
- **Related Requirements:** REL-11, REL-15, REL-16, REL-26, REL-27.
- **Status:** Derived (from REL-15, REL-16, REL-26, REL-27).

**BR-REL-011 — Request Cancellation**
- **Rule:** A Client can cancel their own pending Join Request.
- **Condition:** The request is Pending.
- **Expected Behavior:** The request is Cancelled and the Client may submit a new request, subject to BR-REL-013.
- **Exception:** No notification to the Coach is specified.
- **Related Requirements:** REL-26, REL-11.
- **Status:** Confirmed.

**BR-REL-012 — Automatic Expiration**
- **Rule:** A pending Join Request expires automatically after 14 days (default, configurable).
- **Condition:** 14 days pass while the request is Pending.
- **Expected Behavior:** The status becomes Expired, the Client is notified (BR-NOTIF-005), and the request disappears from the Coach's list.
- **Exception:** The moment the 14 days start counting is not stated.
- **Related Requirements:** REL-27, NOTIF-15.
- **Status:** Confirmed.

**BR-REL-013 — Daily Request Limit**
- **Rule:** A Client can send at most 3 Join Requests per day (default, configurable).
- **Condition:** A Client submits a request beyond the limit.
- **Expected Behavior:** The request is rejected.
- **Exception:** What counts as a day is not specified.
- **Related Requirements:** REL-13, SEC-03.
- **Status:** Confirmed.

**BR-REL-014 — Re-Request After Rejection**
- **Rule:** After a rejection, the same Client cannot send a new request to the same Coach for 7 days (default, configurable).
- **Condition:** A Client resubmits to the same Coach within 7 days of a rejection.
- **Expected Behavior:** The request is rejected.
- **Exception:** No restriction is specified after a cancellation or an expiry, or toward other Coaches.
- **Related Requirements:** REL-30, SEC-07.
- **Status:** Confirmed.

**BR-REL-015 — Coach Visibility of Pending Requests**
- **Rule:** A Coach can view pending Join Requests submitted with their code, including the Client's name and phone number.
- **Condition:** A Coach opens their request list.
- **Expected Behavior:** Only pending requests sent with that Coach's code are shown.
- **Exception:** None specified.
- **Related Requirements:** REL-14, REL-27, COACH-03.
- **Status:** Confirmed.

**BR-REL-016 — Request Processing Authorization**
- **Rule:** A Coach can accept or reject only Join Requests directed to their own code.
- **Condition:** A Coach acts on a request.
- **Expected Behavior:** Actions on requests sent to another Coach are refused.
- **Exception:** None.
- **Related Requirements:** REL-17.
- **Status:** Confirmed.

**BR-REL-017 — Acceptance and Rejection Effects**
- **Rule:** Acceptance creates the relationship. Rejection does not.
- **Condition:** A Coach accepts or rejects a pending request.
- **Expected Behavior:** On acceptance the request becomes Accepted, an active relationship is created, the Client becomes Client With Coach, the Client's active personal schedule is frozen with a clear message (BR-SCHEDULE-014), and the Client is notified. On rejection the request becomes Rejected, no relationship is created, the Client stays Client Free, and the Client is notified.
- **Exception:** Acceptance is subject to BR-REL-018.
- **Related Requirements:** REL-15, REL-16, SCHEDULE-20.
- **Status:** Confirmed (REL-15 is Revised only to apply SCHEDULE-20, which is Confirmed).

**BR-REL-018 — Atomic Acceptance**
- **Rule:** Acceptance is checked and applied in one transaction.
- **Condition:** A Coach accepts a request.
- **Expected Behavior:** The backend verifies that the request is still Pending, the Coach is active, and the Client still exists and is still Client Free. The relationship is created only if all conditions hold. Repeated submissions have no extra effect.
- **Exception:** The outcome shown when verification fails (status or message) is not specified.
- **Related Requirements:** REL-28, ROLE-09.
- **Status:** Proposed.

**BR-REL-019 — Requests When a Party Becomes Unavailable**
- **Rule:** Pending requests do not outlive the availability of either party.
- **Condition:** A Coach is deactivated or deleted, or a Client is deleted, while a request is pending.
- **Expected Behavior:** When a Coach is deactivated or deleted, the pending requests are closed and the Clients are notified (BR-NOTIF-009). When a Client is deleted, their pending request is removed.
- **Exception:** The status label for a "closed" request is not specified.
- **Related Requirements:** REL-29, ACCOUNT-05, ACCOUNT-16.
- **Status:** Proposed.

### 4.4 Coach-Client Relationship Rules

Notifications for relationship events are in 4.10. Account-level effects of deletion and deactivation are in 4.11.

**BR-REL-020 — One Active Coach per Client**
- **Rule:** A Client may have no more than one active Coach relationship at any given time.
- **Condition:** The Client already has an active Coach relationship.
- **Expected Behavior:** The system rejects any attempt to establish another active relationship.
- **Exception:** None specified.
- **Related Requirements:** REL-18, REL-10, REL-28.
- **Status:** Confirmed.

**BR-REL-021 — Concurrent Relationship Enforcement**
- **Rule:** The one-active-coach rule holds under concurrent requests.
- **Condition:** Several requests that could create a relationship for the same Client arrive at the same time.
- **Expected Behavior:** The backend enforces BR-REL-020 so that at most one relationship results.
- **Exception:** None specified.
- **Related Requirements:** ROLE-09, REL-28.
- **Status:** Proposed.

**BR-REL-022 — Establishing a Relationship**
- **Rule:** A relationship is established only when a Coach accepts a pending Join Request.
- **Condition:** A Client enters a Coach Code.
- **Expected Behavior:** Entering a code creates only a Join Request. No link exists until acceptance (BR-REL-017).
- **Exception:** None.
- **Related Requirements:** AUTH-04, AUTH-05, REL-08, REL-15.
- **Status:** Confirmed.

**BR-REL-023 — Termination by Coach**
- **Rule:** A Coach can end an active relationship with one of their Clients without the Client's approval.
- **Condition:** The relationship is active.
- **Expected Behavior:** The relationship ends and BR-REL-026 to BR-REL-029 apply. The Client is notified (BR-NOTIF-006).
- **Exception:** None.
- **Related Requirements:** REL-19, REL-24.
- **Status:** Confirmed.

**BR-REL-024 — Termination by Client**
- **Rule:** A Client With Coach can end the relationship without the Coach's approval.
- **Condition:** The relationship is active.
- **Expected Behavior:** The relationship ends and BR-REL-026 to BR-REL-029 apply.
- **Exception:** Notifying the Coach is Proposed (BR-NOTIF-007).
- **Related Requirements:** REL-20.
- **Status:** Confirmed.

**BR-REL-025 — Administrative Termination by Owner**
- **Rule:** The Owner can administratively terminate any active relationship.
- **Condition:** The Owner terminates a relationship.
- **Expected Behavior:** The relationship ends and BR-REL-026 to BR-REL-029 apply.
- **Exception:** None specified. Notification is Proposed (BR-NOTIF-008).
- **Related Requirements:** REL-21.
- **Status:** Confirmed.

**BR-REL-026 — Client State After Termination**
- **Rule:** When a relationship ends for any reason, the Client returns to Client Free.
- **Condition:** A relationship ends.
- **Expected Behavior:** The Client keeps their workout history, gets their frozen personal schedule back (BR-SCHEDULE-015), and can create a personal schedule if they have none.
- **Exception:** None.
- **Related Requirements:** REL-22, SCHEDULE-14.
- **Status:** Confirmed (REL-22 is Revised only to apply SCHEDULE-20, which is Confirmed).

**BR-REL-027 — Access Revocation After Termination**
- **Rule:** When a relationship ends, the former Coach immediately loses access to the Client's protected data.
- **Condition:** A relationship ends.
- **Expected Behavior:** The former Coach can no longer see the Client's schedules, performance records, weights, history, or progress. The loss of access applies on the next request (BR-ROLE-005).
- **Exception:** None.
- **Related Requirements:** REL-23, TRACK-18, PROGRESS-04.
- **Status:** Confirmed.

**BR-REL-028 — Data Retention After Termination**
- **Rule:** A Client keeps their workout history and performance records after a relationship ends.
- **Condition:** A relationship ends.
- **Expected Behavior:** History stays available to the Client (BR-TRACK-016). The Coach-assigned schedule is removed (BR-REL-029).
- **Exception:** Deleting the Client's own account removes the history (BR-ACCOUNT-003).
- **Related Requirements:** REL-22, TRACK-17, PROGRESS-05.
- **Status:** Confirmed.

**BR-REL-029 — Coach-Assigned Schedule Removal**
- **Rule:** When a relationship ends for any reason, the Coach-assigned schedule and any schedules it replaced are removed from the Client's account.
- **Condition:** A relationship ends, including through Coach deactivation or deletion.
- **Expected Behavior:** The Client keeps only their workout history, which stays readable through the snapshot (BR-TRACK-017).
- **Exception:** None.
- **Related Requirements:** REL-31, SCHEDULE-15, ACCOUNT-07.
- **Status:** Confirmed.

**BR-REL-030 — Relationship Effects of Coach Deactivation and Deletion**
- **Rule:** Deactivating or deleting a Coach ends all of that Coach's active relationships immediately.
- **Condition:** The Owner deactivates or deletes a Coach, or the Coach deletes their own account (BR-ACCOUNT-007).
- **Expected Behavior:** Affected Clients keep their accounts and history and become Client Free (BR-REL-026). Their Coach-assigned schedules are removed (BR-REL-029). Pending requests follow BR-REL-019.
- **Exception:** Whether reactivation restores relationships is covered by BR-ACCOUNT-012.
- **Related Requirements:** ACCOUNT-05, ACCOUNT-06, ACCOUNT-07, ACCOUNT-10, ACCOUNT-11.
- **Status:** Confirmed.

**BR-REL-031 — Relationship Status Determines Access**
- **Rule:** The system keeps the status of each Coach-Client relationship, and that status decides whether access is active or terminated.
- **Condition:** A Coach requests access to a Client's protected data.
- **Expected Behavior:** Access is allowed only while the relationship status is active (BR-ROLE-008). Once terminated, access is refused (BR-REL-027).
- **Exception:** None.
- **Related Requirements:** REL-25, REL-23.
- **Status:** Confirmed.

---

### 4.5 Exercise Library & Media Rules

Storage providers, upload limits, file-size limits, and video processing are technical open decisions and are not defined here (see BR-LIB-019).

**BR-LIB-001 — Public Library Ownership and Management**
- **Rule:** One shared Public Exercise Library exists, and only the Owner manages it.
- **Condition:** A user tries to add, edit, or delete a public exercise.
- **Expected Behavior:** Only the Owner can add, view, edit, and delete (archive, BR-LIB-007) public exercises.
- **Exception:** None.
- **Related Requirements:** LIB-01, LIB-02, OWNER-04.
- **Status:** Confirmed (LIB-02 is Revised only to apply LIB-11, which is Confirmed).

**BR-LIB-002 — Public Library Access**
- **Rule:** Authenticated Clients and Coaches can browse and view public exercises.
- **Condition:** An authenticated Client or Coach opens the Public Library.
- **Expected Behavior:** Access is read-only. A Visitor has no access (BR-ROLE-004).
- **Exception:** None.
- **Related Requirements:** LIB-03, LIB-04.
- **Status:** Confirmed.

**BR-LIB-003 — Private Library Ownership and Isolation**
- **Rule:** Each Coach has a separate Private Exercise Library that only that Coach manages.
- **Condition:** A user tries to view or change a Private Library.
- **Expected Behavior:** The owning Coach can add, view, edit, and delete (archive) their exercises. Another Coach cannot view or manage it.
- **Exception:** Read-only Owner access (BR-LIB-004).
- **Related Requirements:** LIB-06, LIB-07, LIB-08, COACH-04.
- **Status:** Confirmed (LIB-07 is Revised only to apply LIB-11, which is Confirmed).

**BR-LIB-004 — Owner Read-Only Access to Private Libraries**
- **Rule:** The Owner can view Coach Private Libraries without modifying them.
- **Condition:** The Owner opens a Private Library.
- **Expected Behavior:** The Owner cannot add, modify, or delete exercises there.
- **Exception:** None.
- **Related Requirements:** LIB-09, OWNER-05, OWNER-06.
- **Status:** Confirmed.

**BR-LIB-005 — Exercise Source and Attributes**
- **Rule:** The system distinguishes public exercises from coach-owned private exercises, and every exercise stores a name, a description, media, and an exercise type.
- **Condition:** An exercise is created or displayed.
- **Expected Behavior:** The source (public or private) is always known. The exercise type is one of the four types in BR-TRACK-001.
- **Exception:** Further attributes are defined in detailed design.
- **Related Requirements:** LIB-05, LIB-10.
- **Status:** Confirmed.

**BR-LIB-006 — Coach Use of Public Library Exercises**
- **Rule:** A Coach can use Public Library exercises directly when building templates, alongside their own private exercises.
- **Condition:** A Coach builds a template (BR-WORKOUT-003).
- **Expected Behavior:** Public exercises are selected directly. Archived exercises are not available for new use (BR-LIB-007).
- **Exception:** None.
- **Related Requirements:** WORKOUT-04, LIB-04.
- **Status:** Confirmed.

**BR-LIB-007 — Exercise Archiving**
- **Rule:** Deleting an exercise, public or private, archives it.
- **Condition:** An authorized user deletes an exercise.
- **Expected Behavior:** The exercise disappears from library lists and from selection for new use. It stays in existing templates, assigned schedules, and history.
- **Exception:** Physical removal under BR-LIB-009. Whether an archived exercise stays in Client Free personal schedules is not stated.
- **Related Requirements:** LIB-02, LIB-07, LIB-11.
- **Status:** Confirmed.

**BR-LIB-008 — Live Edits to Exercises**
- **Rule:** Edits to an exercise's name, description, or media apply live everywhere the exercise is used.
- **Condition:** An authorized user edits an exercise already used in templates or schedules.
- **Expected Behavior:** Templates and schedules show the edited content. Historical records keep their stored name and type (BR-TRACK-017).
- **Exception:** None.
- **Related Requirements:** LIB-12, TRACK-19.
- **Status:** Confirmed.

**BR-LIB-009 — Physical Deletion Conditions**
- **Rule:** An archived exercise is physically removed only when nothing references it, or when its owning account is permanently deleted.
- **Condition:** An exercise is archived, or its owning account is deleted.
- **Expected Behavior:** Physical removal happens only under these two conditions. History stays readable through the snapshot (BR-TRACK-017).
- **Exception:** Whether history records count as references is not stated.
- **Related Requirements:** LIB-13, TRACK-19.
- **Status:** Confirmed.

**BR-LIB-010 — Public Content Moderation**
- **Rule:** Inappropriate content in a public exercise is handled by the Owner editing it.
- **Condition:** A public exercise contains inappropriate content.
- **Expected Behavior:** The Owner edits it and the edit applies live (BR-LIB-008). Forced deletion of a referenced exercise is not provided.
- **Exception:** None.
- **Related Requirements:** LIB-14, LIB-12.
- **Status:** Confirmed.

**BR-LIB-011 — Supported Media Types**
- **Rule:** Exercises support images and videos.
- **Condition:** Media is attached to an exercise.
- **Expected Behavior:** Both images and videos are accepted as exercise media.
- **Exception:** None.
- **Related Requirements:** MEDIA-01, MEDIA-02.
- **Status:** Confirmed.

**BR-LIB-012 — Direct Upload Authorization**
- **Rule:** Authorized users can upload images and videos directly: the Owner to the Public Library, each Coach to their own Private Library.
- **Condition:** A user uploads media.
- **Expected Behavior:** Uploads are accepted only into a library the user manages. Direct image upload arrives in M1 and direct video upload in M3. Direct video upload remains part of the MVP.
- **Exception:** None.
- **Related Requirements:** MEDIA-02, MEDIA-03.
- **Status:** Confirmed.

**BR-LIB-013 — External Media Links**
- **Rule:** External image and video links are supported.
- **Condition:** A user adds a link instead of uploading a file.
- **Expected Behavior:** The link is accepted as exercise media, subject to BR-LIB-014.
- **Exception:** None.
- **Related Requirements:** MEDIA-04.
- **Status:** Confirmed.

**BR-LIB-014 — External Link Safety**
- **Rule:** Only https links are accepted, and they are validated and displayed safely.
- **Condition:** An external link is submitted or displayed.
- **Expected Behavior:** Non-https links are rejected. Untrusted content is not embedded arbitrarily.
- **Exception:** None specified.
- **Related Requirements:** MEDIA-04.
- **Status:** Proposed.

**BR-LIB-015 — Media Follows Exercise Permissions**
- **Rule:** Exercise media follows the ownership and access permissions of its exercise.
- **Condition:** A Client or Coach views an exercise or schedule.
- **Expected Behavior:** Available media is shown to users who may see the exercise.
- **Exception:** Private media access is further restricted by BR-LIB-016.
- **Related Requirements:** MEDIA-05, MEDIA-06.
- **Status:** Confirmed.

**BR-LIB-016 — Private Media Access**
- **Rule:** Files of a private exercise are served only to authorized users.
- **Condition:** A user requests a file of a private exercise.
- **Expected Behavior:** Allowed for the owning Coach, the Owner (read-only), and Clients with an active relationship whose assigned schedule includes the exercise. File URLs must not be public or guessable.
- **Exception:** None specified.
- **Related Requirements:** MEDIA-08.
- **Status:** Proposed.

**BR-LIB-017 — Upload Validation**
- **Rule:** Uploads are validated on the server for file type and size.
- **Condition:** A file is uploaded.
- **Expected Behavior:** Files that fail validation are rejected.
- **Exception:** The accepted types and size limits are not specified.
- **Related Requirements:** MEDIA-09.
- **Status:** Proposed.

**BR-LIB-018 — Storage Quota per Coach**
- **Rule:** A storage quota applies per Coach.
- **Condition:** A Coach's stored media reaches the quota.
- **Expected Behavior:** Further storage is limited by the quota.
- **Exception:** The quota value is not set.
- **Related Requirements:** MEDIA-10.
- **Status:** Proposed (Should Have).

**BR-LIB-019 — Media Storage, Upload Limits, Video Processing, and Delivery**
- **Rule:** Not specified in the PRD.
- **Condition:** Technical planning of media.
- **Expected Behavior:** Cannot be determined. These remain technical open decisions.
- **Exception:** Not applicable.
- **Related Requirements:** MEDIA-07, MEDIA-03; Master PRD 13.3 (OPEN-11).
- **Status:** Open Decision.

### 4.6 Workout Template Rules

**BR-WORKOUT-001 — Template Ownership and Isolation**
- **Rule:** Each template belongs to the Coach who created it.
- **Condition:** A user tries to access a template.
- **Expected Behavior:** Only the owning Coach can access it. Another Coach cannot, and the Owner cannot see templates (BR-ROLE-010).
- **Exception:** None.
- **Related Requirements:** WORKOUT-01, WORKOUT-02, WORKOUT-06, OWNER-09.
- **Status:** Confirmed.

**BR-WORKOUT-002 — Template Management**
- **Rule:** A Coach can create, view, edit, and delete their own templates.
- **Condition:** A Coach manages their templates.
- **Expected Behavior:** Changes affect only the template (BR-WORKOUT-008).
- **Exception:** None.
- **Related Requirements:** WORKOUT-03, COACH-05.
- **Status:** Confirmed.

**BR-WORKOUT-003 — Eligible Exercises**
- **Rule:** Template exercises come from the Public Library and the Coach's own Private Library.
- **Condition:** A Coach adds an exercise to a template.
- **Expected Behavior:** Exercises from these two sources can be selected. Archived exercises cannot be selected for new use (BR-LIB-007).
- **Exception:** None.
- **Related Requirements:** WORKOUT-04, LIB-11.
- **Status:** Confirmed.

**BR-WORKOUT-004 — Template Configuration**
- **Rule:** A Coach defines the workout structure and targets in a template.
- **Condition:** A Coach edits a template.
- **Expected Behavior:** Targets are sets, repetitions, and target weights where applicable.
- **Exception:** Targets for Bodyweight, Duration, and Distance exercises are not specified.
- **Related Requirements:** WORKOUT-05.
- **Status:** Confirmed.

**BR-WORKOUT-005 — Template Weekly Structure**
- **Rule:** A template defines a weekly structure: days and, for each day, exercises with targets.
- **Condition:** A template is created or assigned.
- **Expected Behavior:** Assignment creates the Client's weekly schedule from this structure (BR-WORKOUT-007).
- **Exception:** None specified.
- **Related Requirements:** WORKOUT-12.
- **Status:** Proposed.

**BR-WORKOUT-006 — Assignment Eligibility**
- **Rule:** A Coach can assign a template only to a Client who has an active relationship with that Coach.
- **Condition:** A Coach assigns a template.
- **Expected Behavior:** Assignment to any other Client is refused.
- **Exception:** None.
- **Related Requirements:** WORKOUT-07, WORKOUT-11.
- **Status:** Confirmed.

**BR-WORKOUT-007 — Independent Schedule Copy**
- **Rule:** Assigning a template creates an independent copy as the Client's assigned schedule.
- **Condition:** A Coach assigns a template.
- **Expected Behavior:** The assigned schedule does not depend on the template afterwards. It replaces any current assigned schedule (BR-SCHEDULE-010).
- **Exception:** None.
- **Related Requirements:** WORKOUT-08, SCHEDULE-08.
- **Status:** Confirmed.

**BR-WORKOUT-008 — Template Changes Do Not Propagate**
- **Rule:** Changes to a template never modify previously assigned schedules.
- **Condition:** A Coach edits a template after assigning it.
- **Expected Behavior:** Assigned schedules stay as they were.
- **Exception:** None.
- **Related Requirements:** WORKOUT-09.
- **Status:** Confirmed.

**BR-WORKOUT-009 — Template Deletion After Assignment**
- **Rule:** Deleting a template does not affect schedules already assigned from it.
- **Condition:** A Coach deletes a template that was assigned.
- **Expected Behavior:** The assigned schedules stay unchanged.
- **Exception:** None.
- **Related Requirements:** WORKOUT-03, WORKOUT-08, WORKOUT-09.
- **Status:** Derived (from WORKOUT-08 and WORKOUT-09).

### 4.7 Workout Schedule Rules

A Coach-assigned schedule removed when a relationship ends is covered by BR-REL-029. Schedule notifications are covered by BR-NOTIF-011 and BR-NOTIF-012.

**BR-SCHEDULE-001 — Weekly Recurring Schedules**
- **Rule:** Schedules are recurring weekly plans organized by weekday.
- **Condition:** A Coach builds a Client's program.
- **Expected Behavior:** The Coach organizes the program across the days of the week.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-01, SCHEDULE-02.
- **Status:** Confirmed.

**BR-SCHEDULE-002 — Week Start and Time Zone**
- **Rule:** The week starts on Saturday, and calendar dates use one application time zone, Africa/Cairo.
- **Condition:** A date or week is determined.
- **Expected Behavior:** Dates follow Africa/Cairo. Timestamps are stored in UTC.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-19.
- **Status:** Confirmed.

**BR-SCHEDULE-003 — Weekly Plan Edits (R1)**
- **Rule:** Edits to the weekly plan apply from the next day onward, never to past dates.
- **Condition:** A Coach edits the weekly plan.
- **Expected Behavior:** Dates from the next day on follow the edited plan. Past dates are unchanged.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-18, SCHEDULE-05.
- **Status:** Confirmed.

**BR-SCHEDULE-004 — Date-Specific Overrides (R2)**
- **Rule:** A date-specific override replaces that date's whole workout, wins over the weekly plan, and stays until the Coach removes it.
- **Condition:** A Coach customizes a specific date.
- **Expected Behavior:** The date follows the override, including after later changes to the weekly plan.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-03, SCHEDULE-18.
- **Status:** Confirmed.

**BR-SCHEDULE-005 — Rest-Day Overrides (R2)**
- **Rule:** A date-specific override can mark that date as a rest day.
- **Condition:** A Coach marks a date as a rest day.
- **Expected Behavior:** The date has no workout and the override follows BR-SCHEDULE-004.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-18.
- **Status:** Confirmed.

**BR-SCHEDULE-006 — Locked Dates (R3)**
- **Rule:** A date that already has logged sets is locked.
- **Condition:** A Coach changes the schedule for a date with logged sets.
- **Expected Behavior:** No schedule change affects that date.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-18.
- **Status:** Confirmed.

**BR-SCHEDULE-007 — Past Dates (R4)**
- **Rule:** Past dates cannot be edited or overridden.
- **Condition:** A Coach tries to edit or override a past date.
- **Expected Behavior:** The change is refused.
- **Exception:** Whether today counts as a past date is not specified.
- **Related Requirements:** SCHEDULE-18.
- **Status:** Confirmed.

**BR-SCHEDULE-008 — Override Removal and Restoration (R5)**
- **Rule:** Removing an override restores the weekly plan for that date.
- **Condition:** A Coach removes an override.
- **Expected Behavior:** The date follows the weekly plan as it stands.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-18.
- **Status:** Confirmed.

**BR-SCHEDULE-009 — Coach Editing of Assigned Schedules**
- **Rule:** A Coach can edit each active Client's assigned schedule independently while the relationship is active.
- **Condition:** A Coach edits an assigned schedule.
- **Expected Behavior:** The edit is allowed for own active Clients and follows BR-SCHEDULE-003 to BR-SCHEDULE-008.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-05, WORKOUT-10, WORKOUT-11, COACH-05.
- **Status:** Confirmed.

**BR-SCHEDULE-010 — One Active Assigned Schedule**
- **Rule:** A Client has one active assigned schedule at a time.
- **Condition:** A Coach assigns a new template to a Client who already has an assigned schedule.
- **Expected Behavior:** The new schedule replaces the current one. The replaced schedule is kept as a reference only while the relationship lasts, then removed with it (BR-REL-029).
- **Exception:** How long and where the reference is available is not specified.
- **Related Requirements:** SCHEDULE-15, REL-31.
- **Status:** Proposed.

**BR-SCHEDULE-011 — Client With Coach Schedule Restrictions**
- **Rule:** A Client With Coach can view the assigned schedule but cannot create or modify it.
- **Condition:** A Client With Coach tries to create or edit a schedule.
- **Expected Behavior:** The assigned schedule is read-only for the Client, and creating a personal schedule is refused while the relationship is active.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-04, SCHEDULE-06, SCHEDULE-13.
- **Status:** Confirmed.

**BR-SCHEDULE-012 — Client Free Personal Schedules**
- **Rule:** A Client Free can create a personal schedule without a Coach.
- **Condition:** A Client Free builds a schedule.
- **Expected Behavior:** Exercises are chosen from the Public Library, with targets for sets, repetitions, and target weights where applicable.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-09, SCHEDULE-10, SCHEDULE-11.
- **Status:** Confirmed.

**BR-SCHEDULE-013 — One Active Personal Schedule**
- **Rule:** A Client Free has one active personal schedule.
- **Condition:** A Client Free creates a new personal schedule.
- **Expected Behavior:** The previous one is archived.
- **Exception:** Retention and visibility of archived personal schedules are not specified.
- **Related Requirements:** SCHEDULE-12.
- **Status:** Confirmed.

**BR-SCHEDULE-014 — Personal Schedule Freezing**
- **Rule:** A Client's active personal schedule is frozen when a Coach accepts them.
- **Condition:** A Client Free with an active personal schedule is accepted by a Coach.
- **Expected Behavior:** The schedule is kept, hidden, and inactive, and a clear message explains this at acceptance.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-20, REL-15.
- **Status:** Confirmed.

**BR-SCHEDULE-015 — Personal Schedule Restoration**
- **Rule:** A frozen personal schedule is restored automatically when the Client returns to Client Free.
- **Condition:** A relationship ends for any reason, including Coach deletion.
- **Expected Behavior:** The schedule becomes active again. If none existed, the Client can create one.
- **Exception:** None.
- **Related Requirements:** SCHEDULE-20, SCHEDULE-14, REL-22, ACCOUNT-07.
- **Status:** Confirmed.

---

### 4.8 Workout Tracking Rules

Numeric validation boundaries are not specified in the PRD and are not defined here.

**BR-TRACK-001 — Supported Exercise Types**
- **Rule:** Four exercise types are supported: Weight & Reps, Bodyweight, Duration, and Distance.
- **Condition:** An exercise is defined or logged.
- **Expected Behavior:** The logging interface fits the exercise type, using the fields in BR-TRACK-003 to BR-TRACK-006.
- **Exception:** None.
- **Related Requirements:** TRACK-01, TRACK-02.
- **Status:** Confirmed.

**BR-TRACK-002 — Set-by-Set Recording**
- **Rule:** A Client records actual performance for each set separately.
- **Condition:** A Client logs an exercise.
- **Expected Behavior:** Each set is stored as an individual record linked to its workout session and exercise. The Client completes one exercise and moves on to the next.
- **Exception:** None.
- **Related Requirements:** TRACK-03, TRACK-05, TRACK-06.
- **Status:** Confirmed.

**BR-TRACK-003 — Weight & Reps Fields**
- **Rule:** For a Weight & Reps exercise, each set records actual weight (kg) and actual repetitions.
- **Condition:** A set of a Weight & Reps exercise is logged.
- **Expected Behavior:** Weight and repetitions are recorded per set.
- **Exception:** Whether a set can be saved with a missing field is not specified.
- **Related Requirements:** TRACK-04.
- **Status:** Confirmed.

**BR-TRACK-004 — Bodyweight Fields**
- **Rule:** For a Bodyweight exercise, each set records repetitions, with an optional added weight (kg).
- **Condition:** A set of a Bodyweight exercise is logged.
- **Expected Behavior:** Repetitions are recorded. Added weight is optional.
- **Exception:** None.
- **Related Requirements:** TRACK-08, TRACK-11.
- **Status:** Confirmed.

**BR-TRACK-005 — Duration Fields**
- **Rule:** For a Duration exercise, each set records seconds, displayed as mm:ss.
- **Condition:** A set of a Duration exercise is logged.
- **Expected Behavior:** Seconds are recorded and shown as mm:ss.
- **Exception:** None.
- **Related Requirements:** TRACK-09, TRACK-11.
- **Status:** Confirmed.

**BR-TRACK-006 — Distance Fields**
- **Rule:** For a Distance exercise, each set records distance in km, with an optional duration.
- **Condition:** A set of a Distance exercise is logged.
- **Expected Behavior:** Distance is recorded. Duration is optional.
- **Exception:** None.
- **Related Requirements:** TRACK-10, TRACK-11.
- **Status:** Confirmed.

**BR-TRACK-007 — Supported Units**
- **Rule:** The MVP uses kilograms for weight and kilometers for distance.
- **Condition:** A weight or distance is entered or displayed.
- **Expected Behavior:** Values are in kg and km.
- **Exception:** None.
- **Related Requirements:** TRACK-22.
- **Status:** Confirmed.

**BR-TRACK-008 — Adding and Removing Sets**
- **Rule:** A Client can add or remove sets compared with the target.
- **Condition:** A Client logs more or fewer sets than planned.
- **Expected Behavior:** The actual sets are recorded as entered.
- **Exception:** None specified.
- **Related Requirements:** TRACK-21.
- **Status:** Proposed.

**BR-TRACK-009 — Autosave**
- **Rule:** Each set is saved as soon as it is entered.
- **Condition:** A Client closes the app while logging.
- **Expected Behavior:** The Client can resume without losing the sets already entered.
- **Exception:** None specified.
- **Related Requirements:** TRACK-20.
- **Status:** Proposed.

**BR-TRACK-010 — Numeric Validation**
- **Rule:** Numeric inputs are validated for sensible ranges, and decimals are allowed where appropriate.
- **Condition:** A numeric value is entered.
- **Expected Behavior:** Values outside the sensible range are rejected.
- **Exception:** The ranges are set in detailed design and are not specified.
- **Related Requirements:** TRACK-23.
- **Status:** Proposed.

**BR-TRACK-011 — Arabic-Indic Digits**
- **Rule:** Numeric inputs for weight, repetitions, duration, and distance accept Arabic-Indic digits.
- **Condition:** A Client enters a number using Arabic-Indic digits.
- **Expected Behavior:** The input is accepted as the equivalent standard number. Phone numbers follow BR-AUTH-002.
- **Exception:** None.
- **Related Requirements:** TRACK-24.
- **Status:** Proposed.

**BR-TRACK-012 — Logging Dates**
- **Rule:** A Client can log a workout for today and for the previous 7 days.
- **Condition:** A Client chooses a date to log.
- **Expected Behavior:** Dates in this window are accepted. Edits to saved records remain possible (BR-TRACK-014).
- **Exception:** Behavior for dates older than 7 days is not specified.
- **Related Requirements:** TRACK-28, TRACK-15.
- **Status:** Confirmed (Should Have).

**BR-TRACK-013 — Client Ownership of Performance Records**
- **Rule:** Performance records belong to the Client who performed the workout.
- **Condition:** A record is created.
- **Expected Behavior:** The record is owned by that Client (BR-ROLE-009).
- **Exception:** None.
- **Related Requirements:** TRACK-07.
- **Status:** Confirmed.

**BR-TRACK-014 — Client Editing of Saved Records**
- **Rule:** A Client can edit previously saved performance records to correct mistakes.
- **Condition:** A Client edits a saved record.
- **Expected Behavior:** The edit is saved and the last modification time (Last Updated At) is stored.
- **Exception:** No time limit for editing is specified.
- **Related Requirements:** TRACK-15, TRACK-16.
- **Status:** Confirmed.

**BR-TRACK-015 — Coach Cannot Edit Performance Records**
- **Rule:** A Coach cannot edit a Client's performance records. The Client is the only author.
- **Condition:** A Coach tries to change a record.
- **Expected Behavior:** The change is refused. The Coach has read access under BR-PROGRESS-006.
- **Exception:** None specified.
- **Related Requirements:** TRACK-27, TRACK-14.
- **Status:** Proposed.

**BR-TRACK-016 — History Preservation**
- **Rule:** Completed workout performance records are preserved and stay available to the Client.
- **Condition:** The relationship ends, the Coach account is deleted, or an exercise is archived or removed.
- **Expected Behavior:** The Client's history stays available and readable.
- **Exception:** Deleting the Client's own account removes the history (BR-ACCOUNT-003).
- **Related Requirements:** TRACK-12, TRACK-13, TRACK-17.
- **Status:** Confirmed (TRACK-17 is Revised only to apply LIB-11, which is Confirmed).

**BR-TRACK-017 — Historical Exercise Snapshot**
- **Rule:** Each logged exercise stores its name and type at logging time.
- **Condition:** An exercise is logged, and later displayed in history.
- **Expected Behavior:** History shows the stored values, so it stays understandable after the exercise or Coach is removed. Description and media are not snapshotted.
- **Exception:** None.
- **Related Requirements:** TRACK-19.
- **Status:** Confirmed.

### 4.9 Progress & History Rules

**BR-PROGRESS-001 — Progress Derived from Recorded Performance**
- **Rule:** Progress and training days are derived from recorded workout performance.
- **Condition:** Progress is shown to a Client or Coach.
- **Expected Behavior:** Only recorded performance is used. Training days come from logged workouts.
- **Exception:** None.
- **Related Requirements:** PROGRESS-03, PROGRESS-06.
- **Status:** Confirmed.

**BR-PROGRESS-002 — Definition of a Recorded Workout and a Training Day**
- **Rule:** Not specified in the PRD.
- **Condition:** A day is counted as a training day.
- **Expected Behavior:** Cannot be determined. The PRD does not say whether one logged set is enough or whether a completed workout is required.
- **Exception:** Not applicable.
- **Related Requirements:** PROGRESS-06, TRACK-05.
- **Status:** Open Decision.

**BR-PROGRESS-003 — First-Release Progress Content**
- **Rule:** In the first release, progress means per-exercise history of past sessions with their sets, training days derived from logged workouts, and previous performance.
- **Condition:** A user views progress.
- **Expected Behavior:** These three elements are provided.
- **Exception:** Previous performance depends on TRACK-26, which is Should Have.
- **Related Requirements:** PROGRESS-06, TRACK-26.
- **Status:** Confirmed.

**BR-PROGRESS-004 — Excluded Advanced Analytics**
- **Rule:** Personal records, training volume, and advanced analytics are not part of the MVP.
- **Condition:** Progress features are scoped.
- **Expected Behavior:** These metrics are not provided.
- **Exception:** None.
- **Related Requirements:** PROGRESS-06; Master PRD 12.14.
- **Status:** Confirmed.

**BR-PROGRESS-005 — Client Access to Own History and Progress**
- **Rule:** A Client can access their own workout history and progress.
- **Condition:** A Client opens history or progress.
- **Expected Behavior:** Access continues after a relationship ends (BR-TRACK-016).
- **Exception:** None.
- **Related Requirements:** PROGRESS-01, PROGRESS-05, TRACK-13.
- **Status:** Confirmed.

**BR-PROGRESS-006 — Coach Access to Client History and Progress**
- **Rule:** A Coach can view workout history and progress of their own active Clients, read-only.
- **Condition:** A Coach opens a Client's history or progress.
- **Expected Behavior:** Access exists only while the relationship is active (BR-ROLE-008). Records cannot be edited (BR-TRACK-015).
- **Exception:** None.
- **Related Requirements:** PROGRESS-02, PROGRESS-04, TRACK-14, COACH-06.
- **Status:** Confirmed.

### 4.10 Notification Rules

Notifications are in-app only. Email, SMS, push notifications, and workout reminders are out of scope.

**BR-NOTIF-001 — In-App Notifications Only**
- **Rule:** The MVP provides in-app notifications only.
- **Condition:** A notifiable event occurs.
- **Expected Behavior:** The notification is delivered in the app.
- **Exception:** None.
- **Related Requirements:** NOTIF-01; Master PRD 7 and 12.10.
- **Status:** Confirmed.

**BR-NOTIF-002 — Notification Persistence and Access**
- **Rule:** Notifications are stored and available to authenticated users.
- **Condition:** A user leaves and returns to the app.
- **Expected Behavior:** The user can still see the notifications relevant to their account.
- **Exception:** None.
- **Related Requirements:** NOTIF-02, NOTIF-03.
- **Status:** Confirmed.

**BR-NOTIF-003 — Notification Relevance and Ownership**
- **Rule:** Users receive only notifications relevant to their own account and authorized relationships.
- **Condition:** A notification is addressed.
- **Expected Behavior:** It reaches only the account it concerns.
- **Exception:** None.
- **Related Requirements:** NOTIF-09.
- **Status:** Confirmed.

**BR-NOTIF-004 — Read and Unread Status**
- **Rule:** Read and unread notifications are distinguished.
- **Condition:** A user opens notifications.
- **Expected Behavior:** Each notification shows whether it was read.
- **Exception:** None specified.
- **Related Requirements:** NOTIF-10.
- **Status:** Proposed.

**BR-NOTIF-005 — Join Request Notifications**
- **Rule:** Join Request events notify the following users in-app: submitted notifies the Coach; accepted, rejected, and expired notify the Client.
- **Condition:** A Join Request is submitted, accepted, rejected, or expires.
- **Expected Behavior:** The matching user receives a notification.
- **Exception:** No notification is specified for cancellation.
- **Related Requirements:** NOTIF-04, NOTIF-05, NOTIF-06, NOTIF-15, REL-12, REL-15, REL-16, REL-27.
- **Status:** Confirmed.

**BR-NOTIF-006 — Relationship Ended by Coach**
- **Rule:** When a Coach ends a relationship, the Client is notified.
- **Condition:** A Coach ends a relationship.
- **Expected Behavior:** The Client receives an in-app notification.
- **Exception:** None.
- **Related Requirements:** NOTIF-07, REL-24.
- **Status:** Confirmed.

**BR-NOTIF-007 — Relationship Ended by Client**
- **Rule:** When a Client ends a relationship, the Coach is notified.
- **Condition:** A Client ends a relationship.
- **Expected Behavior:** The Coach receives an in-app notification.
- **Exception:** None.
- **Related Requirements:** NOTIF-11.
- **Status:** Proposed (Should Have).

**BR-NOTIF-008 — Relationship Terminated by Owner**
- **Rule:** When the Owner terminates a relationship, including by deactivating a Client, the Coach and the Client are notified.
- **Condition:** The Owner terminates a relationship.
- **Expected Behavior:** Both receive an in-app notification.
- **Exception:** None.
- **Related Requirements:** NOTIF-12, REL-21, ACCOUNT-19.
- **Status:** Proposed.

**BR-NOTIF-009 — Coach Deactivated or Deleted**
- **Rule:** When a Coach is deactivated or deleted, the affected Clients are notified.
- **Condition:** A Coach is deactivated or deleted.
- **Expected Behavior:** Each affected Client receives an in-app notification, including Clients whose pending request was closed.
- **Exception:** None.
- **Related Requirements:** NOTIF-13, REL-29, ACCOUNT-10.
- **Status:** Proposed.

**BR-NOTIF-010 — Client Deleted While With Coach**
- **Rule:** When a Client deletes their account while With Coach, the Coach is notified.
- **Condition:** A Client With Coach deletes their account.
- **Expected Behavior:** The Coach receives an in-app notification.
- **Exception:** None.
- **Related Requirements:** NOTIF-14, ACCOUNT-16.
- **Status:** Proposed (Should Have).

**BR-NOTIF-011 — Schedule Created or Updated**
- **Rule:** When a Coach adds or updates a Client's schedule, the Client is notified.
- **Condition:** A Coach adds or updates a Client's schedule.
- **Expected Behavior:** The Client receives an in-app notification.
- **Exception:** Batching applies under BR-NOTIF-012.
- **Related Requirements:** NOTIF-08, SCHEDULE-07.
- **Status:** Confirmed.

**BR-NOTIF-012 — Schedule Notification Batching**
- **Rule:** Repeated edits to a schedule within a short window are batched into one notification.
- **Condition:** A Coach edits a schedule several times within the window.
- **Expected Behavior:** The Client receives one notification.
- **Exception:** The window length is not specified.
- **Related Requirements:** SCHEDULE-16, NOTIF-08.
- **Status:** Confirmed (Should Have).

**BR-NOTIF-013 — Notifications After Relationship Termination**
- **Rule:** A Coach whose relationship has ended receives no new notifications about that Client's data.
- **Condition:** A relationship has ended.
- **Expected Behavior:** The events in BR-NOTIF-006 to BR-NOTIF-008 announce the ending itself. Nothing further about that Client is sent to the former Coach.
- **Exception:** Whether existing notifications are kept or removed is not specified (BR-NOTIF-014).
- **Related Requirements:** NOTIF-09, REL-23.
- **Status:** Derived (from NOTIF-09 and REL-23).

**BR-NOTIF-014 — Notifications After Account Deletion or Deactivation**
- **Rule:** Not specified in the PRD.
- **Condition:** An account is deleted or deactivated.
- **Expected Behavior:** Cannot be determined. NOTIF-03 stores notifications, while ACCOUNT-02 and ACCOUNT-05 list the data removed on deletion without naming notifications.
- **Exception:** Not applicable.
- **Related Requirements:** NOTIF-03, ACCOUNT-02, ACCOUNT-05.
- **Status:** Open Decision.

---

### 4.11 Account Deletion & Deactivation Rules

Account settings are in BR-AUTH-018. Relationship effects are in BR-REL-030. Notification consequences are in BR-NOTIF-008 to BR-NOTIF-010. Audit entries are in BR-AUDIT-001.

**BR-ACCOUNT-001 — Deletion Versus Deactivation**
- **Rule:** Permanent deletion and deactivation are different actions.
- **Condition:** An account is deleted or deactivated.
- **Expected Behavior:** Permanent deletion removes the account and its associated data. Deactivation blocks login but keeps the account and its data, and the Owner can reverse it by reactivation.
- **Exception:** Deactivation is specified for Coaches (ACCOUNT-08 to ACCOUNT-14) and, as Should Have, for Clients (ACCOUNT-19).
- **Related Requirements:** ACCOUNT-02, ACCOUNT-05, ACCOUNT-08, ACCOUNT-09, ACCOUNT-12, ACCOUNT-13, ACCOUNT-21.
- **Status:** Derived (from ACCOUNT-02, ACCOUNT-08 to ACCOUNT-12).

**BR-ACCOUNT-002 — Client Self-Deletion**
- **Rule:** A Client can permanently delete their own account directly, after confirmation.
- **Condition:** A Client requests deletion of their account.
- **Expected Behavior:** The system asks for explicit confirmation (BR-ACCOUNT-014) and, once confirmed, deletes the account immediately in the application (BR-ACCOUNT-015).
- **Exception:** None specified.
- **Related Requirements:** ACCOUNT-01, ACCOUNT-15.
- **Status:** Proposed (ACCOUNT-01 and ACCOUNT-15 are Revised).

**BR-ACCOUNT-003 — Client Data Deletion**
- **Rule:** Deleting a Client account removes the account's data.
- **Condition:** A Client account is permanently deleted.
- **Expected Behavior:** Profile, personal schedules, performance records, weights and repetitions, history, and progress are removed, and the Client can no longer access the account.
- **Exception:** None.
- **Related Requirements:** ACCOUNT-02, ACCOUNT-03.
- **Status:** Confirmed.

**BR-ACCOUNT-004 — Client Deletion With Active Relationship or Pending Request**
- **Rule:** Deleting a Client who is With Coach, or who has a pending request, also closes those links.
- **Condition:** A Client is deleted while With Coach or with a pending Join Request.
- **Expected Behavior:** The relationship ends and the Coach loses access immediately and is notified (BR-NOTIF-010). A pending request is removed (BR-REL-019).
- **Exception:** None specified.
- **Related Requirements:** ACCOUNT-16, REL-29, NOTIF-14.
- **Status:** Proposed.

**BR-ACCOUNT-005 — Client Deletion by Owner**
- **Rule:** The Owner can permanently delete Client accounts under the same data rules.
- **Condition:** The Owner deletes a Client account.
- **Expected Behavior:** BR-ACCOUNT-003, BR-ACCOUNT-004, and BR-ACCOUNT-015 apply.
- **Exception:** Whether the confirmation rule (BR-ACCOUNT-014) applies to Owner deletion is not stated.
- **Related Requirements:** ACCOUNT-17; Master PRD 10.1.
- **Status:** Proposed.

**BR-ACCOUNT-006 — Client Deactivation and Reactivation**
- **Rule:** The Owner can deactivate and reactivate Client accounts.
- **Condition:** The Owner deactivates a Client account.
- **Expected Behavior:** Login is blocked, an active relationship ends immediately as with Coach deactivation, and the Client's history is kept. The Owner can reactivate the account.
- **Exception:** The effects of reactivating a Client are not specified.
- **Related Requirements:** ACCOUNT-19, NOTIF-12.
- **Status:** Confirmed (Should Have).

**BR-ACCOUNT-007 — Coach Self-Deletion**
- **Rule:** A Coach can delete their own account after confirmation.
- **Condition:** A Coach requests deletion of their account.
- **Expected Behavior:** BR-ACCOUNT-009, BR-ACCOUNT-014, and BR-ACCOUNT-015 apply.
- **Exception:** None specified.
- **Related Requirements:** ACCOUNT-04, ACCOUNT-15.
- **Status:** Proposed (ACCOUNT-04 is Revised).

**BR-ACCOUNT-008 — Coach Deletion by Owner**
- **Rule:** The Owner can permanently delete a Coach account.
- **Condition:** The Owner deletes a Coach account.
- **Expected Behavior:** BR-ACCOUNT-009, BR-ACCOUNT-010, and BR-ACCOUNT-015 apply.
- **Exception:** None.
- **Related Requirements:** ACCOUNT-04.
- **Status:** Confirmed.

**BR-ACCOUNT-009 — Coach Deletion Effects**
- **Rule:** Deleting a Coach account removes the Coach's own data.
- **Condition:** A Coach account is permanently deleted.
- **Expected Behavior:** The Coach profile, Private Library, templates, workspace data, and Coach Code are removed, and active relationships end (BR-REL-030). Pending requests follow BR-REL-019.
- **Exception:** None.
- **Related Requirements:** ACCOUNT-05, REL-05.
- **Status:** Confirmed.

**BR-ACCOUNT-010 — Client Effects of Coach Deletion**
- **Rule:** Deleting a Coach does not delete their Clients' accounts.
- **Condition:** A Coach account is permanently deleted.
- **Expected Behavior:** Affected Clients become Client Free, keep their history, get their frozen personal schedule back, and can create personal schedules. Their Coach-assigned schedule is removed (BR-REL-029).
- **Exception:** None.
- **Related Requirements:** ACCOUNT-06, ACCOUNT-07.
- **Status:** Confirmed.

**BR-ACCOUNT-011 — Coach Deactivation**
- **Rule:** The Owner can deactivate a Coach account without deleting it.
- **Condition:** The Owner deactivates a Coach.
- **Expected Behavior:** The Coach cannot log in, active relationships end immediately (BR-REL-030), Clients keep their accounts and history, and the Coach account and Private Library stay stored.
- **Exception:** None.
- **Related Requirements:** ACCOUNT-08, ACCOUNT-09, ACCOUNT-10, ACCOUNT-11, ACCOUNT-12.
- **Status:** Confirmed.

**BR-ACCOUNT-012 — Coach Reactivation**
- **Rule:** The Owner can reactivate a deactivated Coach.
- **Condition:** The Owner reactivates a Coach.
- **Expected Behavior:** The Coach can log in again and the Coach Code is usable again (BR-REL-006). Relationships ended by the deactivation are not restored.
- **Exception:** None specified.
- **Related Requirements:** ACCOUNT-13, ACCOUNT-14.
- **Status:** Proposed (ACCOUNT-13 is Revised).

**BR-ACCOUNT-013 — Owner Account Restriction**
- **Rule:** The Owner account cannot be deleted through the application.
- **Condition:** An attempt is made to delete the Owner account in the application.
- **Expected Behavior:** The deletion is refused.
- **Exception:** How the Owner account is created and whether more than one Owner exists is open (BR-AUTH-019).
- **Related Requirements:** ACCOUNT-18.
- **Status:** Proposed.

**BR-ACCOUNT-014 — Deletion Confirmation**
- **Rule:** Permanent deletion requires explicit confirmation.
- **Condition:** A permanent deletion is requested.
- **Expected Behavior:** The deletion proceeds only after confirmation.
- **Exception:** The exact flow is not specified.
- **Related Requirements:** ACCOUNT-15.
- **Status:** Proposed (ACCOUNT-15 is Revised).

**BR-ACCOUNT-015 — Deletion Timing and Backup Retention**
- **Rule:** Permanent deletion takes effect immediately in the application, and backups are kept for 30 days and then purged.
- **Condition:** An account is permanently deleted.
- **Expected Behavior:** The account is gone in the application at once. Backups holding its data are purged after 30 days. This is stated in the privacy policy and reviewed legally before launch.
- **Exception:** None.
- **Related Requirements:** ACCOUNT-21.
- **Status:** Confirmed.

### 4.12 Security & Abuse Prevention Rules

Join Request limits are defined in BR-REL-013 and BR-REL-014. Password hashing, phone uniqueness, and OTP independence are in BR-AUTH-014, BR-AUTH-003, and BR-AUTH-006. Backend authorization is in BR-ROLE-003. Only the thresholds stated in the PRD are used.

**BR-SEC-001 — CAPTCHA**
- **Rule:** Sensitive public forms, including registration, are protected by CAPTCHA or an equivalent anti-bot mechanism.
- **Condition:** A sensitive public form is submitted.
- **Expected Behavior:** The backend verifies the CAPTCHA, not only the frontend.
- **Exception:** The forms other than registration are not listed.
- **Related Requirements:** SEC-01, SEC-02.
- **Status:** Confirmed.

**BR-SEC-002 — Rate Limiting Scope**
- **Rule:** Rate limits apply to registration, login, Coach Code validation, Join Request creation, and other sensitive operations.
- **Condition:** A sensitive operation is repeated.
- **Expected Behavior:** Limits consider IP address, phone number, and account where relevant.
- **Exception:** Which operations count as "other sensitive operations" is not listed.
- **Related Requirements:** SEC-03, SEC-04.
- **Status:** Confirmed.

**BR-SEC-003 — Login Failure Restriction**
- **Rule:** Repeated failed logins are restricted. Default: 5 failed attempts per 15 minutes per phone and IP, then a 15-minute lock (configurable).
- **Condition:** Failed attempts reach the limit.
- **Expected Behavior:** Further login attempts are blocked for the lock period.
- **Exception:** Whether the limit counts the phone and IP together or each separately is not specified.
- **Related Requirements:** SEC-03, SEC-12.
- **Status:** Confirmed.

**BR-SEC-004 — Registration Limit**
- **Rule:** Registration is limited to 5 per hour per IP (default, configurable), together with CAPTCHA.
- **Condition:** An IP exceeds the limit.
- **Expected Behavior:** Further registrations from that IP are rejected for the period.
- **Exception:** None specified.
- **Related Requirements:** SEC-03.
- **Status:** Confirmed.

**BR-SEC-005 — Coach Code Validation Limit**
- **Rule:** Coach Code validation is limited to 10 per hour (default, configurable).
- **Condition:** Validations reach the limit.
- **Expected Behavior:** Further validations are rejected for the period.
- **Exception:** What the 10 per hour is counted against (user, IP) is not specified.
- **Related Requirements:** SEC-03.
- **Status:** Confirmed.

**BR-SEC-006 — Configurable Defaults**
- **Rule:** The limits and periods stated in the PRD are defaults and are configurable.
- **Condition:** A limit or period is applied.
- **Expected Behavior:** The stated value is used unless it is changed in configuration.
- **Exception:** None.
- **Related Requirements:** SEC-03, REL-13, REL-27, REL-30, SEC-07.
- **Status:** Confirmed.

**BR-SEC-007 — Suspicious Activity Restrictions**
- **Rule:** The system can temporarily restrict repeated suspicious activity.
- **Condition:** Repeated suspicious activity is detected.
- **Expected Behavior:** The activity is restricted temporarily.
- **Exception:** The criteria and duration are not specified.
- **Related Requirements:** SEC-06.
- **Status:** Confirmed.

**BR-SEC-008 — Generic Error Messages**
- **Rule:** Error messages must not expose sensitive account information.
- **Condition:** A request fails.
- **Expected Behavior:** Login errors and invalid-code errors are generic (BR-AUTH-011, BR-REL-005).
- **Exception:** The duplicate-number rejection at registration (BR-AUTH-003).
- **Related Requirements:** SEC-13, AUTH-15, REL-04.
- **Status:** Confirmed (SEC-13 is Base; the two specific cases are Proposed in their own rules).

**BR-SEC-009 — Backend Validation**
- **Rule:** All important data is validated by the backend before processing or storage.
- **Condition:** Data is submitted.
- **Expected Behavior:** Invalid data is rejected by the backend.
- **Exception:** None.
- **Related Requirements:** SEC-09.
- **Status:** Confirmed.

**BR-SEC-010 — HTTPS and Secure Sessions**
- **Rule:** The application is served over HTTPS only, with secure session or token handling and expiry.
- **Condition:** Any access to the application.
- **Expected Behavior:** Connections use HTTPS and sessions or tokens expire.
- **Exception:** Details are left to technical design.
- **Related Requirements:** SEC-15.
- **Status:** Proposed.

### 4.13 Audit Log Rules

Audit Log requirements are Should Have, milestone M2.

**BR-AUDIT-001 — Recorded Administrative Actions**
- **Rule:** Administrative actions are recorded in the Audit Log.
- **Condition:** The Owner performs one of: account creation, deactivation, reactivation, deletion, password reset, Coach Code regeneration, or relationship termination.
- **Expected Behavior:** An entry is recorded for each action.
- **Exception:** See the dependency note: AUTH-17 and REL-07 (Must, M1) require recording while the Audit Log is Should Have, M2.
- **Related Requirements:** AUDIT-01, AUTH-17, REL-07.
- **Status:** Proposed (Should Have).

**BR-AUDIT-002 — Entry Content**
- **Rule:** Each entry records the actor, the action, the target ID, and the time.
- **Condition:** An entry is written.
- **Expected Behavior:** All four items are present.
- **Exception:** None.
- **Related Requirements:** AUDIT-01.
- **Status:** Proposed (Should Have).

**BR-AUDIT-003 — Who Can View the Audit Log**
- **Rule:** The Owner can view the Audit Log.
- **Condition:** A user requests the log.
- **Expected Behavior:** The Owner can view it. Other roles are not given access by the PRD.
- **Exception:** None.
- **Related Requirements:** AUDIT-02.
- **Status:** Proposed (Should Have).

**BR-AUDIT-004 — What Must Not Be Recorded**
- **Rule:** Entries hold identifiers and the action only.
- **Condition:** An entry is written.
- **Expected Behavior:** No workout data and no unnecessary personal data are recorded.
- **Exception:** None.
- **Related Requirements:** AUDIT-03.
- **Status:** Proposed (Should Have).

**BR-AUDIT-005 — Audit Log and Permanent Account Deletion**
- **Rule:** Not specified in the PRD.
- **Condition:** An account that appears in Audit Log entries is permanently deleted.
- **Expected Behavior:** Cannot be determined. AUDIT-03 limits entry content so that permanent deletion stays consistent, but the PRD does not say whether existing entries are kept, anonymized, or removed, or for how long.
- **Exception:** Not applicable.
- **Related Requirements:** AUDIT-03, ACCOUNT-21.
- **Status:** Open Decision.

---

## 5. Coverage Analysis

### 5.1 Coverage result

All 231 functional requirements in Section 12 of the Master PRD were checked against the rules in Section 4. 224 are referenced by at least one Business Rule. The remaining 7 describe features or presentation and do not establish a rule (see 5.2).

### 5.2 Requirements that describe features but establish no business rule

| Requirement | Why it has no separate rule |
|---|---|
| SCHEDULE-17 | Empty-state message for a Client With Coach without a schedule. It is a presentation requirement. |
| TRACK-25 | Edited indicator shown to the Coach. It is a presentation feature (Should Have, Proposed). |
| SEARCH-01 to SEARCH-05 | Search and filtering of libraries, Clients, Join Requests, and users. They are Should Have features (M3) with no condition, restriction, or decision attached. |

Several other requirements are referenced by rules but are mainly presentation or implementation in nature, and only their conditions were extracted: OWNER-01 and the dashboard requirements (ROLE-03, ROLE-04, CLIENT-01 to CLIENT-04), TRACK-06 (logging flow), MEDIA-05 (media display), and MEDIA-07 (storage).

### 5.3 Requirements too vague to produce a precise rule

| Requirement | What is missing |
|---|---|
| AUTH-21 | Minimum password length and the definition of a "very common" password. |
| TRACK-23 | The "sensible ranges" for numeric values. |
| SCHEDULE-16 | The length of the batching window. |
| MEDIA-09, MEDIA-10 | Accepted file types, size limits, and the quota value. |
| SEC-06 | What counts as suspicious activity and how long the restriction lasts. |
| SEC-15 | Session or token expiry and other secure-session details. |
| PROGRESS-06 | What counts as a recorded workout or a training day. |
| LIB-05 | The further exercise attributes "defined in detailed design". |
| ACCOUNT-15 | The confirmation flow. |
| REL-01 | When the Coach Code is generated relative to Coach creation. |

### 5.4 Edge cases explicitly covered by the PRD

| Edge case | Covered by |
|---|---|
| Two Coaches accepting the same Client at the same time | BR-REL-018, BR-REL-021 |
| Coach deactivated or deleted while requests are pending | BR-REL-019 |
| Client deleted while With Coach or with a pending request | BR-ACCOUNT-004 |
| Code regenerated while requests are pending | BR-REL-003 |
| Client Free with a personal schedule accepted by a Coach | BR-SCHEDULE-014, BR-SCHEDULE-015 |
| Exercise deleted or edited while used in templates, schedules, or history | BR-LIB-007 to BR-LIB-009, BR-TRACK-017 |
| Coach deleted and Client history | BR-TRACK-016, BR-TRACK-017 |
| Schedule edited for a date that already has logged sets | BR-SCHEDULE-006 |
| Weekly plan edited after a date-specific override exists | BR-SCHEDULE-004 |
| Phone number already used by a Client when creating a Coach | BR-AUTH-003, BR-AUTH-004 |
| Forgotten password | BR-AUTH-016, BR-AUTH-009 |
| Lost phone number | BR-AUTH-018 (known limitation) |

Edge cases the PRD does not cover are listed in Section 6.2 and are not answered here.

---

## 6. Open Decisions & Unresolved Issues

Nothing in this section is decided here. Project phases are named only where the source states them.

### 6.1 Open Business Decisions

| ID | Description | Related Rules and Requirements | Why clarification is needed | Phase |
|---|---|---|---|---|
| OBD-01 | How the first Owner account is created, whether more than one Owner account is supported, and how the only Owner account is protected. | BR-AUTH-019, BR-ACCOUNT-013; ACCOUNT-18, AUTH-17; Master PRD 13.2 item 7 | It is not tracked in Section 13.3 and is only touched by ACCOUNT-18 and AUTH-17. It affects recovery, deletion, and administration rules. | Not stated in the source |
| OBD-02 | What counts as a recorded workout and a training day. | BR-PROGRESS-002; PROGRESS-06 | Progress and training days cannot be defined without it. | Not stated in the source |
| OBD-03 | Whether stored notifications are kept or removed on relationship end, deactivation, or deletion. | BR-NOTIF-013, BR-NOTIF-014; NOTIF-03, ACCOUNT-02, ACCOUNT-05 | The deletion data lists do not name notifications. | Not stated in the source |
| OBD-04 | Whether Audit Log entries about a permanently deleted account are kept, anonymized, or removed, and for how long. | BR-AUDIT-005; AUDIT-03, ACCOUNT-21 | It decides how permanent deletion and the Audit Log fit together. | Not stated in the source |
| OBD-05 | Media storage, upload limits, video processing, and delivery. | BR-LIB-019, BR-LIB-017, BR-LIB-018; MEDIA-07, MEDIA-09, MEDIA-10; OPEN-11 | Needed for upload and quota rules. | Technical planning (stated in the source) |
| OBD-06 | Dashboard metrics and exact dashboard content. | OPEN-15; ROLE-03, ROLE-04 | No rule can be written without it. | UX design (stated in the source) |
| OBD-07 | Whether saved performance records can be edited without a time limit. | BR-TRACK-014; TRACK-15, TRACK-16 | The PRD gives no edit window. | Not stated in the source |
| OBD-08 | Retention and visibility of archived personal schedules and of replaced assigned schedules. | BR-SCHEDULE-010, BR-SCHEDULE-013; SCHEDULE-12, SCHEDULE-15 | The PRD says "archived" and "kept as a reference" without saying where they can be seen. | Not stated in the source |
| OBD-09 | Whether today counts as a past date for schedule edits and overrides. | BR-SCHEDULE-006, BR-SCHEDULE-007; SCHEDULE-18 | R3 and R4 do not say how today is treated when no sets are logged yet. | Not stated in the source |
| OBD-10 | What a Client can see about their Coach after acceptance, and what the Coach sees about the Client beyond the pending request. | BR-REL-015, BR-ROLE-008; REL-14; Master PRD 10.4 ("fields: Open") | Only the pending request is specified. | Not stated in the source |
| OBD-11 | Effects of reactivating a Client account. | BR-ACCOUNT-006; ACCOUNT-19 | Coach reactivation is specified (ACCOUNT-13); Client reactivation is not. | Not stated in the source |
| OBD-12 | Whether deletion confirmation also applies to deletion by the Owner. | BR-ACCOUNT-005, BR-ACCOUNT-014; ACCOUNT-15, ACCOUNT-17 | ACCOUNT-15 does not say who it applies to. | Not stated in the source |
| OBD-13 | Whether a deleted account's phone number can be registered again. | BR-AUTH-003, BR-AUTH-004; AUTH-23, ACCOUNT-21 | AUTH-23 suggests it can, but no requirement states it. | Not stated in the source |

### 6.2 Unresolved Requirements

| ID | Description | Related Rules and Requirements | Why clarification is needed |
|---|---|---|---|
| UR-01 | The status label of a Join Request that is "closed" when a Coach is deactivated or deleted, and the outcome shown when atomic acceptance verification fails. | BR-REL-009, BR-REL-018, BR-REL-019; REL-11, REL-28, REL-29 | REL-11 lists five statuses and REL-29 uses "closed". REL-28 does not state the failure outcome. |
| UR-02 | When the 14-day expiry starts, and what counts as a "day" for the daily request limit. | BR-REL-012, BR-REL-013; REL-27, REL-13 | The time basis is not stated. |
| UR-03 | What the login limit and the Coach Code validation limit count against (phone and IP together or separately; user or IP). | BR-SEC-003, BR-SEC-005; SEC-03 | The wording is ambiguous. |
| UR-04 | Whether cancellation or expiry restricts a later request, and whether the Coach is told about a cancellation. | BR-REL-011, BR-REL-014; REL-26, REL-30 | The PRD restricts re-requests only after a rejection. |
| UR-05 | Whether archived exercises stay in Client Free personal schedules, and whether history records count as references for physical removal. | BR-LIB-007, BR-LIB-009; LIB-11, LIB-13 | LIB-11 names templates, assigned schedules, and history, not personal schedules. |
| UR-06 | Targets for Bodyweight, Duration, and Distance exercises in templates and schedules. | BR-WORKOUT-004; WORKOUT-05, TRACK-08 to TRACK-10 | WORKOUT-05 names sets, repetitions, and target weights only. |
| UR-07 | Whether a set can be saved with missing fields, and which schedule version applies to a workout logged for a past date after the schedule changed. | BR-TRACK-003, BR-TRACK-012; TRACK-04, TRACK-28 | Not specified. |
| UR-08 | Behavior for logging dates older than 7 days. | BR-TRACK-012; TRACK-28 | The requirement names only today and the previous 7 days. |
| UR-09 | When the Coach Code is generated relative to Coach account creation. | BR-REL-001; REL-01 | REL-01 says "by an Owner action" only. |
| UR-10 | The values behind the vague requirements listed in 5.3. | BR-AUTH-015, BR-TRACK-010, BR-NOTIF-012, BR-LIB-017, BR-LIB-018, BR-SEC-007, BR-SEC-010 | See 5.3. |

### 6.3 Cross-Module Dependencies

| ID | Dependency | Rules involved |
|---|---|---|
| CD-01 | Acceptance of a Join Request changes the Client state, freezes the personal schedule, and notifies the Client. | BR-REL-017, BR-REL-018, BR-ROLE-002, BR-SCHEDULE-014, BR-NOTIF-005 |
| CD-02 | The end of a relationship removes the assigned schedule, restores the personal schedule, revokes Coach access, keeps history, and notifies the parties. | BR-REL-023 to BR-REL-029, BR-ROLE-005, BR-SCHEDULE-015, BR-TRACK-016, BR-TRACK-017, BR-NOTIF-006 to BR-NOTIF-008 |
| CD-03 | Coach deletion or deactivation ends relationships, closes pending requests, removes or retains the Private Library, and notifies Clients. | BR-ACCOUNT-009 to BR-ACCOUNT-012, BR-REL-019, BR-REL-030, BR-LIB-009, BR-NOTIF-009 |
| CD-04 | Client deletion ends the relationship or removes a pending request, deletes history, and notifies the Coach. | BR-ACCOUNT-003, BR-ACCOUNT-004, BR-REL-019, BR-TRACK-016, BR-NOTIF-010 |
| CD-05 | Account recovery depends on temporary passwords, the Audit Log, and the Owner's limited access. | BR-AUTH-016, BR-AUTH-009, BR-AUDIT-001, BR-ROLE-010 |
| CD-06 | Code regeneration depends on Join Request validity rules and the Audit Log, and is the response to code misuse. | BR-REL-003, BR-REL-004, BR-AUDIT-001, BR-SEC-002 |
| CD-07 | Join Request limits are defined in the relationship rules and applied by the security rules. | BR-REL-013, BR-REL-014, BR-SEC-002, BR-SEC-006 |
| CD-08 | The exercise lifecycle affects templates, assigned schedules, and history. | BR-LIB-007 to BR-LIB-009, BR-WORKOUT-003, BR-WORKOUT-009, BR-SCHEDULE-010, BR-TRACK-017 |
| CD-09 | Locked and past schedule dates interact with the logging window and the editing of saved records. | BR-SCHEDULE-006, BR-SCHEDULE-007, BR-TRACK-012, BR-TRACK-014 |
| CD-10 | Phone rules interact with registration, Coach creation, deletion, and registration limits. | BR-AUTH-002 to BR-AUTH-004, BR-ACCOUNT-003, BR-ACCOUNT-015, BR-SEC-004 |
| CD-11 | Access to private media follows the relationship and the assigned schedule. | BR-LIB-016, BR-REL-027, BR-REL-029 |

### 6.4 Important Review Notes

| ID | Note | Related |
|---|---|---|
| IRN-01 | **Initial Owner account and multiple Owners:** unresolved. Master PRD 13.2 item 7 asks it, Section 13.3 does not track it, and ACCOUNT-18 and AUTH-17 only partly address it. Not decided in this document. | OBD-01, BR-AUTH-019 |
| IRN-02 | **Dependency between priorities:** AUTH-17 and REL-07 (Must Have, M1) require that password resets and code regenerations are recorded in the Audit Log, while the Audit Log requirements (AUDIT-01 to AUDIT-03) are Should Have, M2. Not decided here. | BR-AUTH-016, BR-REL-003, BR-AUDIT-001 |
| IRN-03 | **Confirmed requirement relying on a Proposed one:** PROGRESS-06 (Confirmed, Must Have) lists previous performance as part of first-release progress, while TRACK-26 (Proposed, Should Have) defines it. | BR-PROGRESS-003 |
| IRN-04 | **Schedule retention wording:** REL-31 (Confirmed) removes "any schedules it replaced", while the replaced-schedule behavior comes from SCHEDULE-15 (Proposed). | BR-REL-029, BR-SCHEDULE-010 |
| IRN-05 | **Older Open or Proposed statements in Sections 01 and 02:** Master PRD 13.4 (RN-01 to RN-04) lists items still shown as open in Sections 01 and 02 that Section 03 v1.2 closes. Section 03 v1.2 was followed, as instructed. Item 7 of 13.2 stays open (IRN-01). | Master PRD 13.1, 13.2, 13.4 |
| IRN-06 | **Status assignment:** several rules are Proposed because the Master PRD marks the source requirement Revised or New, even where the decision was discussed earlier. Statuses follow the Master PRD, as described in 2.3. | Section 2.3 |
| IRN-07 | **Section 12.14 summary:** the Master PRD marks advanced analytics as not approved for the MVP. This is reflected in BR-PROGRESS-004 and not extended. | BR-PROGRESS-004 |

---

## 7. Rule Statistics

### 7.1 Totals

| Measure | Count |
|---|---|
| Business Rules | 172 |
| Confirmed | 120 |
| Proposed | 41 |
| Derived | 6 |
| Open Decision | 5 |
| Functional Requirements in the Master PRD | 231 |
| Requirements referenced by at least one rule | 224 |
| Requirements with no separate rule (feature or presentation) | 7 |

### 7.2 Rules by Module

| Module | Total | Confirmed | Proposed | Derived | Open Decision |
|---|---|---|---|---|---|
| Authentication & Account (4.1) | 19 | 12 | 5 | 1 | 1 |
| Roles & Access Control (4.2) | 12 | 8 | 3 | 1 | 0 |
| Coach Codes, Join Requests & Relationships (4.3, 4.4) | 31 | 25 | 5 | 1 | 0 |
| Exercise Library & Media (4.5) | 19 | 14 | 4 | 0 | 1 |
| Workout Templates (4.6) | 9 | 7 | 1 | 1 | 0 |
| Workout Schedules (4.7) | 15 | 14 | 1 | 0 | 0 |
| Workout Tracking (4.8) | 17 | 12 | 5 | 0 | 0 |
| Progress & History (4.9) | 6 | 5 | 0 | 0 | 1 |
| Notifications (4.10) | 14 | 7 | 5 | 1 | 1 |
| Account Deletion & Deactivation (4.11) | 15 | 7 | 7 | 1 | 0 |
| Security & Abuse Prevention (4.12) | 10 | 9 | 1 | 0 | 0 |
| Audit Log (4.13) | 5 | 0 | 4 | 0 | 1 |
| **Total** | **172** | **120** | **41** | **6** | **5** |

All twelve modules of the Functional Requirements are covered.

---

**End of Section 04 — Business Rules**
