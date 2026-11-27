# RESKYO — Chapter III: UI/UX Design & Prototyping

> Phase 4 deliverable. This panel describes the system's final visual identity and
> interaction design, the style guide that implements it, the mockup prototype
> used for validation, and the result of the usability check. It is the design
> contract that Phases 5 (Laravel Blade dashboard) and 6 (Flutter app) build from.

---

## 1. Design approach

RESKYO's UI/UX was produced **after** the Phase 2 data model so that every screen,
label, and status badge maps 1:1 to a real database value. The design is
**presentation-layer**: the same system, the same look, whether the pixels are
server-rendered Blade or client-rendered Flutter.

Three audiences, three visual surfaces:
- **Resident** (Flutter, phone) — the reporting flow, its status timeline, and history.
- **Responder** (Flutter, phone) — dispatch work queue, navigation handoff, availability.
- **Admin** (Blade, browser) — the coordination dashboard, live map, and partner agencies.

The visual identity is driven by the official RESKYO mark, which was finalized and
exported as part of this phase (vector SVG masters plus a complete PNG family for
Play Store, adaptive icons, web manifest, apple-touch-icon, and favicon).

### Sources of truth
- Official brand mark: `docs/ui-ux/assets/brand/` (mirrored to both product codebases).
- Style guide (tokens, components, vocabularies): `docs/ui-ux/style-guide.md`.
- Interactive prototype: `docs/ui-ux/mockup-gallery.html`.

---

## 2. Finalized style guide (abstract)

The complete guide is `docs/ui-ux/style-guide.md`; the essentials:

- **Brand mark** — shield split red `#E01D25` (left) / navy `#011A38` (right) with a
  red GPS pin at its center: *protection + location*. Official assets only; never
  redrawn; never split the two halves; clear space ≥ 1/8 of mark height.
- **Palette** — red and navy are the only hero colors; everything else is functional.
  Status colors apply in both light and dark mode with the same meaning:
  amber = pending/awaiting, teal = ongoing/available, green = resolved/completed,
  blue = dispatched/info, grey = declined/neutral.
- **Typography** — Nunito Sans (Google Fonts), 800/700/600/400; display 32–38px,
  body 14–16px, caption 11–12px.
- **Layout** — spacing scale 4/8/16/24/32/48, radius sm/md/lg/xl = 8/12/16/24, pill
  radius 999. Phone gutter 16 px; dashboard gutter 24 px.
- **Rule** — never communicate status with color alone; every status is a pill with
  dot/icon + text label.

### The two status vocabularies (Phase 0 step 3)

Each screen uses exactly one vocabulary; mixing is a defect.

**Resident-facing** (`emergency_incidents.status`): Pending Verification (amber) →
Dispatched (blue) → Ongoing (teal) → Resolved (green). This same 4-step set drives
the resident timeline.

**Responder-facing** (`dispatches.status`): Assigned (amber) → Accepted (blue) →
Declined (grey) → En Route (purple) → Arrived on Scene (teal) → Operation Ongoing
(teal) → Incident Completed (green). Availability: Available (green) / On Shift
(amber) / Offline (grey).

Incident type chips: Vehicular Accident (orange), Medical Emergency (red), Fire
(deep orange), Rescue Operation (blue), Other (grey).

---

## 3. Prototype

`docs/ui-ux/mockup-gallery.html` is a self-contained, dependency-free prototype of
all 18 screens across the three roles, with role tabs (All / Resident / Responder /
Admin) and a light/dark theme toggle:

| Role | Frames |
|---|---|
| Resident (phone) | Splash, Login, Register, Home map, Report Incident, Report Status, Incident History |
| Responder (phone) | Home (availability + ranked dispatch list), Dispatch Detail, Route/Navigate, Profile |
| Admin (browser) | Login, Dashboard, Live Map, Incident List, Responder Management, **Partner Agency Coordination**, Analytics |

Two additions required by Phase 4 and not present in the original (Supabase-era)
mockup:

1. **Partner Agency Coordination** — admin screen listing `partner_agencies`
   (name, type, contact, support history from `incident_agency_supports`), styled
   to match Responder Management, plus a recent-coordination log.
2. **Offline-state indicator** — the amber chip *"Saved — will send when back
   online"* on the resident Report Incident screen, defined in §5.6 of the style
   guide and reused for any offline-outbox state.

Distance logic (Haversine) is surfaced on the Dispatch Detail screen so a
responder sees *how far* a dispatch is before accepting. A* route planning is out
of scope; the Route screen hands off to Google Maps via `url_launcher`.

---

## 4. Usability test

Protocol, task scripts, and log templates: `docs/ui-ux/usability-testing.md`.
The protocol calls for a cold-walk with 3–5 outside testers (one per role,
20–25 min each) against the gallery before Phases 5/6 build the real views.

**Status of this run: protocol prepared; tester sessions are an external/QA
activity and their results are to be recorded here as they complete.** The
following summary is a template — replace it with the real per-session table and
decisions once the walk-throughs happen:

| Session | Role task | Critical | Major | Minor | Overall (1–5) |
|---|---|---|---|---|---|
| T1 | Resident | | | | |
| T2 | Resident | | | | |
| T3 | Responder | | | | |
| T4 | Responder | | | | |
| T5 | Admin | | | | |

Findings log (fill per severity, then decisions):
| # | Finding | Severity | Decision | Where applied |
|---|---|---|---|---|
| 1 | | | | |

Known watch-points already flagged in the protocol (pre-empt these during the
build): the pinned Submit affordance on Report Incident (§5.1, §5.6), the
un-fused *Arrived on Scene / Operation Ongoing* pair in the responder vocabulary,
and the Partner Agency Coordination sidebar entry being easy to reach from
Responder Management in the admin dashboard.

---

## 5. Design decisions recorded

| Decision | Rationale |
|---|---|
| Status vocabularies stay disjoint per screen | Phase 0 step 3; the resident is never shown responder internals and vice versa |
| Color alone never communicates status | Accessibility; every badge carries icon/dot + label |
| Red is reserved for primary action + danger | One strong call-to-action per screen; brand consistency |
| Availability is an explicit segmented toggle, not a hidden setting | Responders must control their reachability |
| Distance shown pre-accept | Reduces declined dispatches; trust in ranking |
| Admin tables share one anatomy (icon+name / badge / actions) | The two new Phase 5 screens stay consistent |
| Dark mode is navy-tinted, not a color negative | Brand red/navy carry across modes |

---

## 6. Deliverables produced in this phase

| Artifact | Path | Consumer |
|---|---|---|
| Style guide | `docs/ui-ux/style-guide.md` | Phases 5 & 6 |
| Mockup prototype | `docs/ui-ux/mockup-gallery.html` | Validation, Phases 5 & 6 screen specs |
| Usability protocol + results | `docs/ui-ux/usability-testing.md` | QA, Chapter III evidence |
| Brand SVGs | `docs/ui-ux/assets/brand/*.svg` | Flutter + Blade + exports |
| Icon PNG family | `docs/ui-ux/assets/brand/*.png` | Play Store, adaptive icon, web manifest, favicon |
| Icon generator (re-runnable) | `docs/ui-ux/scripts/generate-icons.ps1` | Rebuild PNGs from the vector spec |
| Product mirrors | `reskyo_mobile_app/assets/brand/`, `reskyo-backend/public/images/brand/` | Phase 5/6 runtime assets |
