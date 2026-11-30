# FitGolden — System Architecture Document
**Document ID:** `01-system-architecture`  
**Revision:** 2.1 (Architectural Revision & Security Hardening) · **Date:** November 2026  
**Target Environment:** PHP 8.2+ / Laravel 11.x / MySQL 8.0+ / React 18+ (SPA)  
**Author:** Senior Software Architect & System Analyst  

---

## Table of Contents
1. [Architecture Overview](#1-architecture-overview)
2. [Technology Architecture](#2-technology-architecture)
3. [Frontend Architecture](#3-frontend-architecture)
4. [Backend Architecture](#4-backend-architecture)
5. [Authentication & Authorization Architecture](#5-authentication--authorization-architecture)
6. [Data Flow Diagrams](#6-data-flow-diagrams)
7. [File Storage & Database Consistency](#7-file-storage--database-consistency)
8. [Notification Reliability Architecture](#8-notification-reliability-architecture)
9. [Security Architecture](#9-security-architecture)
10. [Deployment & Browser Security Architecture](#10-deployment--browser-security-architecture)
11. [Architecture Decisions & Open Questions](#11-architecture-decisions--open-questions)

---

## 1. Architecture Overview

FitGolden is an independent fitness platform connecting independent fitness coaches with clients, while simultaneously supporting autonomous trainees ("Client Free").

The system employs a **Decoupled Client-Server Architecture** comprising a static Single-Page Application (SPA) frontend built with React and a modular RESTful API backend built with Laravel 11.x, backed by a relational MySQL database.

```
┌────────────────────────────────────────────────────────────────────────┐
│                        FITGOLDEN SYSTEM CONTEXT                        │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
    ┌───────────────────────────────┴───────────────────────────────┐
    │                                                               │
┌───▼───────────────────────────┐       ┌───────────────────────────▼───┐
│     CLIENT TIER (BROWSER)     │       │     ADMIN TIER (BROWSER)      │
│                               │       │                               │
│  • React SPA (RTL / Arabic)   │       │  • React SPA (Admin Area)     │
│  • Mobile & Desktop Browsers  │       │  • Owner & Coach Workspaces   │
└───┬───────────────────────────┘       └───┬───────────────────────────┘
    │                                       │
    │ HTTPS / JSON / Cookies or Bearer      │ HTTPS / JSON / Cookies or Bearer
    └───────────────────────┬───────────────┘
                            │
┌───────────────────────────▼───────────────────────────────────────────┐
│                       BACKEND API TIER (LARAVEL)                      │
│                                                                       │
│  • Routing & Middleware (Rate Limiting, Auth, Account Status)         │
│  • Thin REST Controllers & FormRequest Validation                     │
│  • Domain Services & Action Orchestration                             │
│  • Policy-Based Row-Level Authorization                               │
│  • Asynchronous Event & Database Notifications Dispatcher             │
└───┬───────────────────────────────┬───────────────────────────────┬───┘
    │                               │                               │
    │ Eloquent ORM (SQL / TCP)      │ Storage Facade (2-Phase)      │ Async Queue Worker
┌───▼───────────────────────────┐ ┌─▼───────────────────────────┐ ┌─▼───────────────────┐
│       DATABASE TIER           │ │       STORAGE TIER          │ │  NOTIFICATION QUEUE │
│                               │ │                             │ │                     │
│  • MySQL 8.0+ / MariaDB 10.4+ │ │  • Private Protected Disk   │ │  • Database Queue   │
│  • InnoDB ACID Engine         │ │  • Public Exercise Assets   │ │  • In-App DB Store  │
│  • Virtual Generated Unique   │ │  • Compensating Cleanup     │ │  • After-Commit Hook│
└───────────────────────────────┘ └─────────────────────────────┘ └─────────────────────┘
```

### Component Responsibilities

1. **Client Tier (React SPA):**  
   Executes in the user's browser. Responsible for presentation, view routing, localized Arabic right-to-left (RTL) interface rendering, local state management, optimistic UI interactions (e.g., set-by-set autosaving at the gym), and dispatching asynchronous HTTP requests to the backend.

2. **Backend API Tier (Laravel 11.x):**  
   The authoritative brain of the system. Enforces all business rules, validates all inputs server-side, manages transactional boundaries, enforces role-based and relationship-based access control, generates random Coach Codes, coordinates asynchronous background jobs, and serves structured JSON responses.

3. **Database Tier (MySQL 8.0+ / MariaDB 10.4+):**  
   Provides relational data persistence, guarantees ACID transactions, enforces conditional unique constraints (e.g., maximum one active coach per client, maximum one pending join request), and maintains referential integrity.

4. **File & Media Storage Tier:**  
   Stores binary exercise media (images and instructional videos). Differentiates between publicly viewable media and coach-owned private library media served via protected, authorized streaming endpoints. Filesystem operations are strictly decoupled from MySQL transactions.

5. **Communication Protocol:**  
   All inter-tier communication occurs strictly over encrypted HTTPS using RESTful conventions, standard HTTP verbs (`GET`, `POST`, `PUT`/`PATCH`, `DELETE`), standardized HTTP status codes, and `application/json` request and response payloads.

---

## 2. Technology Architecture

| Tier / Subsystem | Technology | Architectural Responsibility | Status |
|---|---|---|---|
| **Frontend Framework** | React 18+ (SPA) | View rendering, RTL layout, responsive mobile-first UX, form management, client-side routing. | **Confirmed** (PRD §2.2) |
| **Backend Framework** | Laravel 11.x / 12.x | REST API endpoints, input validation, domain business logic, authorization policies, background tasks. | **Confirmed** (PRD §2.2) |
| **Database Engine** | MySQL 8.0+ / MariaDB 10.4+ | Relational schema, transactional integrity, virtual column conditional indexes, UTC timestamping. | **Confirmed** (PRD §2.2) |
| **Authentication Subsystem** | Laravel Sanctum | Session cookie-based SPA authentication (Recommended) or Bearer Token authentication. | **Technical Proposal** (See §5) |
| **Authorization Subsystem** | Laravel Gates & Policies | Per-request row-level security, role verification, active relationship boundary enforcement. | **Technical Proposal** |
| **Media Storage Subsystem** | Laravel `Storage` Abstraction | Abstracted disk driver for direct image and video uploads (Local disk in dev/pilot; S3/R2 in production). | **Confirmed MVP Requirement** (PRD §6.1, MEDIA-03; Provider Open) |
| **Notification Engine** | Laravel Database Notifications | In-app notification persistence, read/unread state management, event-driven notification dispatch. | **Confirmed** (PRD §12.10) |
| **Queue Subsystem** | Laravel Database Queue | Asynchronous execution for notification dispatch and compensating file cleanup jobs. | **Technical Proposal** |

---

## 3. Frontend Architecture

### 3.1 High-Level Application Layout
The React frontend is structured as a feature-driven Single-Page Application. Because FitGolden has three distinct user roles (`Owner`, `Coach`, `Client`) and two operational client states (`Free`, `With Coach`), the frontend application is organized into dedicated architectural zones:

```
src/
├── app/                 # Root providers, router configuration, global context
├── assets/              # Static styling, Arabic RTL fonts, brand icons
├── components/          # Shared, reusable UI widgets (Modals, Badges, Tables, Forms)
├── features/            # Domain-driven functional feature modules
│   ├── auth/            # Login, registration, Owner-assisted reset flow
│   ├── owner/           # Owner dashboard, coach management, audit logs
│   ├── coach/           # Coach workspace, client management, templates
│   ├── client/          # Client dashboard, personal/assigned schedules, history
│   ├── tracking/        # Mobile-first set-by-set workout execution screen
│   ├── exercises/       # Public & private exercise libraries, media player
│   └── notifications/   # In-app notification center, badge counter
├── hooks/               # Custom React hooks (useAuth, useSchedule, useWorkout)
├── services/            # Axios HTTP client, API resource clients, interceptors
└── utils/               # Date formatting (Cairo timezone), Arabic numeral conversions
```

### 3.2 Role-Based Application Areas & Navigation Gates
1. **Visitor Area:** Public Landing view, Client Registration, Login, Owner-assisted recovery instructions. Zero access to platform exercises or dashboards (ROLE-06).
2. **Owner Administrative Area:** System Dashboard, Coach Provisioning, Coach Code Management & Regeneration, Public Exercise Library Management, Coach Private Library Inspector (Read-Only), Audit Log Viewer. Zero visibility into client workout logs, weights, or performance history (OWNER-07).
3. **Coach Workspace Area:** Coach Dashboard, Client Roster, Pending Join Requests Inbox, Private Exercise Library, Reusable Workout Templates, Assigned Schedule Builder & Date Override Manager, Active Client Workout Monitoring. Total isolation from other coaches (COACH-07); immediate revocation upon relationship end (REL-23).
4. **Client Area (Dynamically Rendered by State):**
   - **Client Free State:** Client Dashboard showing personal workout routine, Public Exercise Library browser, Personal Schedule Builder, Coach Code entry form for Join Requests.
   - **Client With Coach State:** Workout-first Dashboard displaying the Coach-Assigned Schedule, assigned day details, Coach notes, Relationship status badge, and "End Relationship" control.
   - **Common Client Capabilities:** Workout Tracking screen (set-by-set autosaving), Workout History & Progress screen (with previous performance), Account Settings (change password, delete account).

---

## 4. Backend Architecture

### 4.1 Layered Backend Structure
The Laravel backend avoids monolithic controllers and brittle model cascades by implementing a **Layered Architecture**:

```
┌────────────────────────────────────────────────────────────────────────┐
│                        LARAVEL API REQUEST PIPELINE                    │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 1. ROUTING & MIDDLEWARE LAYER                                 │
    │    • Sanctum Authenticate (Session Cookie or Bearer Token)    │
    │    • Throttle / Rate Limiting (SEC-03)                        │
    │    • EnsureAccountActive / EnsurePasswordIsChanged            │
    └───────────────────────────────┬───────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 2. VALIDATION LAYER (FormRequests)                            │
    │    • Egyptian Phone Normalization (+20...)                    │
    │    • Input Boundary & Type Validation                         │
    │    • Exercise Type Conditional Rules (TRACK-04, 08-10)        │
    └───────────────────────────────┬───────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 3. AUTHORIZATION LAYER (Policies & Gates)                     │
    │    • Role-Based Checks (Owner / Coach / Client)               │
    │    • Active Relationship Check (Coach -> Client Data)         │
    │    • Exercise Library Ownership Check (Public vs Private)     │
    └───────────────────────────────┬───────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 4. CONTROLLER LAYER (Thin Orchestrators)                      │
    │    • Extracts validated DTOs                                  │
    │    • Calls Domain Services / Actions                          │
    │    • Returns API Resources (JSON)                             │
    └───────────────────────────────┬───────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 5. DOMAIN SERVICE / ACTION LAYER                              │
    │    • Database Transactions (DB::transaction)                  │
    │    • Multi-Entity Workflows (AcceptRequest, TerminateRel)     │
    │    • Schedule Freezing & Deep Cloning Orchestration           │
    │    • Dispatches Domain Events (with afterCommit)              │
    └───────────────────────────────┬───────────────────────────────┘
                                    │
    ┌───────────────────────────────▼───────────────────────────────┐
    │ 6. DATA ACCESS LAYER (Eloquent Models & Query Scopes)         │
    │    • Relational Mapping & Foreign Keys                        │
    │    • Immutable Snapshots on Logged Exercises                  │
    │    • Dynamic Client State Scopes & Accessors                  │
    └───────────────────────────────────────────────────────────────┘
```

---

## 5. Authentication & Authorization Architecture

### 5.1 Deep Evaluation: SPA Authentication vs Personal Access Tokens

For a browser-based React Single-Page Application communicating with a Laravel REST API, there are two distinct authentication patterns available under Laravel Sanctum:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   AUTHENTICATION PATTERNS EVALUATION                   │
├────────────────────────────────────┬───────────────────────────────────┤
│ OPTION A: SANCTUM SPA COOKIE AUTH  │ OPTION B: SANCTUM BEARER TOKENS   │
├────────────────────────────────────┼───────────────────────────────────┤
│ • Transport: HttpOnly, Secure,     │ • Transport: Authorization header │
│   SameSite Cookie.                 │   "Bearer <token>".               │
│ • Storage: Browser cookie jar.     │ • Storage: Browser localStorage   │
│   JavaScript cannot read it.       │   or in-memory JavaScript state.  │
│ • XSS Protection: HIGH. Script     │ • XSS Protection: LOW (if in      │
│   injection cannot steal cookie.   │   localStorage, token is exposed).│
│ • CSRF Protection: REQUIRED. Uses  │ • CSRF Protection: Inherently not │
│   XSRF-TOKEN cookie & header.      │   vulnerable to CSRF.             │
│ • Domain Requirement: Must share   │ • Domain Requirement: Can be on   │
│   same root domain (e.g.           │   completely disparate domains    │
│   app.fitgolden.com + api.         │   (e.g. vercel.app + render.com). │
└────────────────────────────────────┴───────────────────────────────────┘
```

#### Detailed Trade-Off Analysis

1. **Option A: Sanctum SPA Cookie-Based Authentication (Recommended for Same-Root Domain):**
   - **Mechanism:** The frontend calls `/sanctum/csrf-cookie` first to obtain a CSRF token. On login, Laravel issues an encrypted session cookie marked `HttpOnly`, `Secure`, and `SameSite=Lax` (or `None` if cross-subdomain over HTTPS). Subsequent requests automatically transmit the cookie.
   - **Security Advantage:** **Maximum resistance to credential theft via Cross-Site Scripting (XSS).** Malicious JavaScript injected via an npm package or untrusted content cannot extract the session cookie from the browser.
   - **Prerequisite / Constraint:** Requires that the React frontend and the Laravel API reside on the **same top-level domain** (e.g., `app.fitgolden.com` and `api.fitgolden.com`, or served from the same origin).

2. **Option B: Sanctum Personal Access Tokens (Bearer Token Authentication):**
   - **Mechanism:** The login endpoint returns a plaintext token string (`plainTextToken`). The React application attaches this token to every request in the `Authorization: Bearer <token>` header.
   - **Browser Storage Security Problem:**
     - Storing the token in `localStorage` or `sessionStorage` exposes it to any script executing on the origin. An XSS vulnerability allows complete account takeover.
     - Storing the token solely in memory (React state) protects against persistent theft, but the user is logged out on every page reload unless backed by a refresh token cookie.
   - **Deployment Advantage:** Completely decoupled from domain matching; works across disparate third-party domains (e.g. `fitgolden-spa.netlify.app` and `fitgolden-api.fly.dev`).

#### Architectural Recommendation
- **Primary Recommendation:** **Option A (Sanctum SPA Cookie-Based Authentication)** is the recommended architectural target for FitGolden. Fitness applications contain private personal data (body metrics, workout logs); guarding against token theft via `HttpOnly` cookies is superior.
- **Pending Domain Decision:** This recommendation depends on deploying the frontend and backend under the **same parent domain** (e.g., `fitgolden.com`). If the Product Owner chooses hosting that places frontend and backend on distinct root domains, the architecture must fall back to Option B with strict Content Security Policy (CSP) headers.

---

### 5.2 Session Invalidation & Account Lifecycle Hooks
Authentication and session validity are governed by the following per-request lifecycle rules:

1. **Logout (AUTH-14):** In Option A, the session is invalidated (`Auth::guard('web')->logout()`) and the session cookie is cleared. In Option B, the current access token is deleted from `personal_access_tokens`.
2. **Password Change (AUTH-22):** When a user updates their password, all other active sessions and tokens are revoked (`Auth::logoutOtherDevices($newPassword)` in Option A; deleting all tokens except current in Option B).
3. **Owner-Assisted Password Reset (AUTH-17, AUTH-11):** When the Owner sets a temporary password, all existing tokens/sessions for that user are immediately deleted. The `must_change_password` flag is set to `true`, forcing the user to select a new password on their next login before any other API route is accessible.
4. **Account Deactivation (ACCOUNT-09, 19):** When an account is deactivated by the Owner, all active tokens/sessions are instantly revoked. The `EnsureAccountActive` middleware intercepts every request and returns `403 Forbidden` if `account_status === 'deactivated'`.

---

### 5.3 Immediate Access Revocation (ROLE-07 & REL-23)
- Authorization in FitGolden is **stateless and checked on every single request** via Laravel Policies:
  - When a Coach-Client relationship is terminated (by Coach, Client, Owner, or upon Coach deactivation), `coach_client_relationships.status` is set to `'terminated'`.
  - The former Coach's next attempt to view the client's workout logs or schedules triggers `WorkoutSessionPolicy::viewAny`.
  - The policy dynamically verifies:
    ```php
    public function view(User $user, WorkoutSession $session): bool
    {
        if ($user->role === 'client') {
            return $session->client_id === $user->id;
        }
        if ($user->role === 'coach') {
            return CoachClientRelationship::where('coach_id', $user->id)
                ->where('client_id', $session->client_id)
                ->where('status', 'active')
                ->exists();
        }
        return false; // Owner is strictly forbidden (OWNER-07)
    }
    ```
  - Access is revoked the instant the relationship record changes, regardless of cookie or token age.

---

## 6. Data Flow Diagrams

### 6.1 Authentication Flow (Sanctum SPA Cookie Pattern)
```mermaid
sequenceDiagram
    autonumber
    actor User as User (Client / Coach / Owner)
    participant React as React Frontend (SPA)
    participant API as Laravel Backend
    participant DB as MySQL Database

    User->>React: Enters Phone & Password
    React->>API: GET /sanctum/csrf-cookie
    API-->>React: Set-Cookie: XSRF-TOKEN (Readable by JS)
    React->>API: POST /api/auth/login { phone, password }<br/>[Header: X-XSRF-TOKEN]
    Note over API: Normalizes Egyptian phone (+20...)<br/>Checks rate limiter (5 failed / 15 min)
    API->>DB: Query user by canonical phone
    DB-->>API: Returns user record
    Note over API: Verifies Hash::check(password, hash)<br/>Checks account_status === 'active'
    alt Valid Credentials
        API->>DB: Updates last_login_at
        API-->>React: 200 OK + Set-Cookie: fitgolden_session (HttpOnly, Secure)
        React->>React: Updates AuthContext { id, name, role, must_change_password }
        alt must_change_password === true
            React-->>User: Redirects to Mandatory Password Change View
        else Normal User
            React-->>User: Navigates to Role Dashboard
        end
    else Invalid Credentials
        API-->>React: 401 Unauthorized (Generic message)
        React-->>User: Displays error notification
    end
```

---

### 6.2 Join Request & Atomic Acceptance Flow
```mermaid
sequenceDiagram
    autonumber
    actor Client as Client Free
    actor Coach as Coach
    participant React as React Frontend
    participant API as Laravel Backend
    participant DB as MySQL Database

    Client->>React: Submits Coach Code (e.g. FG-7K4M2Q)
    React->>API: POST /api/join-requests { code }
    Note over API: Checks rate limit (max 3/day)<br/>Checks 7-day rejection cooldown<br/>Checks no existing pending request
    API->>DB: INSERT into join_requests (status='pending', expires_at=NOW()+14d)
    API->>DB: Dispatches Notification to Coach (afterCommit)
    API-->>React: 201 Created (Pending)

    Coach->>React: Clicks "Accept Request"
    React->>API: POST /api/join-requests/{id}/accept
    Note over API: Begins DB::transaction with lockForUpdate()<br/>Verifies request still pending<br/>Verifies client still Client Free
    API->>DB: UPDATE join_requests SET status='accepted'
    API->>DB: INSERT into coach_client_relationships (status='active')
    API->>DB: UPDATE workout_schedules SET status='frozen' WHERE type='personal' AND status='active'
    Note over API: Commits Transaction
    API->>DB: Dispatches Notification to Client (afterCommit)
    API-->>React: 200 OK { relationship_id, client_status: "with_coach" }
```

---

## 7. File Storage & Database Consistency

### 7.1 The Transactional Boundary Challenge
Filesystem and cloud storage drivers (e.g., local disk, AWS S3, Cloudflare R2) **cannot participate in relational database transactions**. If a database transaction rolls back, physical files stored on disk do not roll back automatically. Conversely, if physical file deletion fails, a committed database record cannot be rolled back after the fact.

FitGolden resolves this through **Two-Phase Compensating Workflows**:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   STORAGE CONSISTENCY ARCHITECTURE                     │
├───────────────────────────────────┬────────────────────────────────────┤
│ UPLOAD: COMPENSATING ROLLBACK     │ DELETION: AFTER-COMMIT QUEUE       │
├───────────────────────────────────┼────────────────────────────────────┤
│ 1. Validate file & permissions    │ 1. Start DB::transaction           │
│ 2. Write file to private disk     │ 2. Query file paths to be deleted  │
│ 3. Start DB::transaction          │ 3. Delete DB records               │
│ 4. Insert exercise_media record   │ 4. Commit DB::transaction          │
│ 5. IF DB fails -> CATCH block     │ 5. Trigger physical file deletion  │
│    deletes physical file          │    via retryable background job    │
└───────────────────────────────────┴────────────────────────────────────┘
```

---

### 7.2 Media Upload Workflow (Direct Image & Video)
Direct image and direct video uploads are **confirmed MVP capabilities** (PRD §6.1, MEDIA-02, MEDIA-03). The upload workflow guarantees that failed database persistence never leaves orphaned media files:

```mermaid
sequenceDiagram
    autonumber
    actor User as Coach / Owner
    participant API as Laravel Media Controller
    participant Storage as File Storage System (Disk)
    participant DB as MySQL Database

    User->>API: POST /api/exercises/{id}/media (Multipart: image or video)
    Note over API: 1. Validates MIME type, file size bounds<br/>2. Authorizes user (Owner for Public; Coach for Private)
    API->>Storage: 3. Writes binary stream to private disk: Storage::putFile(...)
    Storage-->>API: Returns relative file path: "private/exercises/uuid.mp4"

    rect rgb(240, 248, 255)
        Note over API,DB: Database Transaction Block
        API->>DB: 4. Begin DB::transaction
        API->>DB: INSERT into exercise_media (exercise_id, file_path, mime_type, file_size_bytes)
        alt Database Insert Succeeds
            API->>DB: Commit DB::transaction
            API-->>User: 201 Created { media_id, file_path }
        else Database Insert Fails (Exception)
            API->>DB: Rollback DB::transaction
            Note over API: 5. Compensating Cleanup:
            API->>Storage: Storage::delete("private/exercises/uuid.mp4")
            API-->>User: 500 Internal Server Error (No orphaned file left)
        end
    end
```

---

### 7.3 Media Deletion Workflow (After-Commit Execution)
When an exercise is physically purged (upon Coach account deletion or unreferenced exercise cleanup, LIB-13), physical file deletion is executed **strictly after successful transaction commit**:

```mermaid
sequenceDiagram
    autonumber
    actor System as Domain Service (DeleteCoachAccount)
    participant DB as MySQL Database
    participant Queue as Laravel Background Queue
    participant Storage as File Storage System (Disk)

    Note over System: Step 1: Database Transaction
    System->>DB: Begin DB::transaction
    System->>DB: SELECT file_path FROM exercise_media WHERE exercise_id IN (...)
    DB-->>System: Returns list of file paths: ["path1.jpg", "path2.mp4"]
    System->>DB: DELETE FROM exercise_media WHERE exercise_id IN (...)
    System->>DB: DELETE FROM exercises WHERE id IN (...)
    System->>DB: Commit DB::transaction

    Note over System: Step 2: Post-Commit Physical Deletion
    System->>Queue: Dispatch DeleteMediaFilesJob(paths) with afterCommit()
    Note over Queue: Queue Worker picks up job
    loop For each file path
        Queue->>Storage: Storage::delete(path)
        alt Physical Deletion Fails
            Note over Queue: Retries job up to 3 times with exponential backoff.<br/>If permanently failed, logs to failed_jobs table.<br/>Database remains consistent.
        end
    end
```

---

### 7.4 Protected Media Streaming Delivery (MEDIA-08)
- **Public Exercise Media:** Stored on the public disk; accessible directly via public URL.
- **Coach Private Exercise Media:** Stored strictly on a **private disk** outside the web root (`storage/app/private/exercises/`).
- **Authorized Streaming Endpoint (`GET /api/media/{id}/stream`):**
  1. Authenticates requesting user.
  2. Verifies authorization via `ExerciseMediaPolicy`:
     - Allowed if requesting user is the owning Coach.
     - Allowed if requesting user is the Owner (read-only inspection, OWNER-05).
     - Allowed if requesting user is a Client who has an **active Coach-Client relationship** with the owning Coach AND whose assigned workout schedule currently contains that exercise.
     - Rejected with `403 Forbidden` for all other users.
  3. Returns a streaming response (`Storage::response()`) supporting HTTP `206 Partial Content` (Range headers) for video seeking.

---

## 8. Notification Reliability Architecture

### 8.1 After-Commit Event Dispatching
In-app notifications (Module 14) are generated in response to domain events (e.g., `JoinRequestAccepted`, `ScheduleUpdated`, `RelationshipTerminated`). To guarantee notification reliability without compromising business integrity:

1. **Transactional Decoupling:** Business operations (e.g. accepting a join request) must **commit successfully** to MySQL before notifications are queued.
2. **Laravel `afterCommit` Configuration:** Event listeners and queued notification dispatches specify `$afterCommit = true`. If the database transaction rolls back, zero phantom notifications are dispatched.
3. **Failure Isolation:** If notification dispatching or queue execution fails, **the underlying business transaction is NOT rolled back**. The client remains accepted, the schedule remains assigned.
4. **Queue Resilience & Monitoring:**
   - Notifications are processed via Laravel's database queue driver (`jobs` table).
   - Failed jobs are automatically retried up to 3 times with exponential backoff (`$tries = 3`, `$backoff = [10, 60, 300]`).
   - Unrecoverable failures are written to the `failed_jobs` table for administrative alerting.

---

### 8.2 Schedule Update Notification Batching (SCHEDULE-16 / BR-SCHEDULE-003)
When a Coach makes multiple sequential edits to a client's workout schedule (e.g., modifying day 1, adjusting day 2, replacing an exercise), sending a separate notification for each click would spam the trainee.

```mermaid
sequenceDiagram
    autonumber
    actor Coach as Coach
    participant API as Laravel Schedule Service
    participant Cache as Redis / Cache Store
    participant Queue as Delayed Queue Worker
    participant DB as Notifications Table

    Coach->>API: Edits Schedule Day 1
    API->>Cache: Set client_schedule_edited:{client_id} = timestamp (TTL: 15 min)
    API->>Queue: Dispatch BatchScheduleNotificationJob(client_id) delayed by 15 min
    Coach->>API: Edits Schedule Day 2 (5 mins later)
    API->>Cache: Updates client_schedule_edited:{client_id} = new timestamp
    Note over Queue: After 15 minutes, job executes:
    Queue->>Cache: Checks if recent edits occurred within debounce window
    Queue->>DB: INSERT into notifications (Single aggregated notification: "قام المدرب بتحديث جدولك التدريبي")
```

---

## 9. Security Architecture

### 9.1 Server-Side Validation & Input Sanitization
- All client inputs are strictly validated on the backend using `FormRequest` classes.
- **Canonical Egyptian Phone Normalization:**
  - Converts Arabic-Indic digits (`٠١٢٣٤٥٦٧٨٩`) to standard ASCII digits.
  - Formats numbers into canonical E.164: `+20` followed by 10 digits (`+2010...`, `+2011...`, `+2012...`, `+2015...`).
  - Enforced via custom rule `EgyptianPhoneRule` before uniqueness checks or authentication lookups.

### 9.2 Rate Limiting & Anti-Abuse (SEC-01 to SEC-07)
- **Public Form Protection (SEC-01):** Public client registration is protected by a backend-verified CAPTCHA / anti-bot challenge.
- **Configurable Rate Limits (SEC-03):**
  - **Login:** Maximum 5 failed attempts per 15 minutes per phone number and IP address; triggers a 15-minute lockout.
  - **Registration:** Maximum 5 attempts per hour per IP address.
  - **Coach Code Verification:** Maximum 10 checks per hour per IP address.
  - **Join Requests:** Maximum 3 join requests per 24 hours per Client; 7-day cooldown on re-requesting the same coach after rejection.

### 9.3 Data Protection & Privacy Boundaries
- **Owner Access Boundary (OWNER-07):** The platform owner is strictly restricted from querying client workout performance, schedules, sets, weights, or training progress. Enforced by Eloquent query scopes and controller policies.
- **Sole Client Authorship (TRACK-27):** Coaches cannot edit or delete client workout performance records. The client is the sole author of their workout logs.
- **Multi-Tenant Isolation:** Coaches can never view or manipulate another coach's private exercise library, templates, or clients (COACH-07).

---

## 10. Deployment & Browser Security Architecture

### 10.1 Conceptual Deployment Topology

```
┌────────────────────────────────────────────────────────────────────────┐
│                     CONCEPTUAL DEPLOYMENT TOPOLOGY                     │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                        ┌───────────▼───────────┐
                        │   TLS / HTTPS GATEWAY  │
                        │   (SSL Certificate)   │
                        └───────────┬───────────┘
                                    │
            ┌───────────────────────┴───────────────────────┐
            │                                               │
┌───────────▼───────────┐                       ┌───────────▼───────────┐
│  STATIC WEB SERVER    │                       │  APPLICATION SERVER   │
│  (Nginx / CDN)        │                       │  (Nginx + PHP-FPM)    │
│                       │                       │                       │
│ • Serves React SPA    │                       │ • Laravel 11 API App  │
│ • Production JS / CSS │                       │ • REST API Endpoints  │
│ • RTL Arabic Assets   │                       │ • Supervisor Worker   │
└───────────────────────┘                       └───────────┬───────────┘
                                                            │
                            ┌───────────────────────────────┴───────────────┐
                            │                                               │
                ┌───────────▼───────────┐                       ┌───────────▼───────────┐
                │   DATABASE SERVER     │                       │    STORAGE SUBSYSTEM  │
                │   (MySQL 8.0+)        │                       │   (Local / Cloud Disk)│
                │                       │                       │                       │
                │ • InnoDB Data Files   │                       │ • Private Exercise DB │
                │ • 30-Day Backup Dump  │                       │ • Public Library Media│
                │ • Cairo Timezone Conf │                       │ • Protected Streaming │
                └───────────────────────┘                       └───────────────────────┘
```

### 10.2 Browser Security & Cross-Origin Configuration
1. **Domain Assumptions:**
   - **Recommended Topology (Same-Root Domain):** Frontend at `https://app.fitgolden.com` and Backend API at `https://api.fitgolden.com`.
   - **Stateful Domains (`config/sanctum.php`):**
     ```php
     'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'app.fitgolden.com')),
     ```
   - **Session Cookie Domain (`config/session.php`):**
     ```php
     'domain' => env('SESSION_DOMAIN', '.fitgolden.com'),
     'secure' => true,
     'http_only' => true,
     'same_site' => 'lax',
     ```
2. **CORS Configuration (`config/cors.php`):**
   - `allowed_origins`: Explicitly set to `['https://app.fitgolden.com']` (never `*` when credentials are supported).
   - `supports_credentials`: `true` (permits browser to transmit cookies).
3. **Queue Worker & Process Management:**  
   Laravel queue workers are managed via **Supervisor** (or `systemd`) ensuring automatic restarts on failure:
   ```ini
   [program:fitgolden-worker]
   command=php /var/www/fitgolden/artisan queue:work --tries=3 --timeout=90
   autostart=true
   autorestart=true
   ```
4. **Cron Scheduler:**  
   System crontab executes Laravel scheduler every minute:
   ```cron
   * * * * * cd /var/www/fitgolden && php artisan schedule:run >> /dev/null 2>&1
   ```
5. **Database Backups (ACCOUNT-21):**  
   Nightly automated database dumps (`mysqldump`) stored on encrypted backup storage and retained for exactly 30 days before permanent purging.

---

## 11. Architecture Decisions & Open Questions

### 11.1 Confirmed Architecture Decisions
1. **Direct Image & Video Uploads:** Both direct image uploads and direct video uploads are confirmed MVP capabilities (PRD §6.1, MEDIA-02, MEDIA-03).
2. **Single Authentication Entity:** One shared `users` table for Owner, Coach, and Client accounts (Approved PRD decision).
3. **Dynamically Derived Client State:** Client operational state (`Free` vs `With Coach`) is computed directly from active relationship existence, eliminating dual-state desynchronization.
4. **No-OTP in MVP:** Registration, login, and join requests do not require SMS or email OTP (Confirmed in AUTH-06).
5. **Owner-Assisted Recovery:** Account recovery is conducted via direct Owner assistance with a temporary password and mandatory first-login password change (Confirmed in AUTH-17, AUTH-11).
6. **Decoupled Templates & Schedules:** Assigning a template clones a completely independent copy into the client's workout schedule (Confirmed in WORKOUT-08, 09).
7. **Immutable Workout History Snapshots:** Logged exercises store static copies of exercise name and exercise type at logging time (Confirmed in TRACK-19).

### 11.2 Technical Proposals (Pending Implementation Review)
1. **Authentication Pattern:** Propose **Sanctum SPA Cookie-Based Authentication** as the secure standard against XSS for browser SPAs on same-root domains.
2. **Storage Consistency Pattern:** Propose two-phase upload with compensating rollback, and after-commit queue execution for physical deletions.
3. **Notification Debouncing:** Propose a 15-minute cache-based debounce window for batching coach schedule update notifications.

### 11.3 Open Decisions Requiring Platform Owner Approval
1. **Deployment Domain Matching (Pending Decision):**  
   *Decision Required:* Will the React frontend and Laravel API be hosted on the same root domain (e.g. `app.fitgolden.com` and `api.fitgolden.com`) or on completely disparate domains?  
   *Impact:* Governs whether Sanctum SPA cookie authentication (Option A) can be used, or if Bearer Token storage (Option B) must be adopted.
2. **First Owner Account Provisioning (PRD §13.2 / RN-3):**  
   *Decision Required:* Method for creating the very first platform Owner account.  
   *Recommendation:* Implement a dedicated Artisan command: `php artisan fitgolden:create-owner --phone=...`.
3. **Media Storage Provider & Delivery Strategy (OPEN-11):**  
   *Decision Required:* Cloud object storage vendor selection (AWS S3, Cloudflare R2, DigitalOcean Spaces) vs Local disk for pilot.  
   *Recommendation:* Use Laravel's abstracted `Storage` facade to keep code storage-agnostic.
4. **Coach Storage Quota (MEDIA-10):**  
   *Decision Required:* Numerical storage limit per coach in Milestone M3.
