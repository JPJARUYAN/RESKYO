# RESKYO — Paper vs. Implementation Gap Analysis

**Source document:** `forfinaldefense1originalforcreate5.pdf` (Chapters 1–2, 19 pages)
**Compared against:** `reskyo-backend` (Laravel web dashboard + API) and `reskyo_mobile_app` (Flutter Android app)
**Date:** 2026-11-03

This is a defense-readiness review. It answers one question: **does the built system match what the paper promises?** It is not a code review, although concrete defects found while tracing the features are listed at the end.

---

## 1. Bottom line

The core workflow described in the paper **is real and working**: resident reports with GPS + photo → CDRRMO dashboard review → nearest-responder matching via Haversine + barangay polygon geofence → dispatch → push/SMS attempt → volunteer accepts/declines → status updates → resident sees the result.

But **five headline claims in the paper are not implemented**, and a few are implemented differently than written:

| # | Paper claim | Reality |
|---|---|---|
| 1 | AI Initial Assessment (classification, extracted location, urgency) | **Not built at all.** No AI code, no DB columns, no UI. Incident type is chosen manually from 5 fixed options. |
| 2 | Four user roles including **CDRRMO Responder** | **Only three roles.** There is no CDRRMO Responder account, no BFP/PNP responder account, and no "assign without accept/decline" path. |
| 3 | **Offline SMS reporting** through an SMS gateway | **Not built.** Offline mode is a local queue that re-sends over the internet when connectivity returns. There is no SMS inbox, webhook, parser, or gateway table. |
| 4 | New reports stay **visibly and audibly alerted until acknowledged** | **No audio, no acknowledgement state, no live dashboard refresh.** Only 2 of 10 admin pages poll; the dashboard is a static server-rendered page. |
| 5 | Admin **selects the appropriate nearest responder** | **Verify auto-dispatches every nearby available volunteer at once.** The manual board lists all available responders, not distance-ranked. |

Everything else is either implemented, partially implemented, or an extra feature that the paper does not mention.

---

## 2. Coverage matrix (paper requirement → build)

Legend: ✅ implemented · 🟡 partial / different · ❌ missing · ➕ extra (not in paper)

### 2.1 Mobile app (residents + responders)

| Paper requirement | Status | Where in code | Notes |
|---|---|---|---|
| Resident registration and login | ✅ | `lib/ui/auth/register_screen.dart`, `login_screen.dart`; `Api/AuthController.php` | Email + password, Sanctum tokens |
| Report with incident details, photo, auto GPS | ✅ | `lib/ui/resident/report_screen.dart` | Photo is mandatory; GPS is mandatory; barangay auto-detected from polygon |
| Incident type selection | ✅ | `report_screen.dart` + `IncidentTypeSeeder` | 5 types: vehicular accident, medical, fire, rescue, other |
| Track own report status | ✅ | `lib/ui/resident/track_screen.dart`, `incident_detail_screen.dart` | 4 states: pending verification → dispatched → ongoing → resolved |
| In-app + SMS notifications for residents | 🟡 | `Notifications/NotifyReporter.php` | Push only. **No SMS to residents** anywhere |
| Volunteer availability management | ✅ | `responder/profile_screen.dart`, `Api/ResponderController.php` | available / currently_responding / unavailable |
| Receive assignment (push + SMS) | 🟡 | `SendDispatchNotification.php` | Push path works; **SMS path uses Twilio and Twilio is unconfigured** (see §3.3) |
| Accept / decline assignment | ✅ | `lib/ui/responder/dispatch_detail_screen.dart`, `Api/DispatchController.php` | Transition rules enforced server-side |
| Update response status (en route → arrived → ongoing → completed) | ✅ | `DispatchController.php`, `Dispatch::TRANSITIONS` | Extra: auto "arrived" within 100 m |
| Navigation to incident | 🟡 | `dispatch_detail_screen.dart` → Google Maps via `url_launcher` | Hand-off to external Maps, not an in-app route |
| Share current location | 🟡 | `profile_screen.dart` → `PATCH /responders/me/location` | **Manual button tap only.** No periodic/background tracking |
| Responders can also report emergencies | ❌ | `responder_shell.dart` has only Dispatches / Alerts / Profile | No report screen for volunteers or CDRRMO responders |
| Offline SMS reporting (all 3 mobile roles) | ❌ | `offline_queue.dart`, `offline_sync_service.dart` | Offline **queue-and-retry over HTTP**, not SMS |
| SMS gateway receives and plots offline reports | ❌ | No route, controller, job, or table | `routes/api.php` + `routes/web.php` have no inbound SMS endpoint |
| Vehicle marker grouping | ❌ | — | No vehicle concept anywhere in schema or map code |

### 2.2 Web dashboard (CDRRMO)

| Paper requirement | Status | Where in code | Notes |
|---|---|---|---|
| Email/password login, RBAC | ✅ | `Auth/AdminAuthController.php`, `EnsureCdrrmoPersonnel` middleware, policies | Session auth for web, Sanctum for API |
| Dashboard overview (pending, active, responders, resolved) | ✅ | `Livewire/Dashboard.php` | Counts + 14-day chart + recent incidents |
| Visible + audible new-report alert until acknowledged | ❌ | `Dashboard.php` is static; no audio, no ack column | Only dispatch board and monitoring poll (`wire:poll.10s`) |
| Incident management (details, image, GPS, type, time) | ✅ | `Livewire/Incidents/Index.php`, `Detail.php` | Timeline, photo lightbox, coordinates |
| "Report source" shown (resident / responder / SMS) | ❌ | No `source` column; SMS cannot exist | Reporter name is shown, but not source channel |
| AI Initial Assessment panel | ❌ | — | No columns, service, job, API, or view |
| GIS map with incident locations | ✅ | `Livewire/LiveMap.php`, `map.blade.php` | Leaflet + OpenStreetMap |
| GIS map with responder locations | ✅ | `map/responder-geojson`, `map.blade.php` | Last known position, availability-coloured markers |
| Duplicate report identification / merge | ❌ | — | Only `client_reference` idempotency for network retries; no proximity/time matching or merging |
| Verify before dispatch | ✅ | `Incidents/Detail::verify()` | Verifies and immediately dispatches |
| Select one appropriate nearest responder | 🟡 | `ResponderMatchingService::dispatchNearest()` | Creates a dispatch for **all** candidates within 3 km / same barangay |
| Assign official CDRRMO responders (no accept/decline) | ❌ | `Dispatch` only has `volunteer_responder_id` | Role and table do not exist |
| Volunteer responder management + approval | 🟡 | `Livewire/Responders/Index.php` | CRUD + approve action exist, but `is_approved` defaults to **true** and unapproved users are never blocked |
| User account management | ✅ | `Livewire/Users/Index.php` | Activate/deactivate, create/edit |
| Incident monitoring / responder tracking | 🟡 | `Livewire/Monitoring/Index.php`, map | Status + last known location only; no movement trail playback |
| Vehicle grouping | ❌ | — | — |
| External support coordination (geotagged location to agency) | 🟡 | `Detail::requestSupport()`, `partner_agencies`, `incident_agency_supports` | Backend method exists but is **not rendered in any Blade view**; no SMS/email/link is sent to the agency |
| Reports generation | ✅ | `Livewire/Reports/Index.php`, `ReportPdfController` | Filters, charts, PDF export |
| SMS gateway + offline report processing | ❌ | — | See §3.3 |
| ➕ Prone-area / hazard-zone mapping | ➕ | `ProneAreaService`, `Zones` tab, `/prone-areas` | Not in the paper |
| ➕ Narrative / after-action reports | ➕ | `NarrativeReportController`, mobile upload | Not in the paper |
| ➕ PDF incident & report export | ➕ | `ReportPdfController`, `IncidentDetailPdfController` | Not in the paper |
| ➕ Notification delivery log | ➕ | `Livewire/Notifications/Index.php` | Useful for Chapter IV evidence |
| ➕ Partner agency directory | ➕ | `Livewire/Agencies/Index.php` | CRUD only |
| ➕ Dark mode, onboarding, runtime server URL, photo viewer | ➕ | mobile `core/`, `ui/` | Quality-of-life additions |

---

## 3. The significant gaps, in defense order

### 3.1 AI Initial Assessment — completely absent
**Paper:** Objective 1.3.2, Description 1.2.2, Scope 1.4.1, module 2.5.1.4, DFD 2.7.2.1, limitations 1.4.2, conceptual framework 2.7.1.
**Build:** nothing. `grep` for AI / classification / urgency / assessment across `app/`, `lib/`, and `docs/` returns no feature code. `emergency_incidents` has no AI-related columns (`database/migrations/1040_create_emergency_incidents_table.php`). The incident review screen shows only the user-picked type and description.

**Impact:** this is not a "small missing nice-to-have". It is one of four specific objectives and appears in the scope, methodology, architecture, DFD, and limitations. A panelist who asks to see it will find nothing.

**Two honest fixes:**
- **Build a minimal but real module:** a queued job that calls an LLM with the description + photo, stores `ai_category`, `ai_urgency`, `ai_extracted_location`, plus an admin "AI suggestion" card with confidence and an explicit "not verified" label. ~1–2 weeks.
- **Or remove/soften it in the paper:** delete 1.3.2, 2.5.1.4, the AI wording in 1.2.2 / 1.4.1 / 2.7 / 2.6.1, and replace with "structured incident type + description + photo review". Also update the comparison table and conceptual framework. This is the cheaper, defensible route if time is short.

### 3.2 Only three roles — no CDRRMO Responder
**Paper:** four end users (2.2.1, 2.2.2), including CDRRMO Responder (2.2.2.2) and module 2.5.2; also states CDRRMO responders are assigned automatically with no accept/decline.
**Build:** `User` only has `resident`, `volunteer_responder`, `cdrrmo_personnel` (`app/Models/User.php`). `dispatches` has only `volunteer_responder_id` (`1050_create_dispatches_table.php`). The responder app is the volunteer experience; there is no account type or shell for official personnel, BFP, or PNP.

**Impact:** the paper's dispatch model has two tracks (official = no choice, volunteer = accept/decline). The build only has the volunteer track. Also, 2.5.2 describes a mobile app section for a role that cannot log in.

**Fix:** either add a `cdrrmo_responder` role + `responder` profile and a dispatch target type, or rewrite 2.2.2.2 / 2.5.2 / the Use Case actor as "future work" and state that the current release handles volunteer responders only.

### 3.3 SMS is one-way, unconfigured, and misses the offline promise
**Paper:** headline title ("with SMS Notification"), Scope, 2.5.1.10, 2.5.1.16, 2.5.2.5, 2.5.3.6, 2.5.4.4, limitations 1.4.2 ("offline SMS-based reporting mode ... processed by the SMS gateway that will go to dashboard map").
**Build:**
- **Outbound only:** `NotificationService::sendSms()` uses Twilio (`vendor/twilio`). It is called only from `SendDispatchNotification` for responders.
- **Not configured:** `.env` has `TWILIO_SID=` / `TWILIO_TOKEN=` empty, so every SMS is recorded as `failed` ("Twilio not configured").
- **Dead config:** `config/services.php` defines an `sms_gateway` block (`SMS_GATEWAY_*`) and `.env.example` documents it, but **no PHP class reads `services.sms_gateway`**. The gateway is not wired up.
- **No inbound:** no webhook route, controller, command, or table for receiving an SMS report.
- **No offline SMS on the phone:** no `SmsManager`/`telephony`/`sendSms` code; offline is sqflite + connectivity listener (`offline_queue.dart`, `offline_sync_service.dart`).

**Impact:** the single most visible title feature ("with SMS Notification") is non-functional in the shipped configuration, and the offline story in 1.4.2 is false. If a panelist disables Wi-Fi and asks, "where is the SMS?", the app will show "waiting to send" instead.

**Minimum honest fix (pick one):**
- Configure Twilio (or wire the existing sms-gate.app credentials into `NotificationService`) and demonstrate **outbound** SMS on stage. Change 1.4.2 and the offline modules to "offline queue with automatic retry; SMS is notification-only, not a reporting channel."
- Or actually build the inbound webhook (gateway → signed HTTP request → parse `lat,lng,type,description` → create incident with `source='sms'` → show on dashboard/map). This is a multi-day feature and needs a SIM gateway device online during the demo.

### 3.4 "Audible alert until acknowledged" is not there
**Paper:** 2.5.1.2 (dashboard) and 1.1 ("New reports remain visibly and audibly alerted ... until CDRRMO personnel acknowledge or review them").
**Build:** `resources/views/livewire/dashboard.blade.php` is server-rendered with no audio, no notification permission prompt, no polling, and no `acknowledged_at`/`acknowledged_by` on incidents. Polling exists only on `dispatch-board/index.blade.php` and `monitoring/index.blade.php` (`wire:poll.10s`). The events (`IncidentDispatched`, `IncidentStatusChanged`) are **not** `ShouldBroadcast`, despite `BROADCAST_CONNECTION=reverb` in `.env`.

**Impact:** the "alerting" claim is a core differentiator versus the current phone-call workflow.

**Cheapest honest fix:** add `wire:poll.10s` + a sound + a "new since last seen" badge to the dashboard, and a `viewed_at`/`acknowledged_at` column on incidents. That is a small, demonstrable win (~1–2 days) and lets you keep the paper text.

### 3.5 Admin does not actually choose the responder
**Paper:** 1.1 ("CDRRMO personnel can then select the appropriate responder"), 2.5.1.8 ("Only the nearest available Volunteer Responders are presented ... for selection"), Objective 1.3.4, use case.
**Build:** `Incidents/Index::verify()` and `Incidents/Detail::verify()` call `ResponderMatchingService::dispatchNearest()`, which **creates a dispatch for every eligible candidate** within 3 km / same barangay. The manual `DispatchBoard` lists all approved + available responders sorted by `updated_at`, with no distance ordering and no "nearest only" filter.

**Impact:** the human-in-the-loop selection step that the paper sells is missing; nearby volunteers are effectively mass-notified.

**Fix:** split "verify" from "assign": show ranked candidates with distance, let the admin pick one (or several), then dispatch. Keep `dispatchNearest()` for an explicit "dispatch all nearby" button. This aligns the code with the paper instead of changing the paper.

### 3.6 Duplicate report identification — missing
**Paper:** 1.1, Scope, 2.5.1.6, DFD.
**Build:** the only duplicate protection is `client_reference` idempotency (`IncidentController::store()`), which prevents the *same submission* from being saved twice after a retry. There is no matching of *different users reporting the same incident* by time + distance + type, and no merge/link UI.

**Fix:** either add a "possible duplicate" query on the incident detail (same type within e.g. 100 m and 15 min) with a "link as same incident" action, or remove the claim from 1.4.1 and 2.5.1.6. This is a small feature (~2–3 days) and very demo-friendly.

### 3.7 Vehicle grouping — missing
**Paper:** 1.1, Scope, 2.5.1.12.
**Build:** no vehicle entity, no proximity grouping, no clustered vehicle marker. `map.blade.php` draws one circle marker per responder.

**Fix:** this is the most self-contained "extra" in the paper and the easiest to cut. Remove 2.5.1.12 and the sentences in 1.1/1.4.1; otherwise it is a visible "where is it?" during the demo.

### 3.8 External support coordination — backend only, no UI path
**Paper:** 1.1, Scope, 2.5.1.13.
**Build:** `PartnerAgency` + `IncidentAgencySupport` models/migrations and `Detail::requestSupport()` exist, but the incident detail Blade **does not render the agency picker or a "Request support" button**, and nothing is sent to the agency (no SMS/email, no share link). The `Agencies` admin page is CRUD only.

**Fix:** add the form + a "share location" action (SMS or copyable Google Maps link) to the incident detail. Small (~1–2 days). Otherwise soften the paper to "agencies can be recorded as supporting units".

### 3.9 Responders cannot submit reports
**Paper:** 2.2.2.2, 2.2.2.3, 2.5.2.4, 2.5.3.5 (all say responders can report like residents).
**Build:** `ResponderShell` has only Dispatches, Alerts, Profile (`lib/ui/responder/responder_shell.dart`). The API policy allows responder creation (`IncidentPolicy::create`), so this is purely a missing screen.

**Fix:** reuse `ReportScreen` behind the responder shell (it already exists and works for residents). ~1 day. High value for very little effort.

### 3.10 Live tracking is manual, not live
**Paper:** "monitor responder movement", "responder movement tracking", 2.5.1.11, 2.5.2.8, 2.5.3.9.
**Build:** the responder taps "Send current location" in the Profile screen (`profile_screen.dart` → `reportLocation()`); the server stores the latest point and appends to `responder_locations`. There is no background service or timer push, so "movement" is only as fresh as the last manual tap. The map shows last known positions.

**Fix:** either add a foreground service / periodic `Timer` while on an active dispatch, or change wording to "last known responder location when shared".

---

## 4. Things the system does that the paper never mentions (safe to present, but must not confuse the panel)

These are real, working additions. They are fine to keep, but the paper should acknowledge them briefly or they will look out of scope:

- **Prone-area / hazard mapping** (`ProneAreaService`, resident "Zones" tab, admin layer) — **not in the PDF at all**.
- **Narrative / after-action reports** uploaded by responders and downloaded as files.
- **PDF export** of incident records and reports.
- **Notification delivery log** (push + SMS with status and failure reason).
- **Partner-agency directory** (CRUD).
- **Dark mode, onboarding carousel, in-app server-address editor, full-screen photo viewer.**
- **Auto-arrival detection** (within 100 m → mark arrived) and 300 m proximity warning.
- **Barangay polygon geofencing** (ray-casting + `ST_Contains`) in addition to Haversine.
- **Idempotency keys** for offline retries.

If the panel asks "which chapter covers this?", have an answer ready or add a short "additional implemented features" subsection to Chapter II/III.

---

## 5. Internal inconsistencies in the paper worth fixing before defense

These do not need code changes — they are paper defects a careful panelist may catch:

1. **Figure numbering:** "Figure 3" is used twice — System Architecture Design (2.7.2.2) and Use Case Diagram (2.7.2.3). Renumber from the Use Case onward.
2. **Objective/scope mismatch:** Objectives 1.3.1–1.3.4 cover reporting, AI, dashboard, and dispatch. SMS, notifications, duplicate detection, responder reporting, and vehicle grouping appear in Scope/Modules but have no objective. Either add objectives or trim the scope.
3. **Role count mismatch:** "four types of end users" (2.2.1) but only three can exist in the database and app. See §3.2.
4. **Resident status list:** 2.5.4.5 lists "pending review, verified, dispatched, ongoing, resolved". The code merges "verified" into "dispatched" (`pending_verification → dispatched → ongoing → resolved`). Change the paper or add a `verified` state.
5. **Volunteer approval:** the paper says volunteers must be CDRRMO-approved before accessing responder functions (2.2.2.3, 2.5.3.1). In the build, `volunteer_responders.is_approved` **defaults to true**, signup immediately sets availability to `available`, and login never checks approval (`2026_08_05_000001_add_account_status_columns.php`, `AuthController::register`). This is both a paper mismatch and a security/logic issue.
6. **"Audible" and "until acknowledged"** appear in 1.1 and 2.5.1.2; neither is implemented (see §3.4).
7. **Offline SMS paragraph (1.4.2)** describes AI, live map, and availability as "unavailable offline" — but the AI does not exist online either, and SMS reporting does not exist offline.
8. **GoodSAM comparison table** marks RESKYO with "SMS Notification" and "Responder Availability Tracking"; both are partial in the build (Twilio unconfigured; availability yes, tracking manual).

---

## 6. Concrete defects found while verifying the features

These are real bugs/risks, not paper gaps:

1. **Resident/volunteer registration can 500 when phone is blank.**
   `AuthController::register()` allows `phone` to be `nullable`, but both `residents.phone` and `volunteer_responders.phone` are `NOT NULL` (`1020_...`, `1030_...`). The mobile form also treats phone as optional (`register_screen.dart`). Submitting without a phone will hit a DB constraint error. Fix: require phone in validation + form, or make the columns nullable.
2. **Unapproved volunteers are dispatchable.**
   `is_approved` defaults to `true`, and the matching service filters on `is_approved`, but nothing sets it to `false` at signup. The "pending approval" flow the paper describes does not actually gate anyone.
3. **SMS always fails in the current environment.**
   `TWILIO_SID` / `TWILIO_TOKEN` are empty in `.env`; `sendSms()` returns a `failed` notification. The configured `sms_gateway` credentials are never used by any class.
4. **Dashboard is not live.**
   No polling, and the domain events are not broadcastable even though `BROADCAST_CONNECTION=reverb` is set.
5. **External-support code is unreachable from the UI.**
   `Detail::requestSupport()` is never referenced by a Blade view; the `agencies` variable passed to the view is unused.
6. **`reportLocation()` is not called anywhere except the profile button.**
   No timer or lifecycle hook pushes location while en route, so "live" tracking depends on the responder remembering to tap.
7. **No `source` field on incidents.**
   Even if inbound SMS is added later, the dashboard has no way to show "reported via SMS" as required by 2.5.1.3.

---

## 7. Recommended action plan before the defense

### If you can still change the paper (fastest, lowest risk)
Do these edits and the system becomes honest and defensible:
1. Remove or move to "future work": **AI Initial Assessment** (1.3.2, 2.5.1.4, all AI mentions in 1.1, 1.2.2, 1.4.1, 2.6.1, 2.7), **vehicle grouping** (2.5.1.12), **CDRRMO Responder role** (2.2.2.2, 2.5.2), **duplicate detection** (2.5.1.6) — or reframe each as "designed, not included in this release".
2. Rewrite offline to: "reports are queued locally and sent automatically when connectivity returns; SMS is used for assignment notification only."
3. Change "audible until acknowledged" to "new reports are flagged as pending verification on the dashboard".
4. Change "selects the responder" to "the system dispatches the nearest available responders; the administrator can add or remove responders from the dispatch board."
5. Fix the figure numbering, role count, and resident status list.
6. Add one short subsection listing the extra features (prone zones, narrative reports, PDF export) so they look intentional.

### If you want to close gaps in code instead (prioritized by demo value ÷ effort)
| Priority | Change | Effort | Why |
|---|---|---|---|
| 1 | Require phone + real volunteer approval gate | 0.5 day | Fixes a breakable demo path and a paper claim |
| 2 | Add responder "Report" screen | 1 day | Paper promise, screen already exists for residents |
| 3 | Dashboard polling + sound + acknowledged_at | 1–2 days | Restores the loudest paper claim |
| 4 | Verify → show ranked candidates → admin picks | 2–3 days | Restores the human-in-the-loop dispatch story |
| 5 | Possible-duplicate panel + link action | 2–3 days | Small, visible, matches 2.5.1.6 |
| 6 | Wire outbound SMS to the existing sms-gate.app config (or Twilio) | 1 day + credentials | Makes the title feature demonstrable |
| 7 | External-support form + share link | 1–2 days | Completes 2.5.1.13 |
| 8 | Periodic location push while en route | 2–3 days | Makes "live tracking" true |
| 9 | Inbound SMS webhook + `source` column | 4–6 days | Only if offline SMS is non-negotiable |
| 10 | AI assessment module | 1–2 weeks | Only if 1.3.2 stays in the paper |

**My recommendation:** do items **1–5** (about one week), and change the paper for **AI, vehicle grouping, CDRRMO Responder, and inbound SMS**. That gives you a truthful, demo-safe system with the strongest visible features intact, without pretending the missing modules exist.

---

## 8. One-paragraph answer you can give if asked "does the system match the paper?"

> The implemented system covers the core reporting-to-dispatch workflow, GPS mapping, Haversine/geofence responder matching, volunteer accept/decline, status tracking, notifications, reporting, and user management. The paper, however, describes four modules that are not in this release: the AI Initial Assessment, the separate CDRRMO Responder role, inbound/offline SMS reporting, and vehicle grouping. It also describes an audible acknowledgement alert and an administrator-selected single responder, while the build uses dashboard flags and automatic dispatch to nearby responders. These are documented as scope adjustments/future work in this gap analysis, and the remaining paper text has been aligned with the actual build.
