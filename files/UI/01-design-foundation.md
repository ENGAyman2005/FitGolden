# FitGolden — UI/UX Phase 1: Design Foundation

**Version:** 1.0 · **Status:** Draft for review · **Date:** November 2026
**Companion document:** `02-information-architecture.md`

This document sets the visual identity and design principles of FitGolden. It is a design foundation, not a screen design. It contains no mockups, no component designs, and no code.

---

## Table of Contents

1. [Sources, Conventions, and Limitations](#1-sources-conventions-and-limitations)
2. [A. Product Design Direction](#2-a-product-design-direction)
3. [B. Brand & Visual Direction](#3-b-brand--visual-direction)
4. [C. Color System](#4-c-color-system)
5. [D. Typography](#5-d-typography)
6. [E. Spacing & Layout Foundation](#6-e-spacing--layout-foundation)
7. [F. Design Principles](#7-f-design-principles)
8. [G. Design Recommendations & Open Decisions](#8-g-design-recommendations--open-decisions)
9. [Review: Consistency, Completeness, and Unresolved Issues](#9-review-consistency-completeness-and-unresolved-issues)

---

## 1. Sources, Conventions, and Limitations

### 1.1 Sources read

| Source | Status |
|---|---|
| `FitGolden_Master_PRD.md` | Read in full. |
| `FitGolden — PRD Section 04: Business Rules.md` | Read in full. |
| `files/database-design/` | **Not available** in the workspace. |
| `files/system-design/` | **Not available** in the workspace. |
| `files/database-design-audit/` | **Not available** in the workspace. |

Because the database design and system design documents were not available, this foundation was not cross-checked against the data structure or the module boundaries. It relies on the PRD and the Business Rules only.

The UI/UX Pro Max skill's search tool and database were not available in this environment (only its instruction file was present). The recommendations below therefore come from the skill's built-in priority rules (accessibility, touch, layout, typography and color, navigation) and general design practice. They are **not** database matches. All contrast ratios in this document were computed with the WCAG 2.x relative-luminance formula for the exact hex values shown.

### 1.2 What is documented and what is recommended

- **Documented** facts come from the PRD or the Business Rules and are cited by requirement ID (for example AUTH-11) or rule ID (for example BR-LIB-007).
- **Recommended** items are my design proposals. They are labeled **RD-xx** (recommended decision), **AS-xx** (assumption), or **OQ-xx** (open question). None of them is an approved decision.
- Statuses Proposed and Open Decision in the sources are not treated as confirmed requirements.

### 1.3 Product facts that constrain the design

| Fact | Source |
|---|---|
| The interface is Arabic only, right-to-left (RTL). English and a language switcher are out of the MVP. | Master PRD 2.2, 7 (Confirmed) |
| Responsive web application, with particular attention to the mobile experience. | Master PRD 2.2 |
| Three roles (Owner, Coach, Client) and two Client states (Client Free, Client With Coach). | Master PRD 9.1, ROLE-01, ROLE-02 |
| Clients log workouts set by set, mostly on a phone at the gym (the context of use is an assumption to validate). | Master PRD 9.2 (Personas 03 and 04) |
| Numeric inputs for weight, repetitions, duration, and distance accept Arabic-Indic digits (Proposed). | TRACK-24, BR-TRACK-011 |
| Units in the MVP: kilograms and kilometers. | TRACK-22 (Confirmed) |
| The week starts on Saturday. Dates use Africa/Cairo. | SCHEDULE-19 (Confirmed) |
| One developer, part-time. | Master PRD 8.2 (Proposed) |
| Dashboard metrics and content are an open decision. | OPEN-15 |
| Media (images and videos) comes from the Owner and Coaches. Storage and limits are open. | MEDIA-03, MEDIA-07, BR-LIB-019, OPEN-11 |

---

## 2. A. Product Design Direction

The brief asks for an interface that feels professional, modern, premium but accessible, clean, motivating without noise, easy to understand, and suitable for long-term daily use. The table turns each quality into concrete interface consequences for FitGolden.

| Quality | What it means for FitGolden | Consequence for the interface |
|---|---|---|
| **Professional** | Coaches run their business here and Clients trust it with their training history. | Predictable layouts, precise alignment, restrained color, no playful gimmicks. Data is shown exactly (kg, reps, seconds), never rounded for effect. |
| **Modern** | A mobile-first web app used daily on phones. | Current patterns: bottom navigation on mobile, sheets for secondary actions, skeleton loading, clear empty states. No dated patterns such as dense tab bars or tiny controls. |
| **Premium but accessible** | The brand uses charcoal and gold, which can feel exclusive. | Premium comes from spacing, type quality, and consistency, not from decoration. Contrast and touch size are never sacrificed for style. |
| **Clean and organized** | Many screens are lists and forms (clients, exercises, templates, schedules). | One primary action per view, strong grouping, consistent list-detail-edit patterns, generous white space. |
| **Motivating without noise** | The Client should feel progress without clutter. | Motivation comes from showing real data clearly (previous performance, training days) and from clear completion states. No confetti, badges, or gamification, which the PRD does not include. |
| **Easy to understand** | Some users are first-time app users, and all copy is Arabic. | Plain labels, visible labels on every form field, one idea per screen, the state of the Client (Free or With Coach) always visible and explained. |
| **Suitable for long-term daily use** | A Client opens the app several times a week, mid-workout. | Low visual fatigue, stable layout that never shifts, fast entry of sets, predictable navigation that is learned once. |

---

## 3. B. Brand & Visual Direction

### 3.1 Identity cues from the brief

Dark charcoal or near-black, gold as a distinctive accent, white and neutral surfaces, clear typography, modern data visualization, consistent spacing and alignment. No official logo or brand guide was found in the sources (AS-01).

### 3.2 Evaluating the three directions

| Criterion | Dark-first | Light-first | Hybrid (dark shell, light content) |
|---|---|---|---|
| Brand expression (charcoal and gold) | Strong | Weak: charcoal is lost | Strong: charcoal is always present in the shell |
| Readability of Arabic text and dense data (tables, forms, lists) | Good if contrast is managed carefully. Light Arabic text on dark can feel thin. | Very good | Very good in the content area |
| Gold usability | Excellent. Gold on charcoal gives 7.9:1 to 8.6:1. | Poor. Gold text on white gives only 2.1:1. | Good. Gold is used on dark and as a fill with charcoal text. |
| Gym conditions (bright and dim lighting, glare) | Good in dim light, glare-prone in bright light | Good in bright light, harsh in dim light | Balanced: dark chrome frames a calm light work area |
| Coach and Owner work (tables, long forms, many lists) | Tiring over long sessions | Best | Best |
| Cost to build and test (one part-time developer) | One theme, but every chart, status color, and form needs dark variants | One theme | One theme with two surface families |
| Cost of a full dual-theme system | Doubles the work | Doubles the work | Not needed for the MVP |

### 3.3 Recommendation (RD-01)

**Use a hybrid direction with a single theme in the MVP: a dark charcoal application shell around a warm light content canvas, with gold as a restrained accent.**

Reasons:

1. It keeps the charcoal-and-gold identity visible on every screen without forcing long Arabic text and data tables onto a dark background.
2. Gold text on white fails contrast (2.1:1), so gold is used where it works: as a fill with charcoal text, and as an accent on charcoal.
3. Coaches and the Owner work with lists and forms for long periods. A light canvas is easier to read for that work.
4. It avoids building and testing a full second theme, which matters for a solo, part-time build (Master PRD 8.2).
5. It leaves room for a later dark mode without redesigning the system, because every color is a named token (see 4.1).

Where the dark charcoal appears: the navigation shell (desktop sidebar, mobile top bar and bottom bar), and optionally the authentication screens as a brand moment. Where the light canvas appears: all working content.

### 3.4 The gold budget (RD-02)

Gold is the brand's signature, so it is rationed:

| Allowed | Not allowed |
|---|---|
| The one primary call to action in a view (gold fill, charcoal text) | Large gold backgrounds or full-width gold bands |
| Active state of navigation (indicator or icon on charcoal) | Gold body text on light surfaces |
| Key numbers or the current set in workout logging (gold on charcoal, or dark gold on light) | Gold as a status color (it would be confused with warning) |
| Focus ring on dark surfaces | Gradients, glows, metallic effects |
| Highlight chip for the current day or training day | More than one gold-filled button in the same view |

### 3.5 What to avoid

Excessive gold, unnecessary gradients, decorative illustrations, glass or blur effects, heavy shadows, and animated backgrounds. These reduce legibility and add build cost without helping a Client log a set or a Coach assign a schedule.

---

## 4. C. Color System

### 4.1 Token structure

Colors are defined once as **named tokens** and used by name in every screen. Raw hex values are never used directly in screens (this keeps a future dark mode possible without redesign).

Naming pattern: `color.<group>.<role>` for example `color.action.primary`. The tables list each token, its value, its purpose, and its measured contrast.

### 4.2 Core palette (raw values)

| Scale | Step | Hex | Note |
|---|---|---|---|
| Charcoal | 900 | `#14161A` | Near-black. Shell background, primary text on light. |
| Charcoal | 800 | `#1C1F24` | Shell surface. |
| Charcoal | 700 | `#272B32` | Elevated surface on the shell. |
| Charcoal | 600 | `#343A43` | Borders on the shell. |
| Gold | 800 | `#6B540E` | Dark gold for text on light surfaces. |
| Gold | 700 | `#7F640F` | Accent text and icons on light surfaces. |
| Gold | 600 | `#9A7B16` | Chart series, large graphics. |
| Gold | 550 | `#B8932A` | Pressed state of the primary action. |
| Gold | 500 | `#D4AF37` | Brand gold. Primary action fill. |
| Gold | 400 | `#E0BE4A` | Hover state of the primary action, accent on charcoal. |
| Gold | 300 | `#EBD27A` | Soft highlight on charcoal. |
| Gold | 50 | `#FBF5DF` | Tinted highlight on light surfaces. |
| Neutral | 0 | `#FFFFFF` | Card surface. |
| Neutral | 50 | `#F7F6F2` | Content canvas (warm off-white). |
| Neutral | 100 | `#EFEDE6` | Muted or sunken surface. |
| Neutral | 200 | `#E2DFD6` | Dividers. |
| Neutral | 400 | `#8A8780` | Input and control borders. |

### 4.3 Semantic tokens requested in the brief

| Token | Value | Purpose and use | Contrast |
|---|---|---|---|
| **Primary** `color.action.primary` | `#D4AF37` | Fill of the single main action in a view (for example Send request, Save schedule, Log set). Text on it is `#14161A`. Hover `#E0BE4A`, pressed `#B8932A`. | Charcoal on gold: 8.6:1. Hover 10.0:1. Pressed 6.3:1. |
| **Secondary** `color.action.secondary` | `#1C1F24` | Fill of secondary buttons and the shell. Text on it is `#FFFFFF`. Outline variant on light surfaces uses `#14161A` text with a `#8A8780` border. | White on charcoal-800: 16.5:1. |
| **Accent** `color.accent.onLight` | `#7F640F` | Gold used as text or icon on light surfaces (for example the current training day label). Never used as a large fill. | 5.6:1 on white, 5.2:1 on the canvas. |
| **Accent on dark** `color.accent.onDark` | `#E0BE4A` | Gold on the shell: active navigation, key numbers, focus ring. | 9.2:1 on charcoal-800, 7.9:1 on charcoal-700. |
| **Background** `color.bg.canvas` | `#F7F6F2` | Page background of the working area. | See text rows below. |
| **Background (shell)** `color.bg.shell` | `#14161A` | Navigation shell and optional authentication screens. | |
| **Surface** `color.surface.default` | `#FFFFFF` | Cards, lists, forms, tables. | |
| **Surface (muted)** `color.surface.muted` | `#EFEDE6` | Grouped or sunken areas, table headers, disabled fields. | |
| **Surface (shell)** `color.surface.shell` | `#1C1F24` | Cards or panels on the shell. | |
| **Elevated surface** `color.surface.elevated` | `#FFFFFF` + shadow level 2 or 3 | Menus, popovers, dialogs, bottom sheets on the canvas. On the shell: `#272B32`. | |
| **Primary text** `color.text.primary` | `#14161A` | Headings, body, numbers. On the shell: `#FFFFFF`. | 18.1:1 on white, 16.8:1 on the canvas. |
| **Secondary text** `color.text.secondary` | `#565D69` | Supporting text, captions, meta. On the shell: `#A9AFBA`. | 6.6:1 on white, 6.1:1 on the canvas. Shell: 8.2:1 on charcoal-900, 7.5:1 on charcoal-800. |
| **Tertiary text** `color.text.tertiary` | `#6B717C` | Placeholder and hint text on white surfaces only. | 4.9:1 on white. 4.5:1 on the canvas, so avoid it there. |
| **Border (subtle)** `color.border.subtle` | `#E2DFD6` | Dividers and card edges. Decorative only. | 1.3:1 (not relied on to identify a control). |
| **Border (control)** `color.border.control` | `#8A8780` | Borders of inputs, selects, checkboxes, and outlined buttons. | 3.6:1 on white, 3.3:1 on the canvas (meets the 3:1 rule for controls). |
| **Border (shell)** `color.border.shell` | `#343A43` | Dividers on the shell. Decorative only. | |
| **Success** `color.status.success` | `#17744A` on `#E6F4EC` | Request accepted, saved set, workout logged. | 5.8:1 on white, 5.1:1 on its tint. On the shell: `#4CC38A` (7.5:1). |
| **Warning** `color.status.warning` | `#9A4F00` on `#FDF1DE` | Pending states, actions with consequences. Orange hue, kept distinct from brand gold. | 6.0:1 on white, 5.4:1 on its tint. On the shell: `#F0A04B` (7.7:1). |
| **Error** `color.status.error` | `#C0262D` on `#FDECEC` | Validation errors, failed actions, destructive buttons (white text on `#C0262D` is 5.9:1). | 5.9:1 on white, 5.2:1 on its tint. On the shell: `#FF6B6B` (6.0:1). |
| **Information** `color.status.info` | `#1D63A8` on `#E8F1FB` | Neutral notices, explanations of Client state, help text. | 6.2:1 on white, 5.4:1 on its tint. On the shell: `#6CA8E8` (6.6:1). |
| **Focus ring** `color.focus` | `#14161A` on light, `#E0BE4A` on the shell | Keyboard and assistive focus, 2 px with a 2 px offset. | 18.1:1 on white, 10.0:1 on charcoal-900. |

### 4.4 Rules for status colors

1. **Color is never the only signal.** Every status uses an icon and a text label as well as its color. Example: a Join Request shows an icon and the word "Pending" or "Accepted", not just a colored dot.
2. **Gold is not a status color.** The warning color is orange so that brand gold and "warning" are not confused (RD-08).
3. Tinted backgrounds are used for banners and chips, with the status color as text on the tint (all pairs above meet 4.5:1).

### 4.5 Data visualization colors

The PRD limits first-release progress to per-exercise history, training days, and previous performance (PROGRESS-06). Personal records, volume, and advanced analytics are not part of the MVP (BR-PROGRESS-004). Data visualization is therefore small and simple (RD-10).

| Token | Value | Use | Contrast vs white |
|---|---|---|---|
| `color.chart.1` | `#9A7B16` | Primary series (for example weight over time) | 4.0:1 (graphics need 3:1) |
| `color.chart.2` | `#4F6D8F` | Second series if one is ever needed | 5.4:1 |
| `color.chart.3` | `#14161A` | Axes, reference lines, labels | 18.1:1 |

Rules: default to one series; differentiate multiple series by marker shape or line style as well as color; always label values and axes; provide a text or table alternative for each chart.

### 4.6 Theme decision for the MVP (RD-01)

**One theme.** The system has two surface families (shell and canvas) but no user-selectable light or dark mode. Reasons: no requirement in the PRD asks for it, it doubles design and test work, and the tokens above already make a later dark mode a configuration change. Whether a dark "workout focus mode" is wanted is raised as OQ-02.

---

## 5. D. Typography

### 5.1 Context

The interface is Arabic only (Master PRD 2.2). Latin text appears only in limited places: the brand name, unit abbreviations if kept in Latin (OQ-06), and numerals if Western digits are used (OQ-03). Numbers matter a lot: kg, repetitions, seconds as mm:ss, and kilometers.

### 5.2 Font recommendation (RD-03)

| Role | Recommended | Why | Alternative |
|---|---|---|---|
| Primary family for Arabic and Latin | **IBM Plex Sans Arabic** | An Arabic UI face designed to pair with a Latin sans, with a range of weights, so mixed Arabic and Latin labels stay visually aligned. Open source (OFL) and available from Google Fonts. | **Cairo**: widely used for Arabic UI, variable weights, includes Latin. Slightly more characterful. |
| Numerals and metrics | The same family, with **tabular figures** enabled where available | Keeps set values aligned in columns (for example weight and reps across rows). | Verify tabular support in the chosen font (AS-05). |

Use **one family** for the whole UI so Arabic and Latin metrics match. Self-host the font files (performance and privacy) and subset them to Arabic plus Latin digits and basic punctuation.

Assumptions to verify before locking the font: coverage of Arabic-Indic and Western digits, availability of tabular figures, weights actually included, and licensing (AS-05).

### 5.3 Arabic-specific rules

- Never add letter-spacing to Arabic text (it breaks the joining of letters).
- Never use uppercase transforms or italics for emphasis. Use weight instead.
- Use a taller line height than Latin text (Arabic has taller ascenders and dots).
- Avoid text smaller than 12 px, and prefer 14 px or more for anything a Client must read mid-workout.
- Set `lang="ar"` and `dir="rtl"` at the document level. Isolate Latin runs (brand name, units) inside Arabic text so punctuation and numbers do not reorder.

### 5.4 Type scale

Sizes are in px with line heights. Mobile values are the baseline; desktop values apply from the `md` breakpoint.

| Token | Mobile size / line | Desktop size / line | Weight | Use |
|---|---|---|---|---|
| `type.metric.xl` | 32 / 40 | 40 / 48 | 700 | Key number in workout logging (current weight, current reps) and large totals. Tabular figures. |
| `type.metric.l` | 24 / 32 | 28 / 36 | 700 | Set values in lists and history. Tabular figures. |
| `type.h1` | 24 / 34 | 30 / 42 | 700 | Page title. |
| `type.h2` | 20 / 30 | 24 / 34 | 600 | Section title. |
| `type.h3` | 18 / 28 | 20 / 30 | 600 | Card title, exercise name. |
| `type.body` | 16 / 26 | 16 / 26 | 400 | Default text. Line height about 1.6. |
| `type.body.strong` | 16 / 26 | 16 / 26 | 600 | Emphasis within body. |
| `type.body.small` | 14 / 22 | 14 / 22 | 400 | Secondary information, table cells. |
| `type.label` | 14 / 20 | 14 / 20 | 600 | Form labels, button labels (buttons use 16), tabs, chips. |
| `type.caption` | 12 / 18 | 12 / 18 | 400 | Timestamps, helper text. The minimum size in the system. |

Weights: 400 regular, 500 medium (optional), 600 semibold, 700 bold. Do not use light weights for Arabic on mobile.

### 5.5 Presenting numbers and workout metrics

| Rule | Example |
|---|---|
| Use tabular figures so columns line up. | A history list showing 40 / 45 / 50 for weight stays aligned. |
| Show the value large and the unit small beside it. | Weight 45 with the kg label smaller and secondary. |
| Show set results in a consistent order: weight, then repetitions. | "45 × 10" pattern for Weight & Reps (TRACK-04). |
| Duration is shown as mm:ss. | 01:30 for 90 seconds (TRACK-09). |
| Distance is shown in kilometers with decimals where appropriate. | 5.2 km (TRACK-10). |
| Isolate numbers and units as left-to-right runs inside RTL text. | A number does not flip when placed in an Arabic sentence. |
| Accept both Arabic-Indic and Western digits on input. | A Client typing ٤٥ or 45 gets the same value (TRACK-24, Proposed). |
| Choose one digit style for display. | Open question OQ-03. |

---

## 6. E. Spacing & Layout Foundation

### 6.1 Spacing scale

A 4 px base unit.

| Token | Value | Typical use |
|---|---|---|
| `space.1` | 4 px | Icon to label gap, tight chips. |
| `space.2` | 8 px | Between related elements, minimum gap between touch targets. |
| `space.3` | 12 px | Inside compact controls. |
| `space.4` | 16 px | Default padding, page margin on mobile, gap between fields. |
| `space.5` | 20 px | Card padding on mobile. |
| `space.6` | 24 px | Card padding on desktop, page margin on tablet. |
| `space.8` | 32 px | Section separation. |
| `space.10` | 40 px | Large separation, page margin on desktop. |
| `space.12` | 48 px | Hero and empty-state spacing. |
| `space.16` | 64 px | Rare, large page regions. |

Density guidance: workout logging and Client screens use the larger values (spacious, finger-friendly). Owner and Coach tables may use `space.2` to `space.4` for rows (standard density). Two densities are enough for the MVP.

### 6.2 Touch targets

| Rule | Value |
|---|---|
| Minimum interactive size | 44 × 44 px |
| Set-logging inputs and primary workout buttons | 48 px or more in height |
| Minimum gap between adjacent targets | 8 px |
| Hit area may be larger than the visible icon | Yes |

### 6.3 Breakpoints (mobile-first)

| Token | From width | Typical layout |
|---|---|---|
| `bp.xs` | 0 | Phones. Design baseline 360 to 430 px. |
| `bp.sm` | 480 px | Large phones, small tablets in portrait. |
| `bp.md` | 768 px | Tablets. Two-column forms, side-by-side lists. |
| `bp.lg` | 1024 px | Small desktops. Persistent sidebar for Owner and Coach. |
| `bp.xl` | 1280 px | Desktops. Wider tables and two-panel work areas. |

Layouts use fluid widths with a maximum, never fixed pixel containers. No horizontal scrolling at any width. Text must remain usable at 200 percent zoom.

### 6.4 Containers and grid

| Item | Value |
|---|---|
| Grid | 4 columns below 768 px, 8 columns from 768 px, 12 columns from 1024 px |
| Gutters | 16 px, then 24 px |
| Page margins | 16 px, 24 px, then 40 px on large screens |
| Client content column | Maximum 720 px, centered, even on desktop (Client use is mobile-first) |
| Owner and Coach content area | Maximum 1200 px |
| Form column | Maximum 480 to 640 px |
| Desktop sidebar | 264 px expanded, 72 px collapsed, placed on the start side (the right side in RTL) |

### 6.5 Shape, elevation, and shadow

| Token | Value | Use |
|---|---|---|
| `radius.sm` | 6 px | Chips, tags. |
| `radius.md` | 10 px | Buttons, inputs. |
| `radius.lg` | 14 px | Cards, panels. |
| `radius.xl` | 20 px | Bottom sheets, dialogs. |
| `radius.full` | 9999 px | Avatars, pills, switches. |
| `elevation.0` | none | Flat surfaces and cards (use a subtle border instead). |
| `elevation.1` | `0 1px 2px rgba(20,22,26,0.06), 0 1px 3px rgba(20,22,26,0.08)` | Cards that need slight lift. |
| `elevation.2` | `0 4px 12px rgba(20,22,26,0.10)` | Menus and popovers. |
| `elevation.3` | `0 12px 32px rgba(20,22,26,0.16)` | Dialogs and bottom sheets. |

On the dark shell, elevation is shown with a lighter surface (charcoal-800, then charcoal-700) rather than a shadow.

### 6.6 Icon usage

- One outline icon family, a single stroke weight, on a 24 px grid, used at 16, 20, and 24 px. A candidate is Lucide (open source). The choice is confirmed in the component phase (OQ-09).
- Icons support text and do not replace it. Navigation items always have a text label. Icon-only buttons are allowed only for universally understood actions and always carry an accessible name.
- Directional icons (arrows, chevrons, back, progress direction) are **mirrored in RTL**. Non-directional icons (calendar, search, bell) are not mirrored.
- No emoji as icons. Decorative icons are hidden from assistive technology.
- Status icons are paired with status text (see 4.4).

### 6.7 RTL layout rules

Use logical properties (start and end, not left and right). The primary navigation sits on the start side (right). Lists, forms, and charts read right to left. Progress indicators fill from the right. Numeric columns stay aligned. The back action points to the right in RTL.

---

## 7. F. Design Principles

Each principle is a recommendation (RD-xx), anchored to FitGolden behavior.

| # | Principle | What it means | FitGolden example |
|---|---|---|---|
| F1 | **Clarity over decoration** | Every visual element earns its place by helping a task. | On the set-logging view only the current exercise, the previous result, and the input for the current set are prominent. Gold marks the one next action. |
| F2 | **Mobile-first workout interactions** | Workout screens are designed for one hand, in motion, with sweaty fingers. | Large numeric inputs (48 px or more), numeric keypad, steppers for weight and reps, each set saved as it is entered so closing the app loses nothing (TRACK-20, Proposed). |
| F3 | **Consistent interaction patterns** | The same task always works the same way, across roles. | Libraries, clients, templates, and users all follow list, then detail, then edit. The exercise detail view looks the same for Owner, Coach, and Client. |
| F4 | **Clear feedback after actions** | Every action shows its result. | After sending a Join Request the Client sees "Pending" with the option to cancel (REL-26). After saving a set the row shows a saved state. Expiry after 14 days produces a visible outcome (REL-27). |
| F5 | **Minimal cognitive load** | Show what is needed now; reveal detail on demand. | The Client dashboard leads with today's workout. A Client With Coach never sees personal schedule creation, and a Client Free never sees coach-only areas, so there is nothing to misread (BR-ROLE-012). |
| F6 | **Accessible visual hierarchy** | Hierarchy comes from size, weight, and spacing, and passes contrast. | Status chips use icon, text, and color together. Focus is always visible. The system targets WCAG 2.2 AA (OQ-05). |
| F7 | **Safe handling of destructive actions** | Irreversible or far-reaching actions need confirmation that states the consequence. | Deleting an account needs explicit confirmation (ACCOUNT-15). Regenerating a Coach Code states that the old code stops working immediately (REL-07). Ending a relationship states that the assigned schedule is removed and the Coach loses access (REL-31, REL-23). Deleting an exercise explains that it is archived and stays in existing schedules (LIB-11). |
| F8 | **Arabic-first, right-to-left by default** | Layout and language are designed for RTL from the start, not mirrored afterwards. | Navigation on the right, mirrored directional icons, numbers and units isolated as left-to-right runs, no letter-spacing on Arabic. |
| F9 | **Respect the data boundaries** | The interface never hints at data a role may not see. | The Owner's interface contains no workout areas at all (OWNER-07, OWNER-09). A Coach's entry for a Client disappears when the relationship ends (REL-23). |

### Interaction feedback and motion (supporting guidance)

- Respond to every tap within about 100 ms with a visible state (pressed, loading).
- Motion is functional (150 to 250 ms for state changes, a little longer for sheets), eases in and out, and is replaced by an instant change when the user prefers reduced motion (RD-09).
- Forms use visible labels (never placeholder-only), errors next to the field, and helper text for rules such as phone format (Egyptian mobile numbers, AUTH-03).

---

## 8. G. Design Recommendations & Open Decisions

### 8.1 Recommended design decisions (not approved)

| ID | Recommendation | Rationale |
|---|---|---|
| RD-01 | Hybrid direction with one theme: dark charcoal shell, warm light canvas. No theme switch in the MVP. | See 3.3 and 4.6. |
| RD-02 | Gold budget: one gold-filled call to action per view, gold for active state and key numbers, never body text or large areas. | See 3.4. |
| RD-03 | One Arabic-first font family with Latin support (IBM Plex Sans Arabic, with Cairo as the alternative), 16 px base, line height about 1.6. | See 5.2 to 5.4. |
| RD-04 | Tabular figures for all metrics, with numbers and units isolated as left-to-right runs. | See 5.5. |
| RD-05 | 4 px spacing scale, 44 px minimum touch target, 48 px or more for set inputs. | See 6.1 and 6.2. |
| RD-06 | Mobile-first breakpoints (480, 768, 1024, 1280). Client screens optimized for 360 to 430 px. Owner and Coach screens work on desktop and phone. | See 6.3 and 6.4. |
| RD-07 | WCAG 2.2 AA as the accessibility target: 4.5:1 text, 3:1 controls, visible focus, no color-only meaning. | Matches the skill's top-priority checks. Pending OQ-05. |
| RD-08 | Status colors always pair with an icon and text. Warning is orange so it is not confused with brand gold. | See 4.4. |
| RD-09 | Functional motion of 150 to 250 ms, with reduced-motion support. | See section 7. |
| RD-10 | Keep data visualization minimal: per-exercise history and training days only, one series by default, text alternatives. | PROGRESS-06, BR-PROGRESS-004. |
| RD-11 | Self-host and subset the font files. | Performance and privacy. |

### 8.2 Assumptions

| ID | Assumption |
|---|---|
| AS-01 | The palette is derived from the stated identity (charcoal and gold). No official logo, brand guide, or exact brand gold was found in the sources. |
| AS-02 | Clients mostly use a phone at the gym, one-handed, with lighting that varies and a connection that may be unstable. The PRD labels this a persona assumption to validate (Master PRD 9.2). |
| AS-03 | Owner use is mostly on a computer in short sessions. Coach use is on both phone and computer (Master PRD 9.2, personas 01 and 02). |
| AS-04 | The UI/UX Pro Max skill database was unavailable, so recommendations come from its built-in priority rules and general practice, not from database matches. |
| AS-05 | The recommended font covers Arabic and Latin digits, offers tabular figures, and is licensed for self-hosting. This must be verified before it is locked. |
| AS-06 | Exercise media will vary in size, aspect ratio, and quality, because uploads and external links are open (OPEN-11). The design must tolerate that. |
| AS-07 | Contrast ratios were computed for the exact hex values listed. They still need verification on the real components in the next phase. |

### 8.3 Open questions requiring product-owner approval

| ID | Question | Why it matters |
|---|---|---|
| OQ-01 | Is there an official logo, brand guide, or exact brand gold? | The palette here is a proposal built from the description only. |
| OQ-02 | Approve a single hybrid theme for the MVP? Should a dark mode, or a dark workout focus mode, be planned later? | Affects token structure and testing effort. |
| OQ-03 | Which digit style is shown: Western (0 to 9) or Arabic-Indic? Input accepts both (TRACK-24). | Affects every number in the product. Recommendation: Western digits for metrics, pending your view. |
| OQ-04 | Arabic tone: Modern Standard Arabic or Egyptian colloquial? Do labels address users in the masculine, feminine, or a neutral form? | Affects every label and message. The PRD does not say. |
| OQ-05 | Is WCAG-level accessibility intended? Master PRD change log item 3 notes the goal was renamed from "Accessibility" to "Simplicity and Mobile-First" and should revert if WCAG was intended. | Sets the accessibility target and testing scope. |
| OQ-06 | Unit labels in Arabic (for example كجم and كم) or Latin (kg and km)? | Affects how metrics are laid out. |
| OQ-07 | How is the brand name shown: Latin "FitGolden", an Arabic transliteration, or both? | Affects the header and the authentication screens. |
| OQ-08 | Rules for exercise media (aspect ratio, minimum quality, video length)? | Currently open with OPEN-11. The design needs frames that tolerate variety until it is decided. |
| OQ-09 | Confirm the icon family (candidate: Lucide)? | Needed before components are designed. |
| OQ-10 | Date presentation: Arabic month names and which spelling (regional variants differ)? | The week starts on Saturday (confirmed). Date formats are not specified. |

---

## 9. Review: Consistency, Completeness, and Unresolved Issues

### 9.1 Checks

| Check | Result |
|---|---|
| The foundation supports the actual usage scenarios (set logging on mobile, coach lists and forms on desktop) | Yes. Touch sizes, tabular figures, and a light canvas for lists and forms cover both. |
| Mobile use, especially workout logging, is considered | Yes (F2, 6.2, 5.5). |
| Arabic and RTL are treated as primary | Yes (5.3, 6.7, F8). |
| No unapproved feature is introduced as a requirement | Yes. Gamification, themes, and charts beyond PROGRESS-06 are explicitly not proposed. |
| Recommendations are separated from documented facts | Yes (1.2, section 8). |

### 9.2 Unresolved issues

1. **Source documents missing.** The database design, system design, and audit folders were not available, so no cross-check with the data structure was possible.
2. **Skill database unavailable.** The palette and font choices are not database-verified (AS-04).
3. **Brief versus PRD on language.** The brief asks to consider English content and mixed Arabic and English labels. The PRD makes the interface Arabic only (English is out of the MVP). This document designs for Arabic first and supports Latin only for the brand name, units, and digits. It does not resolve the difference silently; OQ-03, OQ-06, and OQ-07 depend on it.
4. **Font and digit details unverified** (AS-05, OQ-03).
5. **Dashboard content is open** (OPEN-15), so nothing in this foundation defines dashboard layout.
6. **Gold and warning proximity.** Gold and orange are close in hue. The pairing rule in 4.4 mitigates this, but it should be tested with real users.

**Stop point:** this document ends the Design Foundation. No screen design, component design, or code has been started. Review and approval are needed before detailed screen design.
