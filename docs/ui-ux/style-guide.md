# RESKYO — Finalized Style Guide (Phase 4)

> Source of truth for every screen built in Phases 5 (Laravel Blade dashboard) and
> 6 (Flutter app). UI/UX is presentation-layer and is independent of the API
> underneath — the same system, the same look, whether the pixels are server-rendered
> Blade or client-rendered Flutter.

---

## 1. Brand mark

The RESKYO mark is a **shield split vertically — red `#E01D25` (left) / navy
`#011A38` (right) — with a red GPS pin at its center.** It reads as
*"protection + location"*, which is the whole thesis of the system.

### Usage rules

| Rule | Detail |
|---|---|
| Use the official asset | `reskyo-logo.svg` (color), `reskyo-logo-white.svg` (monochrome for navy surfaces). Never redraw or reinterpret the mark. |
| Both halves always together | The red/navy split and the pin are one mark. Do not crop, re-color, or separate them. |
| On navy surfaces | Use the white cutout variant so the pin reads as a punched-out hole. |
| On light surfaces | Use the full-color mark. |
| Minimum size | Never below 24 px on screens; 16 px favicon is the absolute floor (uses the full-color mark, no text). |
| Clear space | Keep at least 1/8 of the mark height clear on all sides. |
| Backgrounds | Transparent, or on the white tile (`app-icon.svg`). Never place the color mark on an unrelated gradient. |

### Asset inventory

| File | Purpose | Consumer |
|---|---|---|
| `reskyo-logo.svg` | Master color mark, vector | Flutter app bar/splash, Blade `<img>`, PDF export |
| `reskyo-logo-white.svg` | Monochrome mark for navy app bars & sidebar | Flutter + Blade dark headers |
| `app-icon.svg` | White rounded tile + mark | Launcher / listing artwork source |
| `app-icon-512.png` | Play Store listing icon | Flutter release build |
| `app-icon-432.png` | Android adaptive icon full canvas | Flutter `android/` mipmaps |
| `app-icon-108.png` | Android adaptive-icon safe zone (108×108 dp) | Flutter `android/` |
| `app-icon-192.png` | Web app manifest icon | Blade PWA manifest |
| `apple-touch-icon-180.png` | iOS / home-screen bookmark | Blade `<head>` |
| `favicon-32.png`, `favicon-16.png` | Dashboard favicon | Blade `<head>` |
| `ic_launcher-{mdpi,hdpi,xhdpi,xxhdpi,xxxhdpi}.png` | Android legacy launcher icons (48/72/96/144/192) | Flutter `android/app/src/main/res/mipmap-*` |

All assets live in `docs/ui-ux/assets/brand/` (master) and are mirrored into
`reskyo-backend/public/images/brand/` and `reskyo_mobile_app/assets/brand/`.

---

## 2. Color palette

Derived from the logo. **Primary red and primary navy are the only hero colors;
everything else is functional.**

### Brand & surface

| Token | Value | Usage |
|---|---|---|
| `--rk-red` / `primary` | `#E01D25` | Primary actions, the Report Emergency button, active nav, alert accents, resident danger states |
| `--rk-navy` / `primary-dark` | `#011A38` | App bars, sidebar, splash, hero panels, footer |
| `--rk-navy-2` | `#0B2A52` | Navy gradient start (with `#011A38`) |
| `--rk-surface` | `#FFFFFF` | Cards, inputs, tables |
| `--rk-bg` | `#F5F5F5` | App scaffold background (light mode) |
| `--rk-bg-dark` | `#0B1220` | App scaffold background (dark mode) |
| `--rk-surface-dark` | `#101A2E` | Cards in dark mode |

### Functional (status) colors — applied in BOTH modes

| Token | Value | Semantic |
|---|---|---|
| `--rk-amber` | `#F9A825` | Pending / in-progress / awaiting action |
| `--rk-teal` | `#00838F` | Available / ongoing / active work |
| `--rk-green` | `#2E7D32` | Resolved / completed / approved |
| `--rk-blue` | `#1565C0` | Informational / en route / verified |
| `--rk-grey` | `#757575` | Declined / dismissed / neutral |
| `--rk-danger` | `#E01D25` | Error (shares the primary red) |

> Rule: **never communicate status with color alone.** Every status badge carries a
> dot/icon + a text label (see §5).

### Dark mode

Dark mode is not a negative of light mode. Use the same brand red/navy and the same
status colors on navy-tinted surfaces:
- Scaffold `#0B1220`, cards `#101A2E`, borders `rgba(255,255,255,.08)`.
- Text: primary `#F5F7FA`, secondary `#A6B0C0`.
- Status badge background tints stay the same hue at ~12–15% opacity.

---

## 3. Typography

| Role | Family | Weight | Size | Color |
|---|---|---|---|---|
| Display / brand wordmark | Nunito Sans (Google Fonts) | 800 | 32–38 | navy (light) / white (dark) |
| H1 (headlineLarge) | Nunito Sans | 700 | 28 | navy |
| H2 (headlineMedium) | Nunito Sans | 700 | 22 | navy |
| H3 (headlineSmall) | Nunito Sans | 600 | 18 | text-primary |
| Body | Nunito Sans | 400 | 14–16 | text-primary |
| Label / button | Nunito Sans | 700 | 14 | on-color |
| Caption | Nunito Sans | 400 | 11–12 | text-secondary |

Fallback stack (Blade / offline): `"Nunito Sans", "Segoe UI", system-ui, -apple-system, sans-serif`.
Letter-spacing on the wordmark: `0.05em`–`0.1em`.

**Badge labels** use the same family, `600–700` weight, `12px`, all-caps only for
the RESPONDER status words are **not** all-caps — keep natural casing.

---

## 4. Spacing, radius, elevation

| Token | px |
|---|---|
| Spacing scale | 4 / 8 / 16 / 24 / 32 / 48 |
| Radius `sm` / `md` / `lg` / `xl` | 8 / 12 / 16 / 24 |
| Pill radius | 999 |
| Card elevation (light) | 2, shadow `rgba(0,0,0,.05)` |
| Card elevation (dark) | 1, border instead of heavy shadow |

Layout grid: mobile app uses a 16 px gutter; dashboard uses a 24 px page gutter,
cards in a responsive grid (6/4/3 columns by width).

---

## 5. Components

### 5.1 Buttons

| Type | Fill | Text | Radius | Use |
|---|---|---|---|---|
| Primary | red `#E01D25` | white | 12 | Submit / Report Emergency / Save |
| Secondary (on navy) | navy gradient | white | 12 | Hero actions, headers |
| Outline | transparent, 1.5px border in token color | token color | 12 | Accept, Retake, Refresh, secondary |
| Text | none | red / navy | — | Cancel, links |

Primary buttons are `48–56px` tall on mobile, `40–44px` in the dashboard.

### 5.2 Status badges — the two vocabularies

**This is the Phase 0 step 3 requirement.** There are two disjoint label sets and
each screen uses exactly one. A badge is a pill: colored dot/icon + label, tinted
background at ~12% opacity of the status color.

#### Resident-facing — shown to the reporting resident
(incident status column, values from the Laravel `emergency_incidents.status`)

| DB value | Badge label | Color |
|---|---|---|
| `pending_verification` | Pending Verification | amber `#F9A825` |
| `dispatched` | Dispatched | blue `#1565C0` |
| `ongoing` | Ongoing | teal `#00838F` |
| `resolved` | Resolved | green `#2E7D32` |

#### Responder-facing — shown to the volunteer
(dispatch status column, values from `dispatches.status`)

| DB value | Badge label | Color |
|---|---|---|
| `assigned` | Assigned | amber `#F9A825` |
| `accepted` | Accepted | blue `#1565C0` |
| `declined` | Declined | grey `#757575` |
| `en_route` | En Route | blue-violet `#7B1FA2` |
| `arrived_on_scene` | Arrived on Scene | teal `#00838F` |
| `operation_ongoing` | Operation Ongoing | teal `#00838F` |
| `incident_completed` | Incident Completed | green `#2E7D32` |

#### Responder availability (responder-facing)

| DB value | Label | Color |
|---|---|---|
| `available` | Available | green `#2E7D32` |
| `on_shift` | On Shift | amber `#F9A825` |
| `offline` | Offline | grey `#757575` |

> Do not mix the two sets: a Resident Report Status screen never says "En Route",
> and a Dispatch Detail screen never says "Pending Verification".

### 5.3 Incident type chips (shared)

| Slug | Label | Color |
|---|---|---|
| `vehicular-accident` | Vehicular Accident | orange `#F57C00` |
| `medical-emergency` | Medical Emergency | red `#E01D25` |
| `fire` | Fire | deep orange `#BF360C` |
| `rescue-operation` | Rescue Operation | blue `#1565C0` |
| `other` | Other | grey `#757575` |

### 5.4 Timeline (resident Report Status)

Ordered steps: **Pending Verification → Dispatched → Ongoing → Resolved.**
Completed steps filled with their status color, current step ringed with the same
color, upcoming steps greyed. Connected by a 2 px vertical line.

### 5.5 GPS / location chip

A navy-filled chip with a white pin icon and label. States: `Capturing GPS…`
(spinner), coordinates + optional reverse-geocoded address, and a `Refresh`
outline action.

### 5.6 Offline-state indicator (NEW in Phase 4)

Small amber pill shown on the Report Incident screen when the app is offline:

> ⬤ **Saved — will send when back online**

Rules: appears above the submit button, amber tint background, persists until the
queued report flushes. The same visual language is reused for any offline-outbox
state in the app.

### 5.7 Availability toggle (responder)

Segmented control with three options — Available / On Shift / Offline — selected
option filled with its status color, unselected outline. Mirrored in Profile.

### 5.8 Dashboard primitives

- **Stat card:** icon in tinted square + value (colored) + label.
- **Data table:** first column icon+name, status badge column, action column with
  text buttons (Verify / Dispatch) and icon buttons (view).
- **Sidebar:** 260 px navy column, active item filled red with glow, 7 items in the
  existing mockup; **Phase 5 adds an 8th — Partner Agency Coordination.**

---

## 6. Icons

Material icons (Flutter built-in / Material Symbols for Blade). Type colors above
also drive the icon tints in type pickers and table rows.

---

## 7. How to consume this in code

- **Blade (Phase 5):** implement tokens as CSS custom properties in
  `resources/css`; component classes `.rk-btn`, `.rk-badge`, `.rk-card` mirror the
  tokens exactly. Load `public/images/brand/favicon-32.png` + `apple-touch-icon-180.png`
  in `<head>`; embed `reskyo-logo.svg` in the layout.
- **Flutter (Phase 6):** translate tokens into `AppColors` / `AppSpacing` /
  `AppRadius` constants (the Phase 4 rebuild lives in `lib/theme/`); `ReskyoLogo`
  widget renders `assets/brand/reskyo-logo.svg` via `flutter_svg`.

---

## 8. Changelog vs. the original mockup (Supabase era)

| Change | Reason |
|---|---|
| Resident statuses collapsed to `Pending Verification / Dispatched / Ongoing / Resolved` | Phase 0 step 3 vocabulary (old app used Reported → Verified → …) |
| Responder statuses expanded to the 7-step dispatch vocabulary | Laravel `dispatches.status` |
| Responder availability uses `Available / On Shift / Offline` | Laravel `availability_status` |
| Added **Partner Agency Coordination** screen | New Phase 5 requirement |
| Added **offline-state indicator** on Report Incident | New Phase 6 requirement (offline outbox) |
| Admin legend + filters use the 4 resident statuses | Consistency with DB |
