# FitGolden — Complete Entity Relationship Diagram (ERD)
**Document ID:** `04-fitgolden-erd`  
**Revision:** 2.0 (Post-Review Alignment) · **Date:** November 2026  
**Target Engine:** MySQL 8.0+ / MariaDB 10.4+  

---

## 1. Master System ERD (Complete Global Overview)

The diagram below represents the complete FitGolden schema comprising **18 Core Domain Tables** and **2 Framework Support Tables** (`NOTIFICATIONS`, `PERSONAL_ACCESS_TOKENS`).

```mermaid
erDiagram
    USERS ||--o{ COACH_CODES : "generates (Coach)"
    USERS ||--o{ JOIN_REQUESTS : "submits (Client)"
    USERS ||--o{ JOIN_REQUESTS : "receives (Coach)"
    COACH_CODES ||--o{ JOIN_REQUESTS : "used in"
    USERS ||--o{ COACH_CLIENT_RELATIONSHIPS : "participates (Coach)"
    USERS ||--o{ COACH_CLIENT_RELATIONSHIPS : "participates (Client)"
    USERS ||--o{ COACH_CLIENT_RELATIONSHIPS : "terminated by"

    USERS ||--o{ EXERCISES : "owns (Coach private)"
    EXERCISES ||--o{ EXERCISE_MEDIA : "contains"

    USERS ||--o{ WORKOUT_TEMPLATES : "creates (Coach)"
    WORKOUT_TEMPLATES ||--|{ WORKOUT_TEMPLATE_DAYS : "structured into"
    WORKOUT_TEMPLATE_DAYS ||--o{ WORKOUT_TEMPLATE_EXERCISES : "contains"
    EXERCISES ||--o{ WORKOUT_TEMPLATE_EXERCISES : "prescribed in"

    USERS ||--o{ WORKOUT_SCHEDULES : "follows (Client)"
    USERS ||--o{ WORKOUT_SCHEDULES : "assigns (Coach)"
    COACH_CLIENT_RELATIONSHIPS ||--o{ WORKOUT_SCHEDULES : "governs"
    WORKOUT_SCHEDULES ||--|{ WORKOUT_SCHEDULE_DAYS : "structured into"
    WORKOUT_SCHEDULE_DAYS ||--o{ WORKOUT_SCHEDULE_EXERCISES : "contains"
    EXERCISES ||--o{ WORKOUT_SCHEDULE_EXERCISES : "prescribed in"

    WORKOUT_SCHEDULES ||--o{ SCHEDULE_DATE_OVERRIDES : "customized by"
    SCHEDULE_DATE_OVERRIDES ||--o{ SCHEDULE_OVERRIDE_EXERCISES : "contains"
    EXERCISES ||--o{ SCHEDULE_OVERRIDE_EXERCISES : "prescribed in"

    USERS ||--o{ WORKOUT_SESSIONS : "performs (Client)"
    WORKOUT_SCHEDULES ||--o{ WORKOUT_SESSIONS : "guided by (optional)"
    WORKOUT_SESSIONS ||--|{ LOGGED_EXERCISES : "records"
    EXERCISES ||--o{ LOGGED_EXERCISES : "referenced in (optional)"
    LOGGED_EXERCISES ||--|{ WORKOUT_SETS : "tracked in"

    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "performed by (Actor)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "authenticates"

    USERS {
        bigint id PK
        varchar name
        varchar phone UK "Canonical E.164 (+20...)"
        varchar password
        enum role "owner, coach, client"
        enum account_status "active, deactivated"
        boolean must_change_password
        timestamp deactivated_at
        timestamp password_changed_at
        timestamp created_at
    }

    COACH_CODES {
        bigint id PK
        bigint coach_id FK
        varchar code UK "Random (e.g. FG-7K4M2Q)"
        enum status "active, revoked"
        bigint active_coach_id UK "Virtual column for max 1 active"
        timestamp created_at
        timestamp invalidated_at
    }

    JOIN_REQUESTS {
        bigint id PK
        bigint client_id FK
        bigint coach_id FK
        bigint coach_code_id FK
        enum status "pending, accepted, rejected, cancelled, expired"
        bigint pending_client_id UK "Virtual column for max 1 pending"
        timestamp expires_at "14-day expiry"
        timestamp status_updated_at "7-day cooldown"
    }

    COACH_CLIENT_RELATIONSHIPS {
        bigint id PK
        bigint coach_id FK
        bigint client_id FK
        enum status "active, terminated"
        bigint active_client_id UK "Virtual column for max 1 active coach"
        timestamp started_at
        timestamp ended_at
        bigint ended_by_user_id FK
        enum ended_reason
    }

    EXERCISES {
        bigint id PK
        bigint coach_id FK "NULL = Public, Coach ID = Private"
        varchar name
        text description
        enum exercise_type "weight_reps, bodyweight, duration, distance"
        boolean is_archived
        timestamp archived_at
    }

    EXERCISE_MEDIA {
        bigint id PK
        bigint exercise_id FK
        enum media_type "image, video"
        enum source_type "upload, external_link"
        varchar file_path
        varchar external_url
        smallint sort_order
    }

    WORKOUT_TEMPLATES {
        bigint id PK
        bigint coach_id FK
        varchar name
        text description
    }

    WORKOUT_TEMPLATE_DAYS {
        bigint id PK
        bigint template_id FK
        tinyint day_of_week "1=Sat .. 7=Fri"
        varchar name
        boolean is_rest_day
        tinyint sort_order
    }

    WORKOUT_TEMPLATE_EXERCISES {
        bigint id PK
        bigint template_day_id FK
        bigint exercise_id FK
        smallint sort_order
        smallint target_sets
        varchar target_reps
        decimal target_weight_kg
        int target_duration_seconds
        decimal target_distance_km
    }

    WORKOUT_SCHEDULES {
        bigint id PK
        bigint client_id FK
        bigint coach_id FK "CASCADE on Coach delete (REL-31)"
        bigint relationship_id FK "SET NULL on rel end"
        varchar name
        enum type "personal, coach_assigned"
        enum status "active, frozen, replaced, archived"
        bigint active_client_id UK "Virtual column for max 1 active"
    }

    WORKOUT_SCHEDULE_DAYS {
        bigint id PK
        bigint schedule_id FK
        tinyint day_of_week "1=Sat .. 7=Fri"
        varchar name
        boolean is_rest_day
        tinyint sort_order
    }

    WORKOUT_SCHEDULE_EXERCISES {
        bigint id PK
        bigint schedule_day_id FK
        bigint exercise_id FK
        smallint sort_order
        smallint target_sets
        varchar target_reps
        decimal target_weight_kg
        int target_duration_seconds
        decimal target_distance_km
    }

    SCHEDULE_DATE_OVERRIDES {
        bigint id PK
        bigint schedule_id FK
        date override_date UK "Africa/Cairo calendar date"
        boolean is_rest_day
        varchar name
    }

    SCHEDULE_OVERRIDE_EXERCISES {
        bigint id PK
        bigint schedule_date_override_id FK
        bigint exercise_id FK
        smallint sort_order
        smallint target_sets
        varchar target_reps
        decimal target_weight_kg
        int target_duration_seconds
        decimal target_distance_km
    }

    WORKOUT_SESSIONS {
        bigint id PK
        bigint client_id FK "Permanent Client Owner"
        bigint schedule_id FK "SET NULL on schedule delete"
        date session_date "Africa/Cairo calendar date"
        enum status "in_progress, completed"
        timestamp started_at
        timestamp completed_at
    }

    LOGGED_EXERCISES {
        bigint id PK
        bigint session_id FK
        bigint exercise_id FK "SET NULL on exercise delete"
        varchar exercise_name_snapshot "TRACK-19 Immutable"
        enum exercise_type_snapshot "TRACK-19 Immutable"
        smallint sort_order
    }

    WORKOUT_SETS {
        bigint id PK
        bigint logged_exercise_id FK
        smallint set_number UK
        decimal weight_kg "For weight_reps"
        smallint reps "For weight_reps and bodyweight"
        decimal added_weight_kg "For bodyweight"
        int duration_seconds "For duration"
        decimal distance_km "For distance"
        boolean is_completed
        boolean is_edited "TRACK-25"
        timestamp last_updated_at "TRACK-16"
    }

    NOTIFICATIONS {
        char id PK "UUID"
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
        timestamp created_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK "Nullable on actor delete"
        varchar action
        varchar target_type
        bigint target_id
        varchar ip_address
        json metadata "Non-sensitive identifiers only"
        timestamp created_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        varchar name
        varchar token UK
        timestamp last_used_at
        timestamp expires_at
    }
```

---

## 2. Modular Sub-ERDs

### Sub-Module A: Authentication, Coach Codes & Relationship Lifecycle
*Demonstrates dynamic derivation of Client State from active relationship.*
```mermaid
erDiagram
    USERS ||--o{ COACH_CODES : "owns (Coach)"
    USERS ||--o{ JOIN_REQUESTS : "submits (Client)"
    USERS ||--o{ JOIN_REQUESTS : "reviews (Coach)"
    COACH_CODES ||--o{ JOIN_REQUESTS : "identifies target"
    USERS ||--o{ COACH_CLIENT_RELATIONSHIPS : "coach participant"
    USERS ||--o{ COACH_CLIENT_RELATIONSHIPS : "client participant"

    USERS {
        bigint id PK
        varchar phone UK
        varchar role "owner, coach, client"
        varchar account_status "active, deactivated"
        boolean must_change_password
    }

    COACH_CODES {
        bigint id PK
        bigint coach_id FK
        varchar code UK
        varchar status "active, revoked"
        bigint active_coach_id UK
    }

    JOIN_REQUESTS {
        bigint id PK
        bigint client_id FK
        bigint coach_id FK
        bigint coach_code_id FK
        varchar status "pending, accepted, rejected, cancelled, expired"
        bigint pending_client_id UK
        timestamp expires_at
    }

    COACH_CLIENT_RELATIONSHIPS {
        bigint id PK
        bigint coach_id FK
        bigint client_id FK
        varchar status "active, terminated"
        bigint active_client_id UK
        timestamp started_at
        timestamp ended_at
    }
```

---

### Sub-Module B: Exercise Libraries, Media & Reusable Templates
*Demonstrates library separation (Public vs Coach Private) and template composition.*
```mermaid
erDiagram
    USERS ||--o{ EXERCISES : "manages (Public/Private)"
    EXERCISES ||--o{ EXERCISE_MEDIA : "attaches"
    USERS ||--o{ WORKOUT_TEMPLATES : "creates (Coach)"
    WORKOUT_TEMPLATES ||--|{ WORKOUT_TEMPLATE_DAYS : "schedules into"
    WORKOUT_TEMPLATE_DAYS ||--o{ WORKOUT_TEMPLATE_EXERCISES : "prescribes"
    EXERCISES ||--o{ WORKOUT_TEMPLATE_EXERCISES : "referenced in"

    EXERCISES {
        bigint id PK
        bigint coach_id FK "NULL = Public Library"
        varchar name
        varchar exercise_type
        boolean is_archived
    }

    EXERCISE_MEDIA {
        bigint id PK
        bigint exercise_id FK
        varchar media_type "image, video"
        varchar source_type "upload, external_link"
        varchar file_path
        varchar external_url
    }

    WORKOUT_TEMPLATES {
        bigint id PK
        bigint coach_id FK
        varchar name
    }

    WORKOUT_TEMPLATE_DAYS {
        bigint id PK
        bigint template_id FK
        tinyint day_of_week "1=Sat .. 7=Fri"
        varchar name
        boolean is_rest_day
    }

    WORKOUT_TEMPLATE_EXERCISES {
        bigint id PK
        bigint template_day_id FK
        bigint exercise_id FK
        smallint target_sets
        varchar target_reps
        decimal target_weight_kg
    }
```

---

### Sub-Module C: Assigned Schedules, Overrides & Independence
*Demonstrates schedule isolation and date-specific customization.*
```mermaid
erDiagram
    USERS ||--o{ WORKOUT_SCHEDULES : "owns (Client)"
    USERS ||--o{ WORKOUT_SCHEDULES : "assigns (Coach)"
    COACH_CLIENT_RELATIONSHIPS ||--o{ WORKOUT_SCHEDULES : "governs"
    WORKOUT_SCHEDULES ||--|{ WORKOUT_SCHEDULE_DAYS : "weekly routine"
    WORKOUT_SCHEDULE_DAYS ||--o{ WORKOUT_SCHEDULE_EXERCISES : "routine exercises"
    EXERCISES ||--o{ WORKOUT_SCHEDULE_EXERCISES : "prescribes"
    WORKOUT_SCHEDULES ||--o{ SCHEDULE_DATE_OVERRIDES : "custom dates"
    SCHEDULE_DATE_OVERRIDES ||--o{ SCHEDULE_OVERRIDE_EXERCISES : "custom exercises"
    EXERCISES ||--o{ SCHEDULE_OVERRIDE_EXERCISES : "prescribes"

    WORKOUT_SCHEDULES {
        bigint id PK
        bigint client_id FK
        bigint coach_id FK
        bigint relationship_id FK
        varchar type "personal, coach_assigned"
        varchar status "active, frozen, replaced, archived"
        bigint active_client_id UK
    }

    WORKOUT_SCHEDULE_DAYS {
        bigint id PK
        bigint schedule_id FK
        tinyint day_of_week
        varchar name
        boolean is_rest_day
    }

    SCHEDULE_DATE_OVERRIDES {
        bigint id PK
        bigint schedule_id FK
        date override_date UK
        boolean is_rest_day
    }
```

---

### Sub-Module D: Set-by-Set Tracking, History & Snapshot Safety
*Demonstrates immutable snapshots preserving history regardless of exercise/coach deletion.*
```mermaid
erDiagram
    USERS ||--o{ WORKOUT_SESSIONS : "performs (Client)"
    WORKOUT_SCHEDULES ||--o{ WORKOUT_SESSIONS : "links to (SET NULL)"
    WORKOUT_SESSIONS ||--|{ LOGGED_EXERCISES : "contains"
    EXERCISES ||--o{ LOGGED_EXERCISES : "links to (SET NULL)"
    LOGGED_EXERCISES ||--|{ WORKOUT_SETS : "recorded sets"

    WORKOUT_SESSIONS {
        bigint id PK
        bigint client_id FK "Permanent Owner"
        bigint schedule_id FK "SET NULL on delete"
        date session_date "Cairo date"
        varchar status
    }

    LOGGED_EXERCISES {
        bigint id PK
        bigint session_id FK
        bigint exercise_id FK "SET NULL on delete"
        varchar exercise_name_snapshot "TRACK-19 Immutable"
        varchar exercise_type_snapshot "TRACK-19 Immutable"
    }

    WORKOUT_SETS {
        bigint id PK
        bigint logged_exercise_id FK
        smallint set_number UK
        decimal weight_kg
        smallint reps
        decimal added_weight_kg
        int duration_seconds
        decimal distance_km
        boolean is_completed
        boolean is_edited
        timestamp last_updated_at
    }
```
