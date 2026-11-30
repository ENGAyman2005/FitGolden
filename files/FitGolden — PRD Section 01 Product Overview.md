# FitGolden — PRD Section 01: Product Overview

**Version:** 1.1 (revises 1.0) · **Status:** Draft · **Date:** November 2026

*Items marked (Proposed) await approval. Items marked (Open) are unresolved. Everything else follows v1.0 or a confirmed decision.*

---

## Change Log (v1.0 → v1.1)

| # | Section | Change | Status |
| --- | --- | --- | --- |
| 1 | 1.1, 1.4, 1.6 | Terminology unified: Free Mode → **Client Free** | Editorial |
| 2 | 1.2 | Problem statement labeled as assumptions to validate with real coaches | Proposed |
| 3 | 1.4 | Goal 7 renamed from Accessibility to **Simplicity and Mobile-First Experience** (revert if WCAG-level accessibility was intended) | Proposed |
| 4 | 1.7, 1.10 | Paid subscriptions are out of scope whether mandatory or optional | Proposed |
| 5 | 1.6, 1.8, 1.10 | UI language: **Arabic only (RTL)**; English and language switching are out of the MVP | Confirmed |
| 6 | 1.10 | Added email notifications and workout reminders, aligned with the MVP Scope document | Proposed |
| 7 | 1.11–1.13 | Added Constraints, Success Criteria, Glossary | Proposed |
| 8 | 1.9, 1.14 | Account recovery and non-Egyptian phone numbers listed as open decisions | Open |

---

## 1.1 Product Description

FitGolden is an independent fitness platform designed to connect fitness coaches with clients and provide tools for managing workout programs, exercise libraries, and training progress.

The platform allows independent coaches to manage their own clients, create personalized workout schedules, organize private exercise libraries, and monitor client performance.

Clients can either use the platform independently as a **Client Free** or connect with a coach as a **Client With Coach** to receive personalized training programs and guidance.

FitGolden is not designed for a single gym or fitness center. It operates as an independent platform that supports coaches and clients regardless of their physical location.

## 1.2 Problem Statement (Assumptions to Validate)

The following problems are working assumptions. They should be validated with real coaches and trainees before and during the pilot.

- Coaches manage client schedules through spreadsheets, messaging applications, or manually shared files.
- It is difficult to organize and reuse exercise libraries.
- There is no structured way to assign personalized workout programs.
- It is difficult to track actual performance for every workout set.
- Access to historical workout data and progress is limited.
- Clients without a personal coach lack a structured tool to manage their own training.

FitGolden aims to bring these activities together in one organized platform.

## 1.3 Product Vision

To provide an accessible and organized fitness platform where independent coaches can manage their coaching activities professionally, while clients can organize, follow, and track their fitness journeys independently or with a coach.

## 1.4 Product Goals

1. **Coach Management:** Provide independent coaches with dedicated workspaces to manage clients, exercises, and workout schedules.
2. **Client Management:** Enable clients to access workout programs, record performance, and maintain training history.
3. **Exercise Organization:** Provide a shared Public Exercise Library and separate Private Exercise Libraries for coaches.
4. **Workout Tracking:** Support detailed performance tracking at the individual set level.
5. **Flexible Usage:** Support both Client Free and Client With Coach.
6. **Progress Monitoring:** Preserve workout history and make training progress accessible.
7. **Simplicity and Mobile-First Experience (Proposed wording):** Provide a simple, responsive Arabic (RTL) experience suitable for users on mobile phones and computers.

## 1.5 Target Users

FitGolden has three primary user roles:

- **Owner:** Responsible for managing the platform, coaches, clients, and public exercise content.
- **Coach:** An independent fitness coach who manages a private workspace and their own clients.
- **Client:** A trainee who uses FitGolden independently (Client Free) or connects with a coach (Client With Coach).

Detailed permissions and user journeys will be defined in Section 02.

## 1.6 Product Scope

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

## 1.7 Business Model

FitGolden will initially operate as a free-to-use platform. No profit is targeted in the first years.

The MVP will not include:

- Mandatory payments from coaches or clients.
- A payment gateway.
- Paid coach subscriptions, mandatory or optional (Proposed wording).
- Advertising or marketplace commissions.

Potential monetization models may be explored in future product versions, based on actual platform usage and business needs.

## 1.8 Platform and Technical Direction

FitGolden will initially be developed as a Responsive Web Application.

The planned technical architecture is:

- **Frontend:** React.
- **Backend:** Laravel REST API.
- **Database:** MySQL.
- **Architecture:** Separate frontend and backend applications.

The interface must support mobile and desktop screen sizes, with particular attention to the mobile experience.

**Interface language (Confirmed):** The MVP interface is Arabic only, laid out right-to-left (RTL). English and a language switcher are not part of the MVP.

## 1.9 Authentication and Basic Security Direction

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

**Open:** How a user recovers an account after forgetting the password, with no mandatory OTP or email, is not yet decided. Whether non-Egyptian phone numbers are accepted is also open (see 1.14).

Detailed security requirements will be defined in a dedicated section.

## 1.10 Out of Scope for MVP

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

## 1.11 Constraints (Proposed)

- The MVP is built by a single developer working part-time.
- The product is a responsive web application only.
- The product is free to use, with no revenue in the MVP, so running costs (especially storage and bandwidth for video) must stay within what the Owner can fund.
- The Arabic-only interface limits the MVP to Arabic-speaking users.

## 1.12 Success Criteria (Proposed)

The numbers below are placeholders to be set by the Owner before the pilot.

- A coach can complete the core flow end to end: build a library and templates, receive and accept a Join Request, assign a schedule, and view the client's recorded sets.
- A client can record a full workout set by set from a mobile phone.
- History is preserved after a relationship ends or an exercise is removed, as specified in the business rules.
- No coach can access another coach's data, or the data of a client after the relationship ends.
- A pilot with \[N\] real coaches and \[M\] clients runs for \[X\] weeks without a blocking defect.

## 1.13 Glossary

| Term | Meaning |
| --- | --- |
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

## 1.14 Open Decisions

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
