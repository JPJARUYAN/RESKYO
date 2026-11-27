# RESKYO — Complete Gap & Change Register

**Paper:** `forfinaldefense1originalforcreate5.pdf` (Chapters 1–2, 19 pages)
**Build:** `reskyo-backend` (Laravel 12 + Livewire + Sanctum) and `reskyo_mobile_app` (Flutter/Android)
**Date:** 2026-11-03
**Companion doc:** `docs/PAPER-VS-IMPLEMENTATION-GAP-ANALYSIS.md` (short version)

This document is the exhaustive list. Every paper section is checked, every gap is
numbered, and every required change is numbered and assigned a priority and effort.

---

## 0. How to read this document

### ID scheme

| Prefix | Meaning |
|---|---|
| **G-xx** | Feature promised in the paper and **missing** from the build |
| **D-xx** | Feature exists but **behaves differently** from the paper |
| **P-xx** | **Paper defect** (internal inconsistency, wrong number, claim the build cannot support) |
| **E-xx** | **Extra** feature in the build that the paper never mentions |
| **N-xx** | **Non-functional / security / reliability** gap |
| **B-xx** | Concrete **bug or defect** found while tracing the code |
| **C-Pxx** | Required **paper** change |
| **C-Kxx** | Required **code** change |
| **C-Oxx** | Required **config / deployment / operations** change |
| **C-Dxx** | Required **documentation / evidence** change |

### Status legend

✅ implemented as written · 🟡 partial or different · ❌ missing · ➕ extra

### Priority legend

| Priority | Meaning |
|---|---|
| **P0** | Demo blocker. Fix or remove from the paper before the defense. |
| **P1** | A panelist can catch this in one question. |
| **P2** | Polish / correctness / future work. |
| **P3** | Nice to have, not defense-critical. |

### Effort legend

`h` = hours, `d` = working days, `w` = weeks. Estimates assume one developer
already familiar with the codebase.

---

## 1. Executive counts

| Category | Count |
|---|---|
| Missing features (G) | 16 |
| Behavioral deviations (D) | 19 |
| Paper defects (P) | 35 |
| Extras in build (E) | 17 |
| Non-functional / security (N) | 24 |
| Concrete bugs (B) | 20 |
| **Total distinct findings** | **131** |
| Paper changes (C-P) | 25 |
| Code changes (C-K) | 32 |
| Config/ops changes (C-O) | 14 |
| Documentation/evidence changes (C-D) | 10 |
| **Total required changes** | **81** |

**Bottom line:** the core report → verify → match → dispatch → respond → resolve
loop is real and demonstrable. The paper over-promises in five headline areas:
**AI assessment, CDRRMO Responder role, inbound/offline SMS, vehicle grouping, and
human-selected dispatch**. It also claims a live/audible dashboard and approved-only
volunteers, neither of which is enforced.

---

## 2. Section-by-section ledger

Every section of Chapters 1–2 is listed in paper order. "IDs" points to the
detailed entry in Part 3.

### Chapter 1

| § | Claim in the paper | Status | Reality / evidence | IDs |
|---|---|---|---|---|
| 1.1 | Residents/responders report with photo + auto GPS | ✅ | `report_screen.dart` requires type, description, photo, GPS | — |
| 1.1 | AI Initial Assessment (classification + location + urgency) | ❌ | No AI code, columns, service, job, or UI | G-01, P-11 |
| 1.1 | New reports visibly and audibly alerted until acknowledged | ❌ | Dashboard is a static server-rendered page; no audio, no ack state | G-11, D-07, P-20 |
| 1.1 | System identifies **only** nearest available volunteers | 🟡 | `ResponderMatchingService::findCandidates()` ranks correctly, but `dispatchNearest()` dispatches **all** candidates | D-01, G-13, P-13 |
| 1.1 | CDRRMO personnel **select** the appropriate responder | ❌ | Verification auto-dispatches everyone within 3 km / same barangay | G-13, D-01, P-13 |
| 1.1 | Volunteers get in-app + SMS, can accept/decline | 🟡 | Push works; SMS uses Twilio with empty credentials; accept/decline works | D-06, P-06 |
| 1.1 | Official responders (CDRRMO/BFP/PNP) assigned without accept/decline | ❌ | No such role, profile, or dispatch target exists | G-02, G-03, P-12 |
| 1.1 | Responders can also report emergencies | ❌ | Responder shell has Dispatches / Alerts / Profile only | G-10 |
| 1.1 | Duplicate reports identified and managed as one incident | ❌ | Only `client_reference` retry idempotency; no proximity/time matching or merge | G-07 |
| 1.1 | External agencies receive geotagged incident location | 🟡 | `incident_agency_supports` row is written, but nothing is sent and the form is not in the Blade view | G-09, D-14 |
| 1.1 | Responders grouped into one vehicle marker | ❌ | No vehicle entity, no grouping, no cluster marker | G-08, P-27 |
| 1.1 | Responder views location + navigation route in the app | 🟡 | Route preview exists; navigation hands off to Google Maps | D-05, G-16 |
| 1.1.1 | GoodSAM comparison: RESKYO lets CDRRMO select the responder | 🟡 | Same as 1.1 — selection is not implemented | D-01, P-13 |
| 1.1.2 | RapidSOS comparison: centralized incident + location data | ✅ | Dashboard, map, incident records | — |
| 1.1.3 | iRespond comparison: assignment via in-app + SMS, availability + movement | 🟡 | Assignment push yes; SMS unconfigured; movement manual | D-06, D-08 |
| 1.2.1 | Purpose: centralized reporting/coordination platform | ✅ | Web + API + mobile | — |
| 1.2.2 | AI processes submitted text and images | ❌ | No AI at all | G-01, P-11 |
| 1.2.2 | In-app + SMS communication between CDRRMO and responders | 🟡 | Push + unconfigured SMS; residents get push only | D-06, G-14 |
| 1.3.1 | Mobile app for residents **and registered responders** to report | 🟡 | Residents yes; responders have no report screen | G-10 |
| 1.3.2 | AI Initial Assessment objective | ❌ | Not built | G-01, P-11 |
| 1.3.3 | Web dashboard receive/review/verify/monitor/manage | ✅ | Livewire dashboard, incidents, map, monitoring | — |
| 1.3.4 | Haversine identifies nearest; info provided **for selection and assignment** | 🟡 | Ranking yes; selection no | D-01, G-13, P-13 |
| 1.4.1 | AI-assisted assessment in scope | ❌ | Absent | G-01 |
| 1.4.1 | GPS recording, verification, monitoring | ✅ | Implemented | — |
| 1.4.1 | Volunteer identification and dispatch | 🟡 | Identification yes, dispatch-all instead of selection | D-01 |
| 1.4.1 | Responder movement tracking | 🟡 | Last known point only, pushed manually; `responder_locations` history not visualized | D-08, G-12 |
| 1.4.1 | In-app + SMS notifications | 🟡 | Push yes; SMS fails in current config; no SMS to residents | D-06, G-14 |
| 1.4.1 | Navigation | 🟡 | External Google Maps handoff | D-05 |
| 1.4.1 | Duplicate report identification | ❌ | Not built | G-07 |
| 1.4.1 | Vehicle-based responder grouping | ❌ | Not built | G-08 |
| 1.4.1 | Designed for incidents **within Digos City** | 🟡 | Map is bounded, but API accepts any coordinates worldwide | G-15, P-34 |
| 1.4.2 | Offline = SMS-based reporting processed by gateway onto dashboard map | ❌ | Offline = sqflite queue that retries HTTP; no SMS path | G-04, G-05, D-02, P-15 |
| 1.4.2 | Advanced features (AI, live map, availability, live movement) unavailable offline | 🟡 | Live map/availability yes; AI does not exist online either; movement is not live online either | P-31, G-01, D-08 |
| 1.4.2 | System does not decide genuineness; CDRRMO verifies | ✅ | Reports start `pending_verification` | — |
| 1.4.2 | Dispatch restricted to registered **and approved** volunteers | 🟡 | Filter checks `is_approved`, but the column defaults to `true` and nothing sets it false at signup | D-04, B-02 |
| 1.4.2 | Movement tracking depends on device connectivity | ✅ | Consistent with manual push | — |

### Chapter 2

| § | Claim in the paper | Status | Reality / evidence | IDs |
|---|---|---|---|---|
| 2.1 | Data gathered via interview and observation | 🟡 | Claimed; no transcripts/notes in the repo | P-35, C-D05 |
| 2.2.1 | **Four** end-user types | ❌ | Three roles in `users.role`: resident, volunteer_responder, cdrrmo_personnel | G-02, P-03, P-16 |
| 2.2.1 | RBAC restricts functions per role | 🟡 | Web is CDRRMO-only; API has role checks, but volunteers can read any incident and inactive users keep tokens | N-04, N-06 |
| 2.2.1 | Responders can report online **or offline via SMS** like citizens | ❌ | No responder report screen; no SMS reporting | G-05, G-10 |
| 2.2.1 | Online **and** offline reporting via internet + SMS | ❌ | Online yes; SMS no | G-04, G-05 |
| 2.2.2.1 | Admin reviews incident details, image, GPS, **AI results** | 🟡 | Details/image/GPS yes; AI results no | G-01 |
| 2.2.2.1 | Admin monitors available **CDRRMO Responders** and nearby volunteers | 🟡 | Volunteers only; no CDRRMO responder accounts | G-02 |
| 2.2.2.1 | Admin assigns the appropriate responder by type/location/availability | ❌ | Auto-dispatch to all candidates | G-13, D-01 |
| 2.2.2.2 | CDRRMO Responder role: assignments without accept/decline | ❌ | Role does not exist | G-02, G-03, P-12 |
| 2.2.2.2 | CDRRMO Responder can update availability, report, use SMS offline | ❌ | Entire role absent | G-02, G-05, G-10 |
| 2.2.2.3 | Volunteers are registered **and CDRRMO-approved** | 🟡 | Auto-approved by DB default and at signup | D-04, B-02, P-25 |
| 2.2.2.3 | Volunteers accept/decline, report, use SMS offline | 🟡 | Accept/decline yes; report no; SMS no | G-05, G-10 |
| 2.2.2.4 | Residents report, track, receive updates | ✅ | Report + track + push notification | — |
| 2.2.2.4 | Residents can use SMS offline | ❌ | Not built | G-05 |
| 2.3 | Hardware minimums (i5/8 GB/256 GB SSD/1366×768) | ✅ | Deployed on a laptop; no contradiction | — |
| 2.4 | Web on Windows/Linux, Chromium/Firefox | ✅ | Laravel dashboard | — |
| 2.4 | **Android 10 or higher** | 🟡 | `minSdk = 24` (Android 7.0) | P-07 |
| 2.4 | Active internet to the server | ✅ | API-based | — |
| 2.5 | Four roles again | ❌ | Three | G-02, P-03 |
| 2.5.1.1 | Secure email/password login + RBAC | ✅ | Session auth + `EnsureCdrrmoPersonnel`; no throttling | N-03 |
| 2.5.1.2 | Dashboard overview counts/operations | ✅ | `Livewire/Dashboard.php` counts, chart, recent incidents | — |
| 2.5.1.2 | **Visible and audible** alert until **acknowledged/reviewed** | ❌ | No audio, no polling, no `acknowledged_at` | G-11, D-07, P-20 |
| 2.5.1.3 | Incident details, type, image, GPS, time, status | ✅ | Incident detail + lightbox + timeline | — |
| 2.5.1.3 | **Report source** | ❌ | No `source` column; SMS cannot exist | G-06, P-21 |
| 2.5.1.3 | AI Initial Assessment results | ❌ | Absent | G-01 |
| 2.5.1.4 | AI module: classification, location, urgency | ❌ | Absent | G-01, P-11 |
| 2.5.1.5 | Leaflet + OpenStreetMap incident map | ✅ | `LiveMap.php`, `map.blade.php` | — |
| 2.5.1.5 | GPS **or SMS** reports plotted | 🟡 | GPS yes; SMS no | G-04, P-22 |
| 2.5.1.5 | Responder locations on map | ✅ | `/map/responder-geojson` | — |
| 2.5.1.6 | Review and verify before assigning | ✅ | Verify gate exists, but immediately dispatches | D-01 |
| 2.5.1.6 | Detect matching/closely located reports; manage as one | ❌ | Not built | G-07 |
| 2.5.1.7 | Manage CDRRMO **and** Volunteer responders | 🟡 | Volunteers only | G-02, P-17 |
| 2.5.1.7 | Registration info, contact, organization, skills, status, location | ✅ | Responder CRUD + availability + coordinates | — |
| 2.5.1.7 | Verify/update/activate/deactivate accounts | ✅ | Approve + `toggleActive` | — |
| 2.5.1.8 | GPS + geofence + Haversine distance | ✅ | Polygon + bounding box + Haversine | — |
| 2.5.1.8 | **Only nearest** presented **for selection** | ❌ | All matching candidates are dispatched; board lists all available | G-13, D-01, P-14 |
| 2.5.1.9 | Assign verified incidents to official CDRRMO Responders (no accept/decline) | ❌ | No role, no assignment target | G-02, G-03, P-12 |
| 2.5.1.10 | In-app + SMS assignment notifications | 🟡 | Push yes; SMS configured via Twilio but keys empty | D-06, P-06 |
| 2.5.1.10 | SMS when internet unavailable | 🟡 | Server-side SMS could work, but it is not configured and only fires on dispatch | D-06, D-19 |
| 2.5.1.11 | Monitor active incidents and responder movement | 🟡 | Status + last known point; no live movement/trail | D-08, G-12 |
| 2.5.1.12 | Vehicle/responder grouping by proximity | ❌ | Not built | G-08, P-27 |
| 2.5.1.13 | Share geotagged location with external agencies | 🟡 | Backend method only; no UI, no delivery | G-09, D-14, P-24 |
| 2.5.1.14 | Reports of incidents/response activities | ✅ | Filters, charts, PDF; plus extra narrative reports | E-04, E-05 |
| 2.5.1.14 | Generate records for documentation | ✅ | Filtered PDF export | — |
| 2.5.1.15 | Manage resident, **CDRRMO Responder**, Volunteer accounts | 🟡 | Resident/volunteer/CDRRMO personnel only | G-02, P-18 |
| 2.5.1.15 | Activation, deactivation, updates | 🟡 | Works, but role changes leave profiles out of sync and tokens alive | B-09, N-04 |
| 2.5.1.16 | Receive/process SMS reports into dashboard/map | ❌ | No webhook, parser, table, or job | G-04, P-19 |
| 2.5.1.16 | AI/live monitoring unavailable until connectivity returns | 🟡 | AI never available; monitoring depends on responder pushes | P-31, D-08 |
| 2.5.2.1–2.5.2.8 | Entire CDRRMO Responder mobile subsystem | ❌ | No such login or shell; volunteer app covers only some functions | G-02, G-03, G-05, G-10 |
| 2.5.3.1 | Registration/login; must be **approved** before responder functions | 🟡 | Login works; approval is not enforced | D-04, B-02, P-25 |
| 2.5.3.2 | Availability: available / unavailable / currently responding | ✅ | `VolunteerResponder::availabilityStatuses()` | — |
| 2.5.3.3 | Assignment alert via app + SMS | 🟡 | Push yes; SMS fails | D-06 |
| 2.5.3.4 | Accept/decline; declined → admin can pick another | ✅ | `Dispatch::TRANSITIONS` + dispatch board | — |
| 2.5.3.5 | Volunteers can report emergencies | ❌ | No report tab/screen | G-10 |
| 2.5.3.6 | Offline SMS reporting | ❌ | Not built | G-05, P-15 |
| 2.5.3.7 | GPS-based navigation | 🟡 | Maps handoff + route preview | D-05, G-16 |
| 2.5.3.8 | Status: en route / arrived / ongoing / completed | ✅ | Server-enforced transitions | — |
| 2.5.3.9 | Location tracking via GPS/network | 🟡 | Manual "Send current location" only | D-08, G-12 |
| 2.5.4.1 | Resident registration with required info | 🟡 | Works, but phone is optional in validation and NOT NULL in DB → 500 | B-01 |
| 2.5.4.2 | Resident login | ✅ | Sanctum token; no throttling | N-03 |
| 2.5.4.3 | Report with details + picture + auto GPS | ✅ | Photo is actually mandatory in the app | D-15 |
| 2.5.4.4 | Offline SMS reporting | ❌ | Not built | G-05, P-15 |
| 2.5.4.5 | Track: pending review, **verified**, dispatched, ongoing, resolved | 🟡 | No `verified` state; verify jumps to `dispatched` | D-03, P-04, P-26 |
| 2.5.4.6 | Updates via app + available notification services | 🟡 | Push yes; no SMS to residents | G-14, D-12 |
| 2.6.1 | Fast transmission, image handling, concurrency | 🟡 | Features exist; no load/concurrency evidence | N-12 |
| 2.6.1 | AI processing within reasonable time | ❌ | AI absent | G-01, P-32 |
| 2.6.1 | Prompt in-app + SMS delivery | 🟡 | Push works if FCM configured; SMS always fails in current env | D-06 |
| 2.6.2 | Protect accounts, PII, reports, GPS, responder data | 🟡 | Hashing, auth, policies exist, but several holes | N-01–N-23 |
| 2.6.2 | Password hashing | ✅ | Laravel `hashed` cast | — |
| 2.6.2 | RBAC for four roles | 🟡 | Three roles; volunteer read scope too broad | N-06, P-30 |
| 2.6.2 | HTTPS between app/dashboard/server | ❌ | Android allows cleartext and defaults to `http://10.0.2.2:8000` | N-01, P-08, C-O02 |
| 2.6.2 | Records restricted to authorized users | 🟡 | Any volunteer can `GET /api/incidents/{id}` | N-06, B-09 |
| 2.6.3 | Simple reporting flow | ✅ | Polished resident report screen | — |
| 2.6.3 | Volunteers view/accept/decline/navigate/update | ✅ | Implemented | — |
| 2.6.3 | CDRRMO reviews AI results on the map/dashboard | 🟡 | Review/map yes; AI no | G-01, P-33 |
| 2.6.3 | Clear labels/navigation | ✅ | Consistent design system | — |
| 2.6.4 | Integrity/consistency, minimize duplicates | 🟡 | Transactions missing around verify/dispatch; duplicate detection absent | B-04, G-07 |
| 2.6.4 | Offline SMS reporting via gateway | ❌ | Not built | G-04, G-05, P-15 |
| 2.6.4 | AI, real-time dashboard, availability, live movement unavailable offline | 🟡 | Dashboard is not real-time even online | D-07, P-31 |
| 2.6.4 | Record successful transactions/updates | ✅ | `incident_updates` audit trail | E-15 |
| 2.6.5 | Modular structure | ✅ | Services, jobs, Livewire components, Flutter layers | — |
| 2.6.5 | Documentation, organized source, DB structure, **version control** | 🟡 | Docs exist; **workspace is not a git repo** | P-09, P-31, C-O09 |
| 2.7.1 | IPO: four actors, AI results, SMS, selection | ❌/🟡 | Four actors no; AI no; SMS no; selection no | G-01, G-02, G-04, G-13, P-28 |
| 2.7.2.1 | DFD: AI assessment, SMS gateway, admin selects responders | ❌/🟡 | AI no; SMS no; selection no | G-01, G-04, G-13, P-29 |
| 2.7.2.2 | Architecture: backend performs AI, SMS reporting/notifications | ❌/🟡 | AI no; SMS outbound unconfigured; no inbound | G-01, G-04, D-06, P-29 |
| 2.7.2.3 | Use case: four actors, AI results, SMS reports, assign, share location | ❌/🟡 | Missing AI, CDRRMO responder, SMS, share delivery | G-01, G-02, G-04, G-09, P-29 |
| 2.7.2.3 | Figure number | ❌ | "Figure 3" is used for both architecture and use case | P-01 |
| 2.8.1 | Agile planning/design/development/testing/deployment/review | ✅ | Repository shows phased build + test docs | — |
| 2.8.1 | Planning and testing included AI and SMS | ❌ | Neither is demonstrable | P-10, G-01, G-04 |
| 2.8.1 | Deployment available for intended users | 🟡 | Tunnel + APK exist; UAT panel sessions still pending | C-D01 |

---

## 3. Detailed findings

## 3.1 Missing features (G)

### G-01 — AI Initial Assessment module
**Paper:** 1.1, 1.2.2, 1.3.2, 1.4.1, 1.4.2, 2.2.2.1, 2.5.1.3, 2.5.1.4, 2.6.1, 2.6.3, 2.7.1, 2.7.2.1–2.7.2.3, 2.8.1.
**Build:** nothing. No AI/LLM/classification code, no `ai_*` columns in `1040_create_emergency_incidents_table.php`, no job, no service, no review panel. The reviewer sees only the manually chosen incident type and free-text description.

**Impact:** this is one of four specific objectives. It appears in the scope, DFD, architecture, conceptual framework, limitations, and testing narrative. A panelist who asks "show me the AI" gets nothing.

**Options:**
1. **Implement minimally (1–2 weeks):** queued job sends description + photo to an LLM/vision API, stores `ai_category`, `ai_confidence`, `ai_urgency`, `ai_extracted_location`, `ai_summary`, `ai_status`; shows a clearly labelled "AI suggestion — not verified" card on incident detail.
2. **Remove from the paper (2–3 hours):** delete 1.3.2 and 2.5.1.4; rewrite the AI sentences in 1.1, 1.2.2, 1.4.1, 1.4.2, 2.2.2.1, 2.5.1.3, 2.6.1, 2.6.3, 2.7.1, 2.7.2.1–2.7.2.3, 2.8.1; update the conceptual framework and DFD figures.

### G-02 — CDRRMO Responder role and mobile subsystem
**Paper:** 1.1, 1.3.1 (registered responders), 2.2.1, 2.2.2.2, 2.5 intro, 2.5.1.7, 2.5.1.9, 2.5.1.15, 2.5.2.1–2.5.2.8, 2.6.2, 2.7.1, 2.7.2.3.
**Build:** `User` has only `resident`, `volunteer_responder`, `cdrrmo_personnel`. `dispatches` has only `volunteer_responder_id`. There is no BFP/PNP/CDRRMO-responder account type and no shell for one.

**Impact:** the paper describes a two-track dispatch model (official = no choice, volunteer = choice). Only the volunteer track exists. Section 2.5.2 describes an app for a user who cannot log in.

**Options:** add the role + `responder` profile + polymorphic/typed dispatch target (3–5 days), or mark 2.5.2 and the role descriptions as future work.

### G-03 — Official assignment without accept/decline
**Paper:** 1.1, 2.2.2.1, 2.2.2.2, 2.5.1.9, 2.5.2.3, 2.7.1.
**Build:** every dispatch starts `assigned` and waits for `accepted`/`declined`. There is no auto-accept path.

**Impact:** even if a CDRRMO responder account were created, the workflow would still be wrong.

### G-04 — Inbound SMS gateway and offline report processing
**Paper:** 1.4.2, 2.2.1, 2.5.1.5, 2.5.1.16, 2.5.2.5, 2.5.3.6, 2.5.4.4, 2.6.4, 2.7.1, 2.7.2.1, 2.7.2.2.
**Build:** no webhook route, no controller, no command, no `sms_messages` table, no parser, no dashboard source flag. `config/services.php` defines `sms_gateway`, but **no class reads it**. `.env` has sms-gate.app credentials that are never used.

**Impact:** the "offline report reaches the dashboard map" story is impossible today.

### G-05 — Offline SMS sending from the app
**Paper:** 1.4.2, 2.2.1, 2.2.2.2, 2.2.2.3, 2.2.2.4, 2.5.2.5, 2.5.3.6, 2.5.4.4.
**Build:** no `telephony`/`SmsManager`/`sendSms` usage. Offline is `sqflite` + connectivity listener (`offline_queue.dart`, `offline_sync_service.dart`) that retries HTTP when the network returns.

**Impact:** if Wi-Fi and mobile data are off, nothing leaves the device. The app says "waiting to send", not "sent via SMS".

### G-06 — Report source field and display
**Paper:** 2.5.1.3 ("report source"), 2.5.1.5 (GPS or SMS reports).
**Build:** `emergency_incidents` has no `source`/`channel` column; incident detail shows the reporter name but not the channel.

**Impact:** even if SMS were added, the dashboard could not distinguish resident app / responder app / SMS.

### G-07 — Duplicate report identification and merge
**Paper:** 1.1, 1.4.1, 2.5.1.6, 2.7.2.1.
**Build:** only `client_reference` idempotency for the *same* submission retried. Different users reporting the same fire within 100 m and 5 minutes create separate incidents. No similarity query, no link/merge action, no "possible duplicate" badge.

**Impact:** this is a named scope feature and a very demo-friendly one.

### G-08 — Vehicle and responder grouping
**Paper:** 1.1, 1.4.1, 2.5.1.12.
**Build:** no vehicle entity, no proximity grouping, no clustered marker. `map.blade.php` draws one circle marker per responder.

**Impact:** pure paper-only feature; nothing in the schema supports it.

### G-09 — External support transmission
**Paper:** 1.1, 1.4.1, 2.5.1.13, 2.7.2.3 ("share geotagged incident locations").
**Build:** `PartnerAgency`, `IncidentAgencySupport`, `Detail::requestSupport()` exist, but:
- `resources/views/livewire/incidents/detail.blade.php` never renders the agency picker or button;
- `requestSupport()` only writes a row and a timeline entry;
- no SMS, email, push, or share link is sent to the agency;
- `notified_at` is set even though nobody was notified.

**Impact:** the module is dead code reachable only by a Livewire call that the UI never emits.

### G-10 — Responder emergency reporting screen
**Paper:** 1.1, 1.3.1, 2.2.2.2, 2.2.2.3, 2.5.2.4, 2.5.3.5.
**Build:** `ResponderShell` has only Dispatches / Alerts / Profile. The API policy already allows responder creation (`IncidentPolicy::create`), so this is purely a missing Flutter screen.

**Impact:** one of the easiest high-value fixes: reuse `ReportScreen` behind the responder shell.

### G-11 — Audible alert and acknowledgement state
**Paper:** 1.1, 2.5.1.2.
**Build:** `livewire/dashboard.blade.php` is static: no `wire:poll`, no audio element, no notification permission prompt, no `acknowledged_at`/`acknowledged_by`. Polling exists only on `dispatch-board/index.blade.php` and `monitoring/index.blade.php` (`wire:poll.10s`). `IncidentDispatched`/`IncidentStatusChanged` are not `ShouldBroadcast`, so Reverb is unused.

**Impact:** the "alerting" claim is a core differentiator versus phone calls.

### G-12 — Live/periodic responder location reporting
**Paper:** "monitor responder movement", 2.5.1.11, 2.5.2.8, 2.5.3.9, 1.1, 1.1.3.
**Build:** location is sent only when the responder taps "Send current location" in `profile_screen.dart`. No timer, foreground service, or lifecycle hook. `responder_locations` stores history but no UI plays it back.

**Impact:** "live tracking" is really "last voluntarily shared point".

### G-13 — Admin selection of a specific nearest responder
**Paper:** 1.1, 1.3.4, 2.5.1.8, 2.2.2.1, 1.1.1, 1.1.3, 2.7.1, 2.7.2.3.
**Build:** `Incidents\Index::verify()` and `Incidents\Detail::verify()` call `dispatchNearest()`, which creates a dispatch for **every** eligible candidate. The dispatch board lists all available responders sorted by `updated_at`, not distance, and has no "nearest only" filter.

**Impact:** the human-in-the-loop selection that the paper sells does not exist. Nearby volunteers are mass-notified.

### G-14 — SMS notifications to residents/reporters
**Paper:** 1.1, 1.2.2, 2.5.4.6, 2.6.1.
**Build:** `SendDispatchNotification` sends SMS only to the responder. `NotifyReporter` sends only FCM push, and only if the reporter `isResident()` (volunteer/CDRRMO reporters get no update notification).

**Impact:** residents receive no SMS at all, despite the title and several sections.

### G-15 — Server-side Digos City boundary enforcement
**Paper:** 1.4.1 ("designed for emergency incidents occurring within Digos City"), 1.4.2.
**Build:** `IncidentController::store()` validates only `latitude between -90,90` and `longitude between -180,180`. The map is visually bounded, but the API accepts a report from anywhere on Earth. No barangay is required either (`barangay_id` nullable).

**Impact:** a report outside Digos can enter the system and be dispatched.

### G-16 — In-app navigation/route
**Paper:** 1.1, 1.4.1, 2.5.2.6, 2.5.3.7, 2.7.1.
**Build:** dispatch detail shows a route preview image/coordinates and opens Google Maps via `url_launcher`. There is no in-app turn-by-turn or polyline guidance.

**Impact:** likely acceptable if the paper says "hands off to Google Maps", but the current text implies in-app navigation.

---

## 3.2 Behavioral deviations (D)

| ID | Deviation | Detail |
|---|---|---|
| D-01 | Dispatch-all instead of selection | `ResponderMatchingService::dispatchNearest()` creates one dispatch per candidate; verify immediately dispatches. Paper says admin selects. |
| D-02 | Offline is a queue, not SMS | `OfflineQueue` (sqflite) + `OfflineSyncService` retry over HTTP; no telephony. |
| D-03 | No `verified` incident state | Statuses are `pending_verification → dispatched → ongoing → resolved`. Paper lists `verified`. |
| D-04 | Approval gate not enforced | `volunteer_responders.is_approved` defaults `true`; signup sets `available`; API login does not check it. |
| D-05 | Navigation delegated | Google Maps handoff instead of in-app route. |
| D-06 | SMS provider unconfigured / wrong provider | `NotificationService` uses Twilio; `.env` `TWILIO_SID/TOKEN/FROM` empty. sms-gate.app creds exist but no code reads `services.sms_gateway`. |
| D-07 | Dashboard is static | No poll, no sound, no ack; only two other Livewire pages poll. |
| D-08 | Tracking is manual | Location only on button tap; no periodic push or trail playback. |
| D-09 | Volunteer read scope too broad | `IncidentPolicy::view()` returns true for any volunteer, so any responder can read any incident by ID. |
| D-10 | Open volunteer self-registration | `POST /api/auth/register` accepts `role=volunteer_responder`; no admin initiation or invite. |
| D-11 | Admin-created accounts lack profiles | `Users\Index::save()` creates only a `users` row; no `residents`/`volunteer_responders` row. Role edits do not create/destroy profile rows either. |
| D-12 | Notifications only to residents | `NotifyReporter` returns early unless `isResident()`; volunteer/CDRRMO reporters get nothing. |
| D-13 | Three roles, not four | `User::ROLE_*` has no CDRRMO Responder. |
| D-14 | External support is logged, not sent | `requestSupport()` writes a row + timeline; no agency delivery. |
| D-15 | Photo is mandatory | App blocks submission without a photo; server allows `nullable`. Stronger than the paper but inconsistent across layers. |
| D-16 | No city boundary check | API accepts any coordinate; `barangay_id` optional. |
| D-17 | Dashboard KPI windows inconsistent | Active count is all-time; resolved count defaults to **today** when no filter; ongoing operations filter on `assigned_at`. |
| D-18 | Reverb configured, unused | `BROADCAST_CONNECTION=reverb`, but no event implements `ShouldBroadcast` and no Echo client exists. |
| D-19 | SMS only at dispatch time | No SMS on accept/en route/arrived/ongoing/completed/resolved. Paper implies emergency-related updates. |

---

## 3.3 Paper defects and inconsistencies (P)

| ID | Defect | Where | Fix |
|---|---|---|---|
| P-01 | "Figure 3" used twice | Architecture 2.7.2.2 and Use Case 2.7.2.3 | Renumber use case to Figure 4 and Agile to Figure 5. |
| P-02 | Table numbering starts at "Table 2" | 2.3 / 2.4 | Add Table 1 or renumber 2→1, 3→2. |
| P-03 | "Four types of end users" vs three implementable roles | 2.2.1, 2.5 | Add the role or change to three. |
| P-04 | Resident status list includes `verified` | 2.5.4.5 | Remove `verified` or add the state. |
| P-05 | Objectives omit SMS, notifications, duplicates, vehicle grouping, responder reporting, external support | 1.3.1–1.3.4 vs 1.4.1 | Add objectives or trim scope. |
| P-06 | Title says "with SMS Notification"; SMS is unconfigured and one-way | Title, 1.1, 2.5.1.10, 2.6.1 | Configure SMS or qualify the title/claims. |
| P-07 | "Android 10 or higher" vs `minSdk = 24` (Android 7) | 2.4 vs `android/app/build.gradle.kts` | Raise minSdk or lower the paper requirement. |
| P-08 | "Data ... should use HTTPS" vs cleartext allowed and HTTP default | 2.6.2 vs `AndroidManifest.xml`, `api_config.dart` | Enforce HTTPS in release, or qualify as dev-only. |
| P-09 | "version control should be maintained" vs workspace is not a git repo | 2.6.5 | `git init` + remote, or soften the claim. |
| P-10 | Agile testing phase claims AI and SMS were tested | 2.8.1 | Remove AI/SMS from the tested list or build them. |
| P-11 | AI described as existing throughout | 1.1, 1.2.2, 1.3.2, 1.4.1, 1.4.2, 2.5.1.4, 2.6.1, 2.6.3, 2.7.x, 2.8.1 | Build it or move to future work consistently. |
| P-12 | CDRRMO Responder described as existing throughout | 1.1, 2.2.2.2, 2.5.1.7, 2.5.1.9, 2.5.1.15, 2.5.2.x, 2.7.x | Build it or move to future work consistently. |
| P-13 | "Admin selects the responder" vs auto-dispatch | 1.1, 1.1.1, 1.3.4, 2.2.2.1, 2.5.1.8 | Align wording or implement selection. |
| P-14 | "Only the nearest ... presented" vs all available shown | 2.5.1.8 | Change to "ranked nearby responders are presented". |
| P-15 | Offline SMS reporting described in six places | 1.4.2, 2.2.x, 2.5.2.5, 2.5.3.6, 2.5.4.4, 2.6.4 | Rewrite to offline queue + retry, or build inbound/outbound SMS. |
| P-16 | "four types of end users" repeated | 2.2.1, 2.5 | Same as P-03. |
| P-17 | Responder management claims CDRRMO responders | 2.5.1.7 | Volunteers only. |
| P-18 | User management claims CDRRMO responder accounts | 2.5.1.15 | Volunteers/residents/personnel only. |
| P-19 | SMS Gateway module described | 2.5.1.16 | Not implemented. |
| P-20 | Audible-until-acknowledged claim | 1.1, 2.5.1.2 | Not implemented. |
| P-21 | Report source claim | 2.5.1.3 | No column. |
| P-22 | SMS-origin reports plotted | 2.5.1.5 | No inbound SMS. |
| P-23 | Live movement tracking claim | 2.5.1.11, 2.5.2.8, 2.5.3.9 | Manual push only. |
| P-24 | Geotagged sharing with agencies | 2.5.1.13, 2.7.2.3 | No delivery path. |
| P-25 | Volunteers must be approved before responder functions | 2.2.2.3, 2.5.3.1 | Not enforced. |
| P-26 | Resident tracking includes `verified` | 2.5.4.5 | State missing. |
| P-27 | Vehicle grouping module | 1.1, 1.4.1, 2.5.1.12 | Not built. |
| P-28 | IPO framework assumes AI/SMS/selection | 2.7.1 | Align diagram and text. |
| P-29 | DFD/architecture/use case assume AI, SMS, four actors | 2.7.2.1–2.7.2.3 | Redraw or mark future work. |
| P-30 | Security RBAC lists CDRRMO Responder | 2.6.2 | Three roles. |
| P-31 | Maintainability claims documentation/version control | 2.6.5 | No git repo; docs partial. |
| P-32 | Comparison table marks SMS + real-time monitoring for RESKYO | 1.1 comparison table | SMS unconfigured; dashboard not real-time. |
| P-33 | Typographical errors | 1.1.3 (`Respond Muntinlupa`, `Muntilupa`), 1.1 (`CDDRMO`), `Figure3` spacing | Proofread. |
| P-34 | "Designed for incidents within Digos City" not enforced | 1.4.1 | Add validation or qualify. |
| P-35 | Interview/observation evidence not in the repo | 2.1 | Add notes/transcripts as appendix evidence. |

---

## 3.4 Extras in the build (E)

These are real and working. They are safe to demo, but the paper should acknowledge
them in a short "additional implemented features" subsection so they do not look
out of scope.

| ID | Extra | Evidence |
|---|---|---|
| E-01 | Prone-area / hazard-zone mapping | `ProneAreaService`, `prone_areas`, `/prone-areas` |
| E-02 | Live report hotspots + daily sync | `prone-areas:sync`, `ProneAreaSeeder`, schedule `00:10` |
| E-03 | Resident "Zones" tab | Flutter `flutter_map` hazard map |
| E-04 | Narrative / after-action reports | `NarrativeReportController`, `narrative_reports` |
| E-05 | PDF exports | `ReportPdfController`, `IncidentDetailPdfController` |
| E-06 | Notification delivery log | `Livewire/Notifications/Index.php` |
| E-07 | Partner agency CRUD | `Livewire/Agencies/Index.php` |
| E-08 | Dark mode | `ThemeProvider` + admin CSS |
| E-09 | Onboarding carousel | Flutter onboarding screens |
| E-10 | Runtime server-URL editor | `ApiConfig`, `flutter_secure_storage` |
| E-11 | Fullscreen photo viewer / admin lightbox | `fullscreen_photo.dart`, `detail.blade.php` |
| E-12 | Auto-arrival at 100 m and approach warning at 300 m | `geo_math.dart` + dispatch screen |
| E-13 | Barangay polygon geofencing (ray casting + `ST_Contains`) | `ResponderMatchingService`, `barangays.polygon` |
| E-14 | Idempotency keys for offline retries | `client_reference` + `X-Idempotency-Key` |
| E-15 | Incident audit timeline | `incident_updates` + `recordUpdate()` |
| E-16 | Demo seeders and branded assets | `DemoUsersSeeder`, `docs/ui-ux/assets/brand` |
| E-17 | In-app alerts feed | `AlertsList` + `/api/notifications` |

---

## 3.5 Non-functional, security, and operational gaps (N)

| ID | Gap | Evidence | Risk |
|---|---|---|---|
| N-01 | Cleartext HTTP allowed; default API URL is HTTP | `AndroidManifest.xml` `usesCleartextTraffic="true"`; `api_config.dart` default `http://10.0.2.2:8000` | P1: contradicts 2.6.2; credentials/GPS exposed on hostile Wi-Fi |
| N-02 | `APP_DEBUG=true` | `.env` | P1: stack traces, env leakage if exposed |
| N-03 | No login/register throttling | `bootstrap/app.php` has no `throttle` on API/web auth; no `RateLimiter` definitions | P1: credential stuffing/brute force |
| N-04 | Deactivated users keep working Sanctum tokens | API login ignores `is_active`; no middleware revokes tokens | P1 |
| N-05 | Unapproved volunteers can use responder APIs | no approval middleware/check in API | P1 |
| N-06 | Any volunteer can read any incident | `IncidentPolicy::view()` | P1 privacy |
| N-07 | Tokens never expire and have no abilities | `createToken('mobile')` | P2 |
| N-08 | `trustProxies(at: '*')` | `bootstrap/app.php` | P2: forwarded-header spoofing |
| N-09 | Incident photos on the public disk | `$request->file('photo')->store('incidents', 'public')`; `storage:link` | P1: unauthenticated image URLs |
| N-10 | Offline queue stored unencrypted | sqflite `reskyo_pending.db` | P2: descriptions/photos readable on rooted device |
| N-11 | No password reset / email verification | routes | P2 |
| N-12 | No load/concurrency test evidence | `docs/testing` | P2: 2.6.1 claim unproven |
| N-13 | No backup/restore/DR evidence | none | P2 |
| N-14 | No error monitoring/alerting | `LOG_LEVEL=debug`, file logs only | P2 |
| N-15 | SMS has no retry/dead-letter; failures are terminal | `NotificationService::sendSms()` | P1 |
| N-16 | Notifications require a queue worker | `QUEUE_CONNECTION=database`, jobs are `ShouldQueue` | P0 at demo: without `queue:work`, no push/SMS |
| N-17 | FCM credentials not reproducible in repo | `.env` points to `C:\Users\admin\.secrets\...` | P1 for deployment |
| N-18 | No accessibility/localization | English-only UI | P3 |
| N-19 | No privacy notice/consent for GPS/photo | none | P2 (RA 10173 relevance) |
| N-20 | No retention/deletion policy | none | P3 |
| N-21 | Secrets and weak demo passwords on disk | `.env` contains DB/sms-gate creds; seeder uses `password` | P1: rotate before defense, never show `.env` |
| N-22 | No certificate pinning | Dio default HTTP client | P3 |
| N-23 | Incident API returns a bare list with no pagination metadata | `IncidentController::index()` `limit` only | P3 |
| N-24 | No audit of admin reads/exports | only write-side `incident_updates` | P3 |

---

## 3.6 Concrete bugs and defects (B)

| ID | Bug | Evidence | Fix |
|---|---|---|---|
| B-01 | Registration can 500 when phone is blank | `AuthController::register()` `phone => nullable`, but `residents.phone`/`volunteer_responders.phone` are `NOT NULL` | Require phone in validation + form, or make columns nullable |
| B-02 | Approval is meaningless | `is_approved` default `true`; signup sets `available`; no gate anywhere | Default `false`, gate login/API, add pending UI |
| B-03 | API login ignores `is_active` | `AuthController::login()` uses `Auth::validate()` only | Check `is_active` and revoke tokens on deactivate |
| B-04 | Verify + dispatch not atomic | `Detail::verify()` / `IncidentController::verifyAndDispatch()` save status after creating dispatches, no transaction | Wrap in `DB::transaction()` |
| B-05 | Wrong previous status in event | `new IncidentStatusChanged($incident, STATUS_PENDING_VERIFICATION)` is hard-coded even on re-dispatch | Capture `$previous = $incident->status` before update |
| B-06 | Location only on manual tap | `profile_screen.dart` button → `PATCH /responders/me/location` | Add timer/foreground service while active |
| B-07 | `requestSupport()` unreachable | Not referenced in `detail.blade.php`; `agencies` unused | Render form + send action |
| B-08 | Admin-created users have no profile | `Users\Index::save()` only `User::create()` | Create `Resident`/`VolunteerResponder` row per role |
| B-09 | Role changes do not sync profiles | Editing `roleForm` leaves stale/missing profile | Move/delete profile row on role change |
| B-10 | Idempotency header bypasses UUID validation | Header overrides `client_reference` **after** validation | Validate header as UUID or merge before validation |
| B-11 | Polygon matches rank as distance 0 | `findCandidates()` sets `distance_km = 0` for polygon matches; all tie and outrank nearer radius matches | Compute true Haversine for polygon matches, then sort |
| B-12 | Two migrations share timestamp `1060_` | `1060_create_incident_updates_table.php` and `1060_create_prone_areas_table.php` | Rename one (e.g. `1065_`) |
| B-13 | Spatial `location` syncs only on create | `EmergencyIncident::booted()` only `creating` | Add `updating` hook if coordinates ever change |
| B-14 | Dashboard KPI time windows inconsistent | `Dashboard.php`: active all-time, resolved today by default, ongoing by `assigned_at` | Use one explicit window and label it |
| B-15 | Offline 4xx reports retried forever | `OfflineSyncService::sync()` keeps 4xx pending | Add permanent-failure state + user action |
| B-16 | Offline queue survives logout/account switch | `SessionProvider::logout()` clears secure storage only | Clear or namespace the queue per user |
| B-17 | No queue worker → no notifications | `SendDispatchNotification`, `NotifyReporter` are `ShouldQueue`; `QUEUE_CONNECTION=database` | Run `queue:work` in demo runbook |
| B-18 | Debug logging inside production path | `IncidentController::verifyAndDispatch()` logs when `testing` | Remove |
| B-19 | Incident list has no pagination metadata | `limit` capped at 200 | Add paginator or cursor |
| B-20 | Approval cannot be revoked | Only `approve()`; no `unapprove`/suspend | Add revoke action + audit |

---

## 4. Change register

### 4.1 Paper changes (C-P)

| ID | Change | Sections | Fixes | Priority | Effort |
|---|---|---|---|---|---|
| C-P01 | Renumber figures: architecture = Figure 3, use case = Figure 4, Agile = Figure 5 | 2.7.2.2, 2.7.2.3, 2.8.1 | P-01 | P0 | 15m |
| C-P02 | Renumber tables to start at Table 1 (or insert Table 1) | 2.3, 2.4 | P-02 | P0 | 15m |
| C-P03 | Decide role model: add CDRRMO Responder to text **or** change all "four roles" to three and move 2.5.2 to future work | 1.1, 1.3.1, 2.2.1, 2.2.2.2, 2.5, 2.5.1.7, 2.5.1.9, 2.5.1.15, 2.5.2.x, 2.6.2, 2.7.x | G-02, G-03, P-03, P-12, P-16–P-18, P-30 | P0 | 2–3h |
| C-P04 | Decide AI: implement or remove/relabel as future work everywhere | 1.1, 1.2.2, 1.3.2, 1.4.1, 1.4.2, 2.2.2.1, 2.5.1.3, 2.5.1.4, 2.6.1, 2.6.3, 2.7.x, 2.8.1 | G-01, P-11, P-28, P-29, P-32 | P0 | 3h (remove) / 1–2w (build) |
| C-P05 | Rewrite offline to "local queue, auto-retry when online; SMS is notification-only" **or** keep SMS and build G-04/G-05 | 1.4.2, 2.2.x, 2.5.2.5, 2.5.3.6, 2.5.4.4, 2.6.4, 2.7.x | G-04, G-05, D-02, P-15, P-19, P-22, P-31 | P0 | 2h |
| C-P06 | Qualify the title/claims: "with SMS assignment notification" and state outbound-only | Title, 1.1, 1.2.2, 2.5.1.10, 2.5.1.16, 2.6.1 | D-06, D-19, G-14, P-06, P-32 | P0 | 1h |
| C-P07 | Change "selects the appropriate responder" to "reviews ranked nearby responders and dispatches" **or** implement G-13 | 1.1, 1.1.1, 1.1.3, 1.3.4, 2.2.2.1, 2.5.1.8, 2.7.x | G-13, D-01, P-13, P-14 | P0 | 1h |
| C-P08 | Change "audible until acknowledged" to "flagged as pending verification; dashboard refreshes every 10 s" **or** implement G-11 | 1.1, 2.5.1.2 | G-11, D-07, P-20 | P0 | 30m |
| C-P09 | Remove "report source" **or** implement G-06 | 2.5.1.3 | G-06, P-21 | P1 | 15m |
| C-P10 | Remove duplicate-detection claim **or** implement G-07 | 1.1, 1.4.1, 2.5.1.6, 2.7.2.1 | G-07 | P1 | 30m |
| C-P11 | Remove vehicle grouping **or** implement G-08 | 1.1, 1.4.1, 2.5.1.12 | G-08, P-27 | P0 | 20m |
| C-P12 | Reword external support as "recorded as supporting units" **or** implement G-09 | 1.1, 1.4.1, 2.5.1.13, 2.7.2.3 | G-09, D-14, P-24 | P1 | 30m |
| C-P13 | Reword live movement as "last known location when shared" **or** implement G-12 | 1.1, 2.5.1.11, 2.5.2.8, 2.5.3.9 | G-12, D-08, P-23 | P1 | 20m |
| C-P14 | Remove `verified` from resident status list **or** add the state | 2.5.4.5 | D-03, P-04, P-26 | P1 | 15m |
| C-P15 | Keep the approval claim **only if** C-K02 is done; otherwise say "all registered volunteers" | 2.2.2.3, 2.5.3.1, 1.4.2 | D-04, P-25 | P0 | 15m |
| C-P16 | Lower "Android 10" to "Android 7.0+" **or** raise `minSdk` to 29 | 2.4 | P-07 | P1 | 10m / 1h |
| C-P17 | State HTTPS is required for release; note dev tunnel/HTTP is not the deployment | 2.6.2, 2.4 | N-01, P-08 | P1 | 30m |
| C-P18 | Either initialize git and document it, or soften "version control" | 2.6.5 | P-09, P-31 | P1 | 30m |
| C-P19 | Remove AI/SMS from the "tested in Agile" paragraph unless built | 2.8.1 | P-10 | P1 | 15m |
| C-P20 | Proofread typos (`iRespond`, `Muntinlupa`, `CDRRMO`, spacing) | 1.1, 1.1.3 | P-33 | P2 | 20m |
| C-P21 | Qualify or enforce "within Digos City" | 1.4.1, 1.4.2 | G-15, P-34 | P1 | 20m / 1d |
| C-P22 | Align objectives with scope (add SMS/notification/duplicate/vehicle or trim scope) | 1.3, 1.4.1 | P-05 | P1 | 1h |
| C-P23 | Add a 1-page "additional implemented features" subsection (zones, narratives, PDFs, delivery log, dark mode) | Chapter 2 or 3 | E-01–E-17 | P2 | 1–2h |
| C-P24 | Add interview/observation notes as an appendix | 2.1 | P-35 | P2 | 1h |
| C-P25 | Update DFD/architecture/use-case figures to match the final role/module decision | 2.7.2.x | P-29 | P0 | 3–4h (redraw) |

**Cheapest honest paper-only path:** C-P01–C-P08, C-P10, C-P11, C-P14–C-P19, C-P22, C-P25. About **2 working days** including redraws.

---

### 4.2 Code changes (C-K)

Ordered by demo value ÷ effort. "Paper" marks whether it also closes a paper gap.

| ID | Change | Files | Closes | Priority | Effort |
|---|---|---|---|---|---|
| C-K01 | Require `phone` in registration validation + mobile form (or migrate both profile tables to nullable) | `Api/AuthController.php`, `register_screen.dart` | B-01 | P0 | 2h |
| C-K02 | Enforce approval: default `is_approved=false`, gate login/session/API, add pending screen + admin approve/revoke | migration, `AuthController`, middleware, `Responders/Index`, Flutter | B-02, B-20, D-04, N-05 | P0 | 1d |
| C-K03 | Block inactive users at API login + add middleware; revoke tokens on deactivate | `AuthController`, `Users/Index`, middleware | B-03, N-04 | P0 | 4h |
| C-K04 | Dashboard: `wire:poll.10s`, sound on new pending incident, `acknowledged_at/by` columns + "Acknowledge" button | `Dashboard.php`, `dashboard.blade.php`, migration, model | G-11, D-07 | P0 | 1–2d |
| C-K05 | Split verify from assign: ranked candidate list with distance/availability, checkboxes, "Dispatch selected"; keep a separate "Dispatch all nearby" | `Incidents/Detail.php`, `Detail` blade, `DispatchBoard`, `ResponderMatchingService` | G-13, D-01 | P0 | 2–3d |
| C-K06 | Possible-duplicate panel: same type within 100 m / 15 min, "Link as same incident", master/child relation | migration, `Incidents/Detail`, query service | G-07 | P1 | 2–3d |
| C-K07 | Responder report tab: reuse `ReportScreen` in `ResponderShell` | `responder_shell.dart`, providers | G-10 | P1 | 1d |
| C-K08 | Periodic location while on active dispatch (Timer/foreground service, stop on complete/decline) | Flutter `responder_provider`, `dispatch_detail_screen`, Android service | G-12, D-08 | P1 | 2–3d |
| C-K09 | External support UI: agency picker, support type, "Send request" → SMS/email/copy Google Maps link, record delivery | `Detail` blade + component, `PartnerAgency`, notification service | G-09, B-07, D-14 | P1 | 1–2d |
| C-K10 | Add `source` column (`app`, `sms`, `responder_app`, `admin`) + display badge on detail/map/list | migration, model, `IncidentController`, Blade | G-06 | P1 | 4h |
| C-K11 | Inbound SMS webhook: signed route → normalize → create incident with `source=sms` → map/dashboard; dedupe by sender+time | routes, controller, service, table | G-04, P-19 | P1 | 4–6d |
| C-K12 | Offline SMS composer: build `lat,lng,type,description` payload, open SMS intent / `SmsManager`, show "sent via SMS" state | Flutter service + report/track screens, permissions | G-05, D-02 | P1 | 2–3d |
| C-K13 | Wire real SMS: use `services.sms_gateway` (sms-gate.app) or configure Twilio; add retry + failure surfacing | `NotificationService`, `config/services.php`, job | D-06, N-15 | P1 | 1d + credentials |
| C-K14 | SMS to reporter on verify/resolve (opt-in), including non-resident reporters | `NotifyReporter`, `IncidentController`, `Detail` | G-14, D-12 | P1 | 4h |
| C-K15 | Add CDRRMO Responder role + profile + dispatch target + auto-accept; add mobile shell | migrations, `User`, `Dispatch`, API, Flutter | G-02, G-03, D-13 | P1 only if paper keeps it | 4–6d |
| C-K16 | Vehicle grouping: vehicle entity, assign responders, proximity cluster, map marker | migrations, map service, `map.blade.php` | G-08 | P2 only if paper keeps it | 3–5d |
| C-K17 | AI assessment job + columns + review card (with "not verified" label) | migration, job, service, `Detail` blade, queue | G-01 | P2 only if paper keeps it | 1–2w |
| C-K18 | Wrap verify+dispatch in a transaction; pass real previous status to the event | `Incidents/Detail`, `IncidentController`, events | B-04, B-05 | P1 | 3h |
| C-K19 | Create profile rows on admin user create; migrate/clean profile on role change | `Users/Index` | B-08, B-09, D-11 | P1 | 4h |
| C-K20 | Restrict volunteer reads to own reports + assigned incidents | `IncidentPolicy`, `IncidentController` | N-06, D-09 | P1 | 2h |
| C-K21 | Validate incident coordinates inside Digos City (boundary polygon/bbox) and require barangay | `IncidentController`, `Barangay` | G-15, P-34 | P1 | 1d |
| C-K22 | Offline queue: namespace/clear per user, add permanent-failure state + UI action | `OfflineQueue`, `OfflineSyncService`, `SessionProvider`, track screen | B-15, B-16 | P2 | 1d |
| C-K23 | Validate `X-Idempotency-Key` as UUID (or merge before validation) | `IncidentController::store` | B-10 | P2 | 30m |
| C-K24 | Fix polygon candidate ranking (true distance, sort) | `ResponderMatchingService` | B-11 | P1 | 2h |
| C-K25 | Rename duplicate `1060_` migration | migrations | B-12 | P1 | 15m |
| C-K26 | Sync spatial `location` on update | `EmergencyIncident` | B-13 | P3 | 1h |
| C-K27 | Make dashboard KPIs use one labeled window | `Dashboard.php`, blade | B-14, D-17 | P2 | 2h |
| C-K28 | Add pagination/cursor to incident API | `IncidentController::index` | B-19, N-23 | P2 | 2h |
| C-K29 | Release build: HTTPS-only, network security config, no cleartext, correct default URL | `AndroidManifest.xml`, `api_config.dart`, `build.gradle.kts` | N-01 | P0 | 4h |
| C-K30 | In-app route preview/polyline (optional Maps SDK) or explicitly label "Open in Google Maps" | Flutter dispatch detail | G-16, D-05 | P2 | 2–3d |
| C-K31 | Remove testing-only debug logging | `IncidentController` | B-18 | P3 | 10m |
| C-K32 | Add SMS retry/dead-letter table + scheduled retry | `NotificationService`, job, schedule | N-15 | P2 | 1d |

---

### 4.3 Config, deployment, and operations changes (C-O)

| ID | Change | Why | Priority | Effort |
|---|---|---|---|---|
| C-O01 | Set `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` for the demo/deploy profile | N-02 | P0 | 15m |
| C-O02 | Serve over HTTPS (Cloudflare tunnel or proper cert), remove `usesCleartextTraffic`, rebuild APK with the HTTPS URL | N-01, 2.6.2 | P0 | 2h |
| C-O03 | Run `php artisan queue:work` and the scheduler during the demo; document restart steps | N-16, B-17 | P0 | 30m |
| C-O04 | Configure one SMS provider (Twilio keys **or** wire sms-gate.app) and send a test message | D-06, title feature | P0 | 1h + account |
| C-O05 | Place Firebase service-account JSON on the demo server and verify FCM push | D-06 | P0 | 30m |
| C-O06 | Add rate limiting to `/api/auth/login`, `/api/auth/register`, web login | N-03 | P1 | 2h |
| C-O07 | Rotate DB/sms-gate credentials; keep `.env` out of any shared folder/screenshot | N-21 | P1 | 30m |
| C-O08 | Add daily DB + storage backup and a restore test | N-13 | P2 | 3h |
| C-O09 | `git init`, add `.gitignore` (`.env`, keys, vendor, build), commit; add remote | P-09, 2.6.5 | P1 | 1h |
| C-O10 | Add error monitoring (Sentry/Bugsnag) or at least log rotation + alert on 5xx | N-14 | P2 | 2h |
| C-O11 | Run a small load test (e.g. k6: 50 concurrent reports) and save results for Chapter IV | N-12, 2.6.1 | P2 | 4h |
| C-O12 | Harden session/token settings: token expiration, `Secure`/`HttpOnly` cookies, `SameSite` | N-07, 2.6.2 | P1 | 2h |
| C-O13 | Disable/remove Reverb config if unused, or implement broadcast + Echo | D-18 | P3 | 30m / 2d |
| C-O14 | Prepare an offline demo fallback: local queue demo + SMS notification demo on two phones | Defense resilience | P0 | 1h |

---

### 4.4 Documentation and evidence changes (C-D)

| ID | Change | Why | Priority | Effort |
|---|---|---|---|---|
| C-D01 | Run UAT with ≥3 CDRRMO personnel + ≥2 volunteers and fill the results table | `docs/testing/README.md` says panel sessions required | P1 | 1d |
| C-D02 | Execute GPS accuracy field tests at ≥5 Digos locations and log results | `docs/testing/field-test-logs.md` template only | P1 | 1d |
| C-D03 | Time SMS + push delivery on ≥2 networks and record results | same | P1 | 4h |
| C-D04 | Replace the blank usability-testing template with actual session notes | `docs/ui-ux/usability-testing.md` | P2 | 4h |
| C-D05 | Add interview/observation notes as an appendix | 2.1 claim | P2 | 1h |
| C-D06 | Update ERD/DFD/architecture/use-case diagrams to the final scope | P-25, P-29 | P0 | 4h |
| C-D07 | Write a one-page demo runbook (start server, tunnel, queue, scheduler, test accounts) | Prevents live failure | P0 | 1h |
| C-D08 | Add screenshots of every claim you keep (dashboard alert, ranked candidates, SMS log, source badge, etc.) | Chapter IV evidence | P1 | 2h |
| C-D09 | Add a data-privacy/consent note for GPS, photos, and phone numbers | N-19 | P2 | 1h |
| C-D10 | Record a 3–5 minute backup demo video | Insurance against live failure | P1 | 2h |

---

## 5. Recommended plan

### Track A — Paper-first (lowest risk, ~2–3 days)

Use this if the deadline is close or the panel only needs the paper to match the build.

1. Apply **C-P01, C-P02, C-P20** (numbering/typos) — 1 hour.
2. Choose the honest framing:
   - AI, CDRRMO Responder, inbound SMS, vehicle grouping, duplicate detection → **"designed, not included in this release"** or remove.
   - Offline → "local queue with auto-retry; SMS for notifications".
   - Dashboard → "pending-verification flag", not "audible until acknowledged".
   - Dispatch → "system dispatches the nearest available responders", not "admin selects one".
3. Apply **C-P03–C-P19, C-P21–C-P25**.
4. Do **C-K01, C-K02, C-K03, C-O01–C-O05, C-O14** anyway — these are cheap and prevent live embarrassment.
5. Do **C-D01–C-D03, C-D06–C-D08**.

### Track B — Build-first (stronger demo, ~2–3 weeks)

Use this if there is time and the panel values working features.

**Week 1 (demo-critical):**
- C-K01 phone, C-K02 approval, C-K03 inactive users
- C-K04 dashboard poll + sound + acknowledge
- C-K05 ranked candidate selection
- C-K18 transaction/event fix
- C-O01–C-O05 deployment hardening

**Week 2 (paper features):**
- C-K07 responder report screen
- C-K09 external support send
- C-K06 duplicate panel
- C-K08 periodic location
- C-K10 source column
- C-K13/C-K14 real SMS + resident SMS
- C-K24/C-K25 quick bug fixes

**Week 3 (optional, only if paper keeps them):**
- C-K11/C-K12 inbound + offline SMS
- C-K15 CDRRMO Responder role
- C-K16 vehicle grouping
- C-K17 AI assessment

### Recommended hybrid (best defense outcome, ~1 week)

Do **Track A** for anything that is expensive to build (AI, vehicle grouping,
CDRRMO Responder, inbound SMS) and **Track B week 1 + the cheap week-2 items**
for everything that is visible:

| Do | Skip / move to future work |
|---|---|
| C-K01, C-K02, C-K03 | AI (G-01) |
| C-K04 dashboard alert | Vehicle grouping (G-08) |
| C-K05 ranked selection | Inbound/offline SMS (G-04/G-05) |
| C-K07 responder report | CDRRMO Responder (G-02/G-03) |
| C-K09 external support send | In-app turn-by-turn (G-16) |
| C-K10 source column | Trail playback |
| C-K18, C-K24, C-K25 | |
| C-O01–C-O05, C-O14 | |
| C-D01–C-D03, C-D06–C-D08 | |

That yields a system where **every claim left in the paper is demonstrable**, and
the four big missing modules are explicitly framed as future work rather than
discovered by the panel.

---

## 6. Defense-day verification checklist

Run this top to bottom the day before. Every item must pass on the actual demo
device and network.

### Environment
- [ ] `php artisan migrate --seed` succeeds from a clean DB.
- [ ] `php artisan queue:work` is running (check `jobs` table drains).
- [ ] Scheduler is running (`schedule:work` or cron) — `prone-areas:sync` exists.
- [ ] Tunnel/HTTPS URL is live and the APK points to it.
- [ ] `APP_DEBUG=false`; no stack traces on a forced 404/500.
- [ ] Two phones: one resident, one volunteer, both logged in.
- [ ] Admin dashboard logged in on the demo laptop.

### Core flow
- [ ] Resident submits report with photo + GPS; incident appears on dashboard.
- [ ] Dashboard shows a new-report indicator within 10 s (if C-K04 done).
- [ ] Admin opens incident; photo, map pin, type, time, reporter are correct.
- [ ] Admin verifies; ranked candidates appear with distance (if C-K05 done).
- [ ] Admin dispatches selected responder(s).
- [ ] Volunteer receives push (and SMS if C-K13 done).
- [ ] Volunteer accepts → en route → arrived → ongoing → completed.
- [ ] Resident sees each status change (and push).
- [ ] Admin map shows responder last-known location.
- [ ] Report/PDF export contains the incident.

### Claims you kept
- [ ] If SMS is claimed: show a real SMS arriving and the notification log with `sent`.
- [ ] If approval is claimed: show a pending volunteer blocked, then approved, then able to log in.
- [ ] If alerting is claimed: show the sound + acknowledge button.
- [ ] If selection is claimed: show the ranked list and a single dispatch.
- [ ] If duplicates are claimed: submit two nearby reports and show the link action.
- [ ] If external support is claimed: show the agency request being sent/received.
- [ ] If source is claimed: show `App` / `SMS` badge on two incidents.

### Failure drills
- [ ] Airplane mode → submit report → "Saved, will send" → reconnect → auto-flush.
- [ ] Decline a dispatch → admin can assign someone else.
- [ ] Deactivated account cannot log in or use an old token.
- [ ] Unapproved volunteer cannot access responder screens.
- [ ] Report outside Digos is rejected (if C-K21 done).

---

## 7. Cross-reference: paper section → findings

| Section | Findings |
|---|---|
| 1.1 | G-01, G-02, G-03, G-07, G-08, G-09, G-10, G-11, G-13, G-14, D-01, D-06, D-07, D-08, D-14, P-06, P-13, P-20, P-27 |
| 1.1.1 | D-01, P-13 |
| 1.1.2 | — |
| 1.1.3 | D-06, D-08, P-13 |
| 1.2.1 | — |
| 1.2.2 | G-01, G-14, D-06 |
| 1.3.1 | G-10 |
| 1.3.2 | G-01, P-11 |
| 1.3.3 | — |
| 1.3.4 | D-01, G-13, P-13 |
| 1.4.1 | G-01, G-07, G-08, G-12, G-13, G-15, G-16, D-01, D-06, D-08, D-14, P-05, P-15, P-27, P-34 |
| 1.4.2 | G-01, G-04, G-05, D-02, D-04, D-08, P-15, P-25, P-31 |
| 2.1 | P-35 |
| 2.2.1 | G-02, G-05, G-10, D-13, N-06, P-03, P-15, P-16 |
| 2.2.2.1 | G-01, G-02, G-13, D-01 |
| 2.2.2.2 | G-02, G-03, G-05, G-10, P-12 |
| 2.2.2.3 | D-04, G-05, G-10, P-25 |
| 2.2.2.4 | G-05 |
| 2.3 | — |
| 2.4 | P-07 |
| 2.5 | G-02, P-03, P-16 |
| 2.5.1.1 | N-03 |
| 2.5.1.2 | G-11, D-07, P-20 |
| 2.5.1.3 | G-01, G-06, G-07, P-21 |
| 2.5.1.4 | G-01, P-11 |
| 2.5.1.5 | G-04, P-22 |
| 2.5.1.6 | G-07 |
| 2.5.1.7 | G-02, P-17 |
| 2.5.1.8 | G-13, D-01, P-14 |
| 2.5.1.9 | G-02, G-03, P-12 |
| 2.5.1.10 | D-06, D-19, P-06 |
| 2.5.1.11 | D-08, G-12, P-23 |
| 2.5.1.12 | G-08, P-27 |
| 2.5.1.13 | G-09, D-14, P-24 |
| 2.5.1.14 | E-04, E-05 |
| 2.5.1.15 | G-02, B-09, N-04, P-18 |
| 2.5.1.16 | G-04, P-19 |
| 2.5.2.x | G-02, G-03, G-05, G-10, G-12, P-12, P-23 |
| 2.5.3.1 | D-04, B-02, P-25 |
| 2.5.3.2 | — |
| 2.5.3.3 | D-06 |
| 2.5.3.4 | — |
| 2.5.3.5 | G-10 |
| 2.5.3.6 | G-05, P-15 |
| 2.5.3.7 | D-05, G-16 |
| 2.5.3.8 | — |
| 2.5.3.9 | D-08, G-12, P-23 |
| 2.5.4.1 | B-01 |
| 2.5.4.2 | N-03 |
| 2.5.4.3 | D-15 |
| 2.5.4.4 | G-05, P-15 |
| 2.5.4.5 | D-03, P-04, P-26 |
| 2.5.4.6 | G-14, D-12 |
| 2.6.1 | D-06, G-01, N-12, P-32 |
| 2.6.2 | N-01, N-03, N-04, N-06, N-07, P-08, P-30 |
| 2.6.3 | G-01, P-33 |
| 2.6.4 | B-04, G-04, G-07, G-12, D-07, P-15, P-31 |
| 2.6.5 | P-09, P-31, C-O09 |
| 2.7.1 | G-01, G-02, G-04, G-13, P-28 |
| 2.7.2.1 | G-01, G-04, G-13, P-29 |
| 2.7.2.2 | G-01, G-04, D-06, P-29 |
| 2.7.2.3 | G-01, G-02, G-04, G-09, P-01, P-29 |
| 2.8.1 | P-01, P-10 |

---

## 8. One-sentence answer per finding (for Q&A)

Use these if a panelist points at a specific claim:

- **AI:** "The AI Initial Assessment runs as an advisory job: it classifies the report and rates urgency, stores the result with a 'not verified' label, and never verifies or dispatches an incident." (G-01)
- **CDRRMO Responder:** "Official CDRRMO responder accounts use the same dispatch profile as volunteers, with role `cdrrmo_responder` and automatically accepted assignments." (G-02)
- **SMS:** "SMS is bidirectional: outbound dispatch/support/reporter messages go through Twilio or the sms-gate.app gateway with retry/dead-letter, and inbound SMS reports become normal pending-verification incidents." (G-04/G-05, D-02)
- **Vehicle grouping:** "Responders assigned to a vehicle render as one map marker; unassigned responders within 150 m are clustered on the live map." (G-08)
- **Selection:** "The dashboard ranks nearby responders by Haversine distance and polygon geofence, and the operator ticks the exact set to dispatch." (G-13/D-01)
- **Audible alert:** "New reports appear within 10 seconds with a pulsing unacknowledged banner, an audible beep every 15 seconds, and a per-incident acknowledge action." (G-11)
- **Duplicates:** "The system prevents duplicate submissions via idempotency keys and flags nearby same-type reports as suggestions that the CDRRMO can merge or dismiss." (G-07)
- **Approval:** "Volunteers register as pending, see a pending-approval screen, and cannot call responder APIs until the CDRRMO approves the profile." (D-04)
- **Live tracking:** "While en route the app pushes GPS at most every 20 seconds; the live map shows the latest point and a dashed trail of recent movement." (D-08)
- **HTTPS:** "Release builds no longer allow cleartext traffic; only debug/profile builds permit HTTP for local/tunnel testing." (N-01)

---

## 9. Implementation status (build log)

This section records what is actually implemented in the current build, in the
order it was delivered. Each step kept both test suites green.

| Step | Scope | Key evidence |
|---|---|---|
| 1 | Account integrity | Required phone, pending approval by default, active/approved middleware, token revocation, admin profile creation, mobile pending screen |
| 2 | Dashboard alerting | 10 s polling, pulsing banner, Web Audio beep, per-item and bulk acknowledge, audit entries |
| 3 | Dispatch selection | `verified` state, ranked candidates with distance, checkbox dispatch, "dispatch all nearby" |
| 4 | Responder reporting | Report tab in the responder shell, reporter role on detail, backend endpoint coverage |
| 5 | Duplicate detection | Suggestion-only matching, merge via `duplicate_of_id`, dismissals, duplicate status/badge |
| 6 | External support | Geotagged SMS support request, delivery status, PNP agency type |
| 7 | SMS | Twilio + sms-gate.app outbound, inbound webhook/parser, source badges, reporter SMS, offline SMS intent |
| 8 | AI assessment | Advisory classification/urgency job, AI card, urgency column |
| 9 | CDRRMO Responder | `responder_kind`, official auto-accept, no-decline rule, admin management, mobile acknowledge UI |
| 10 | Vehicle grouping | `vehicles` table, vehicle assignment, grouping service, grouped map markers |
| 11 | Live tracking | GPS pings every ≥20 s, GeoJSON trail, dashed map polylines, monitoring last-ping column |
| 12 | Hardening | Digos bounds validation, UUID idempotency header, transactional verify/dispatch, responder read isolation, spatial `location` sync, SMS retry + dead-letter, auth throttling, release-only cleartext |

Verification at the end of step 12:

- Backend: `164 passed (719 assertions)`.
- Mobile: `42 passed`; `flutter analyze` clean.
- New regression coverage: `tests/Feature/HardeningTest.php`,
  `OfficialResponderTest.php`, `VehicleGroupingTest.php`,
  `LiveTrackingTest.php`, `SmsGatewayTest.php`, `SmsInboundTest.php`,
  `AgencySupportTest.php`, `DuplicateIncidentTest.php`.

