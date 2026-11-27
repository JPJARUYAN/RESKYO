# RESKYO — Field Test Logs: GPS Accuracy & Notification Delivery (Phase 9)

> Two field exercises that must be documented against the thesis's stated
> limitations. GPS results feed **Limitations §1.4.2**; notification timing
> records **Phase 7 step 3** delivery measurement. Run on real devices, on
> real networks, in Digos City.

---

## 1. General test conditions (fill once per session)

| Item | Detail |
|---|---|
| Session ID | GPS-01 / NT-01 / … |
| Date & time window | |
| Devices used (model / OS / app build) | |
| Networks available (SIM providers, LTE/5G/WiFi) | |
| Weather / sky visibility (GPS only) | |
| Tester / recorder names | |

---

## 2. GPS accuracy test (Limitations §1.4.2)

Method: at each location, stand still for 30 s with the app open on the Report
screen. Record the app's reported lat/long and compare against a reference
measurement (a second phone's Google Maps "My Location" crosshair, or a
survey marker). Compute horizontal error with the Haversine formula
(`DistanceCalculator` on the backend, or any geodesic calculator).

Use **≥5 locations across Digos City**. Start with the Poblacion (Digos
Proper), San Jose, and Matti; extend with the rest of the app's barangay list.

```
Location: ____   Barangay: ____   Reference point: ____
Sky visibility: [Clear / Overcast / Rain]   Obstructions (buildings/cover): ____
   Fix # | App lat    | App lng    | Reference lat | Reference lng | Error (m)
   1     |            |            |               |               |
   2     |            |            |               |               |
   3     |            |            |               |               |
   Mean horizontal error: ____ m   Max: ____ m
   Time to first fix: ____ s   Fix lost at any point? [Y/N] ____
```

### Acceptance vs. §1.4.2
- Expected: mean horizontal error within the accuracy claim stated in the
  thesis (typical consumer GNSS: 3–10 m open sky, 10–30 m urban canyon).
- Note where the app's coordinate precision is *used*: incident lat/long and
  responder-to-incident distance ranking. A 10–30 m error does not change
  nearest-responder ranking between barangays.

### Compiled GPS results table (fill at the end)
| Location | Mean error (m) | Max error (m) | First fix (s) | Limitation confirmed? |
|---|---|---|---|---|
| | | | | |

---

## 3. Notification delivery test (Phase 7 step 3)

Method: from the CDRRMO dashboard, trigger a dispatch to a responder whose
device has push enabled and a phone number registered for SMS. Log the server
`sent` timestamp, the on-device receipt timestamp (push payload arrival /
SMS arrival), and the delta. Repeat ≥2× per network.

```
Test #: ____   Network: [SIM-1 / SIM-2 / WiFi]   Technology: [LTE/5G/WiFi]
Dispatch id: ____   Responder: ____   Device: ____

Channel | Server send (UTC)  | Device receive (UTC) | Delta (s) | Result
Push    |                    |                      |           | [Delivered / Failed]
SMS     |                    |                      |           | [Delivered / Failed]

Push token state on device: [fresh app open / backgrounded / force-stopped]
SMS provider reported delivery? [Y/N]   (provider record if available)
Notes: ____
```

### Acceptance vs. Phase 7 step 3
- Push: payload delivered ≤ 5 s after dispatch under normal conditions.
- SMS: delivery recorded; offline/queued SMS failure paths logged as `failed`
  with the reason (the integration test simulates this when the SMS channel is
  disabled).

### Compiled timing results table (fill at the end)
| Test # | Network | Tech | Push delta (s) | SMS delta (s) | Push result | SMS result |
|---|---|---|---|---|---|---|
| | | | | | | |
| **Mean** | | | | | | |

---

## 4. Roll-up

- [ ] GPS errors measured at ≥5 locations, compared to §1.4.2 claim
- [ ] Push + SMS deltas logged on ≥2 networks, ≥2 runs each
- [ ] Deviations from acceptance noted as known limitations with evidence
- [ ] Raw logs archived in `docs/testing/` and summarized in Chapter V

---

## 5. Rehearsal run log (not a physical field test)

Rehearsal of the full role flow on a single real device, run from the lab desk
(6.7444045, 125.344658), against the live local backend over adb. These entries
document the **process rehearsal only**; the physical Digos City GPS + real
network runs still need a human on-site (Sections 1–4 remain open).

### 2026-08-06 — Rehearsal A (resident → dispatch → resolve; offline queue)

| Step | Result | Evidence |
|---|---|---|
| Resident login `resident@reskyo.test` | OK — lands in ResidentShell ReportScreen, GPS captured (6.74440, 125.34466) | `uat-rehearsal/02`-`03` missing (see notes) |
| Online report with real camera photo | Incident **#22** (Fire) — `pending_verification`, submit wall 12.2 s | `api/incidents/22` |
| True offline submit (airplane mode + `adb reverse` removed) | Stayed in `reskyo_pending.db`, badge "1" — NOT on backend | `uat-rehearsal/04`-`06` missing |
| Reconnect (reverse restored + airplane off) | `OfflineSyncService` connectivity flush → incident **#24**, badge cleared | `uat-rehearsal/07` missing |
| Admin verify-and-dispatch #24 (responder 71 km away) | `dispatched: 0` (3 km geofence correctly rejected) | `api` 13:07:11Z |
| Responder moved to incident coords, #24 reset + re-dispatched | `dispatched: 1` — dispatch **#7** assigned to responder 1 | `api` 13:09:51Z |
| Responder accept → en route → arrived → operation ongoing → completed | All states advanced; incident **resolved**; 11-event trail | `uat-rehearsal/08`-`12` |
| Resident My Reports | Incident #24 shows **Resolved** | `uat-rehearsal/13` |
| Resident Alerts feed | Received "New dispatch: Fire" push + manual FCM test | `uat-rehearsal/14` |

**Operational findings**
1. **Queue worker required.** `QUEUE_CONNECTION=database`; the detached server
   runs only `artisan serve`, so dispatch-notification jobs sat in `jobs` until
   manually flushed with `php artisan queue:work`. Updated `storage/serve.cmd`
   to also start a queue worker (`reskyo-queue`, log `storage/logs/queue-run.log`).
2. **FCM push works** (backend marked `sent`, payload reached the device), but
   delivery had noticeable latency (several minutes) for the 13:25Z push.
   Measure deltas during the physical run (Section 3).
3. **SMS channel** remains `failed` by design (SMS gateway disabled in dev) —
   matches the documented Phase 7 offline/failure path.
4. **Device-token per session:** responder token registered; a separate resident
   token row was not observed after the user switch on the same device. Re-check
   during the physical run (each user on their own device).

**Notes on evidence gaps**
- The `02`–`07` screenshots listed in earlier session summaries are **not on
  disk** in `docs/testing/uat-rehearsal/` (only `01` and `08`–`14` exist).
  Their claims were verified via the API/DB; screenshots may need re-capture
  during a repeat rehearsal if the thesis needs them.

### 2026-08-06 — Map & connectivity verification

**Accuracy**
- `/map/geojson` emits standard GeoJSON `[lng, lat]`; the Leaflet view reads
  `coordinates[1]` (lat) / `coordinates[0]` (lng). All 15 active incidents
  returned at their exact stored coordinates (Digos seeds at 6.093/6.1064 and
  rehearsal incidents at 6.7444,125.3446).
- GPS capture uses `LocationAccuracy.high` with a 20 s time limit (fresh fix,
  not cached).
- Mobile **Map** buttons deep-link `google.com/maps/search/?api=1&query=lat,lng`;
  verified on-device: opened Google Maps at `6.7444045,125.3446580`, resolved
  to Plus Code `P8VV+QV7` Digos, Davao del Sur. Evidence `uat-rehearsal/15`.

**Network compatibility**
- Admin map: **Leaflet 1.9.4 vendored** into `reskyo-backend/public/vendor/leaflet/`
  (js/css + images) — the `unpkg` CDN dependency is gone, so a restricted LAN no
  longer breaks the map. Base tiles still come from `tile.openstreetmap.org`
  (verified reachable; a real PNG tile was fetched). The `/map` page renders
  (200) with only local assets.
- Mobile app: `API_BASE_URL` is compiled in via `--dart-define` (default
  `10.0.2.2:8000` is emulator-only). Field builds must point at the CDRRMO
  machine's LAN IP (office WiFi) or a publicly reachable address (SIM).
  Cleartext HTTP is allowed. Documented in `reskyo_mobile_app/README.md`.
- Every verified map/tile endpoint (OSM tiles, Google Maps) is reachable from
  the current network.

### 2026-08-07 — Dark-mode visual audit + admin Live Map Digos constraint

Two non-physical QA passes from the lab desk: (a) dark-mode audit of the last
five light-token screens on the real device, and (b) constraining the web admin
Live Map to Digos City territory.

**A. Dark-mode audit (mobile, on-device, `flutter analyze` + `29/29` tests clean)**

Remaining screens that still hardcoded light tokens were refactored onto the
`RkContext` palette (`app_theme.dart` semantic getters switching on
`Theme.brightness`): `report_screen.dart` (15 refs), `track_screen.dart` (4),
`empty_state.dart` (4), `dispatch_list_screen.dart` (2),
`splash_screen.dart` (1).

| Screen | Dark evidence | Sample |
|---|---|---|
| Dispatch list (responder) | `uat-rehearsal/23` | cards `#101A2C` on `#080D18` |
| Report form (resident) | `uat-rehearsal/24` | same dark canvas/card |
| My Reports / track | `uat-rehearsal/25` | dark canvas/card |
| Incident detail | `uat-rehearsal/26` | dark canvas/card |
| Alerts empty state | `uat-rehearsal/27` | dark canvas/card |
| Track after refactor (light control) | `uat-rehearsal/28` | light `#EEF2F8` intact |
| Resident Profile tab + logout | `uat-rehearsal/29` (light) / `30` (dark) | stats Active/Pending/Resolved |

**B. Admin Live Map locked to Digos City**

Previously `map.blade.php` centered the Leaflet view at `[6.1064, 125.3576]`
(~70 km from Digos) with **no** `maxBounds`, so the map free-roamed worldwide.
Fixed:

- New `config/digos.php`: center `6.7443, 125.3565`; axis-aligned bounds
  `lat 6.65–7.00, lng 125.15–125.40`. The box follows RA 8798 metes & bounds
  (Gulf coast → Kapatagan ~6.93 → Mt. Apo peak ~6.99), replacing an earlier
  coastal-only guess.
- `resources/views/livewire/map.blade.php`: view centered on real Digos,
  `maxBounds` + `maxBoundsViscosity: 1.0` (hard lock), dashed bounds rectangle.
- `MapGeoJsonController`: feed filtered to the Digos bounds server-side, so the
  stray seed/test incidents at `6.093, 125.174` no longer appear.
- Feature test updated to assert the bounds filter; `php artisan test` stays
  **64/64 (256 assertions)**.
- Verified against the live server: `/map` HTML serves `maxBounds`/center
  `6.7443` (old `6.1064` gone); `/map/geojson` returns only 4 in-bounds active
  incidents (`6.744–6.750, 125.344–125.350`); authenticated headless-browser
  pass confirmed Leaflet rendered, bounds tooltip present, screenshot saved as
  `uat-rehearsal/31-admin-live-map.png`.

**Notes**
- The `6.093/125.174` seed/test incidents are still in the DB and still visible
  on the **mobile** resident/responder flows (those APIs are not Digos-scoped);
  only the web admin Live Map is constrained. Clean up the DB rows if the
  thesis expects Digos-only data everywhere.

### 2026-08-09 — Web admin: 10-tab UI/UX consistency + Livewire pagination

QA pass (headless Chrome + CDP against the live backend) to make the admin
dashboard's 10 tabs render with one consistent design system and no broken CSS.

**Design-system unification (`reskyo-backend/public/css/admin.css`)**
- Added the missing component classes the views already used, so no page
  renders unstyled: `rk-btn-ghost`, `rk-btn-danger`, `rk-field-err`,
  `rk-chip`/`rk-chip-row`, `rk-btn-row`, `rk-th-actions`, `rk-form-grid-3`,
  `rk-stats`/`rk-stat-grid`/`rk-stat-grid-4`, `rk-monitor-top`/`avatar`/`name`/
  `meta`/`list`, `rk-dispatch-card`, `rk-select-sm`, `rk-timeline-compact`,
  `rk-chart-grid`, `rk-chart-wrap` (320px fixed chart height), and `.disabled`
  state for pagination.
- Removed double-chrome `.rk-card rk-toolbar` wrappers on responders, agencies,
  users, notifications, reports → single `.rk-toolbar` with labeled
  `.rk-field` filters and `.rk-btn-ghost` Reset on every tab.
- Reports charts wrapped in a fixed-height `rk-chart-wrap` (canvases no longer
  collapse to 0 height).

**Pagination fix (root cause + fix)**
- Diagnosed why `/incidents` (22 rows) and `/notifications` (27 rows) showed
  no styled pagination despite a custom `resources/views/vendor/pagination/
  tailwind.blade.php` existing: the pages are **Livewire v4** components, and
  `Livewire\Features\SupportPagination` temporarily overrides
  `Paginator::$defaultView` to `livewire::tailwind` while rendering
  (`vendor/livewire/livewire/src/Features/SupportPagination/SupportPagination.php:52-60`),
  so the plain-Laravel override is never used inside Livewire components.
- Fix: added `resources/views/vendor/livewire/tailwind.blade.php` (the
  publishable override location) emitting the same `.rk-page` design with
  `wire:click` Prev / page numbers / Next buttons.
- Verified live (CDP, authenticated): `/incidents` and `/notifications` render
  4 `.rk-page` elements; clicking Next pages through (15 rows → 7 rows,
  `?page=2`), Prev returns to page 1. Evidence `uat-rehearsal/32` and `/33`.
- Re-verified the Live Map on the new IP: page serves center `6.7443,125.3565`,
  `maxBounds` + `maxBoundsViscosity:1.0`, bounds rectangle, Leaflet rendered
  (tiles loaded); `/map/geojson` returned **5/5 features inside the Digos box,
  0 out of bounds**. Evidence `uat-rehearsal/34-admin-map-digos-focus.png`.

### 2026-08-09 (later) — Prone-area zones on the Live Map + incident zone tagging

Added recorded hazard zones to the admin map, typed by the system's own
incident vocabulary and linked to incidents so the zone history is kept.

**Data model**
- New `prone_areas` table (`1060_create_prone_areas_table.php`): `name`,
  `barangay_id`, `incident_type_id`, `description`, `polygon` (JSON `[lng, lat]`
  ring); plus `prone_area_id` on `emergency_incidents` (`1061_...`).
- `App\Models\ProneArea` with a ray-casting point-in-polygon `contains()`.
- `App\Services\ProneAreaService::resolveFor()` picks the best zone for a point:
  matching emergency type first, then smallest polygon; `backfill()` re-tags
  existing incidents.
- `ProneAreaSeeder` records 5 Digos zones (approx. boundaries to refine with
  CDRRMO/MGB hazard maps): Central Market (fire), Aplaya coast (rescue),
  National Highway corridor (vehicular accident), San Miguel belt (medical),
  Balasinon upland (rescue). Backfill tagged **4 existing incidents**.

**Integration**
- `IncidentController::store` auto-tags `prone_area_id` on every new report;
  the incident API (`index`/`show`/`store`) now loads `proneArea`.
- `/map/prone-geojson` (`ProneGeoJsonController`) returns the zones as GeoJSON
  polygons with type, color and `incident_count` (the recorded history).
- Map renders the polygons (dashed, type-colored, 16% fill) with hover tooltips
  ("Prone to: X · N incidents recorded") and a "Prone areas" legend.
- Admin Incidents table adds a **Prone zone** column (zone name + type chip).

**Verification (live, CDP, `192.168.68.118:8000`)**
- `/map/prone-geojson` → 200, 5 polygon features with counts (National Highway
  corridor: **4 recorded incidents**); map page shows the Prone areas legend +
  polygons; Incidents table shows the Prone zone column with 4 tagged rows.
  Evidence `uat-rehearsal/35-admin-map-prone-areas.png`,
  `uat-rehearsal/36-admin-incidents-prone-zone.png`.
- Tests: 5 new cases in `tests/Feature/ProneAreaTest.php` (point-in-polygon,
  type-match resolution, store auto-tag, GeoJSON counts). Suite now
  **69 passed (273 assertions)**.

**Network change (affects on-site runs)**
- The dev PC's LAN IP moved again to **`192.168.68.118:8000`** (from
  `192.168.0.108`). Backend restarted via the `reskyo-serve` scheduled task;
  `/up` 200. The mobile APK still points at the old `10.10.10.143:8000` build
  and must be rebuilt with `--dart-define=API_BASE_URL="http://192.168.68.118:8000"`
  before any device rehearsal.

### 2026-08-09 (evening) — Report-driven prone zones: live + accurate to recent reports

Upgraded the prone-area feature so the map reflects what residents are actually
reporting, in near real time, not just the seeded geography.

**Live hotspots (real-time, no caches)**
- `App\Services\ProneAreaService::reportHotspots($days)` clusters the recent
  incident reports inside the Digos bounds per emergency type + ~2.8 km grid
  cell (`REPORT_CELL_DEG = 0.025`), returning centroids with `count` and a
  radius that grows with volume (up to 0.08 deg ≈ 8.9 km).
- `ProneGeoJsonController` (`/map/prone-geojson?days=N`) now returns **both**:
  the recorded `hazard` polygons **and** `reports` hotspots as Point circles,
  type-colored. `days` clamps to 0–3650; `generated_at` + `window_days` in the
  payload. Hazard-polygon `incident_count` / `recent_count` are computed by
  ray-casting the actual reports inside each polygon (geometry-based, so
  tooltips stay accurate no matter which zone a report was tagged to).
- Map adds a **Report window** legend selector (7 / 14 / 30 / 60 days / All
  time) that refetches the overlay; whole overlay still refreshes every 5 s.
  Solid circles = live hotspots, dashed polygons = recorded hazard zones.

**Records stay accurate**
- New `source` column on `prone_areas` (`1062_...`): `hazard` (recorded) vs
  `reports` (auto-derived). Existing seeded zones are `hazard`.
- `prone-areas:sync` artisan command
  (`app/Console/Commands/ProneAreasSync.php`) rebuilds the recorded
  `reports`-source zones from the recent clusters (≥ 2 reports), drops stale
  ones, and re-tags every incident. Scheduled `dailyAt('00:10')` in
  `bootstrap/app.php` `->withSchedule()`.
- `ProneAreaService::resolveFor()` prefers report-derived zones, then the
  matching emergency type, then the smallest polygon, so new reports tag to
  what is happening there now. Old `ProneAreaAnalyticsService` removed.

**Verification (live, CDP, `192.168.68.118:8000`)**
- `/map/prone-geojson` → 200, 9 features: 5 `hazard` polygons (National Highway
  corridor: **4 reports inside**) + 4 `reports` circles (Fire ×2 [4 + 1],
  Rescue ×1, Medical ×1). `?days=7` vs `?days=0` both honored live.
- Map page: legend now has **Report window**, the 5-option selector renders,
  15 overlay paths (polygons + circles + markers). `prone-areas:sync` recorded
  1 report zone and re-tagged 7 incidents.
  Evidence `uat-rehearsal/37-admin-map-live-hotspots.png`.
- Tests: `tests/Feature/ProneAreaTest.php` updated to the Point-cluster shape
  + new geometry-based hazard count case. Suite now **72 passed
  (309 assertions)**.

### 2026-08-09 (night) — Mobile "Zones" tab + shared prone-areas API

Brought the prone-area map to the resident app and shared the GeoJSON source
between the admin map and the mobile API.

**Mobile `Zones` tab**
- `lib/ui/resident/prone_map_screen.dart` — flutter_map 8.3.1 map: OSM tiles,
  Digos bounds rectangle, recorded `hazard` zones as **dashed** polygons,
  live `reports` hotspots as filled circles (`CircleMarker(useRadiusInMeter)`),
  info card with refresh, legend card with report-window `SegmentedButton`
  (7/14/30/60/All), and an `EmptyState` retry when the fetch fails. 5th tab on
  the resident `NavigationBar` (`resident_shell.dart`); `ProneAreaProvider`
  wired through `main.dart`/`app.dart`, refetched on tab switch.
- New files: `lib/models/prone_area.dart` (GeoJSON `FeatureCollection` →
  `ProneAreaFeature`), `lib/services/prone_area_service.dart`,
  `lib/providers/prone_area_provider.dart`. Packages added: `flutter_map 8.3.1`,
  `latlong2 0.10.1`.

**Shared GeoJSON + mobile API**
- `ProneAreaService::geoJson($days, $colors)` centralizes the FeatureCollection;
  `ProneGeoJsonController` and the new `Api\ProneAreaController`
  (`GET /api/prone-areas`, Sanctum-protected) both call it. Per-type colors live
  in `ProneAreaService::TYPE_COLORS`; `ProneGeoJsonController::TYPE_COLORS`
  aliases it for the blade.
- `ProneAreaSeeder` refined to **7 realistic barangay polygons** (Digos Central
  Market, Aplaya coast, National Highway corridor, San Miguel, Balasinon,
  Tubod–Sta. Ana, Kapatagan/Mt. Apo trailhead), `updateOrCreate` by name +
  `backfill()`.

**Verification (live API, `192.168.68.118:8000`)**
- The running `php artisan serve` predated the `routes/api.php` edit, so every
  `/api/*` route was 302→`/login`. Killed the stale process (PID 20260) and
  restarted via `schtasks /run /tn reskyo-serve`.
- `POST /api/auth/login` (resident) → token → `GET /api/prone-areas?days=7` →
  200, **11 features**: 7 `hazard` polygons + 4 `reports` hotspots (Fire ×2
  [4 + 1], Rescue ×1, Medical ×1). Note: hazard `incident_count` = 0 because
  the demo incidents cluster near `6.744, 125.345`, outside the seeded barangay
  polygons — hotspots still render from the reports.
- Backend suite: **73 passed (326 assertions)** after adding the mobile API
  test. Mobile: `flutter analyze` clean, `flutter test` **29/29**.

**Release APK**
- `flutter build apk --dart-define=API_BASE_URL="http://192.168.68.118:8000"`:
  in-place build fails because the OneDrive `문서` path mangles to `??` in the
  Dart AOT snapshotter (`gen_snapshot` exit 255); built in an ASCII temp copy
  instead. R8 then failed on missing `androidx.window` classes — fixed with
  `android/app/proguard-rules.pro` (`-dontwarn androidx.window.**`). APK
  (51.6 MB) copied to `build/app/outputs/flutter-apk/` and byte-verified to
  embed the new URL (old `10.10.10.143` gone).

### 2026-08-10 — Any-network access: Cloudflare tunnel + in-app server address

Goal: the app must work from any Wi-Fi or cellular connection, not just the LAN
the backend happens to be on.

**Public endpoint (Cloudflare quick tunnel)**
- The machine's Wi-Fi IP changed (`192.168.68.118` → `10.10.10.20`) while the
  browser pointed at the old one — "This site can't be reached". This is why a
  hard-coded LAN IP is fragile. `cloudflared` installed to
  `%LOCALAPPDATA%\cloudflared\cloudflared.exe` and run against the backend:
  `cloudflared tunnel --url http://localhost:8000 --no-autoupdate`.
- Public URL: `https://sought-utils-beliefs-use.trycloudflare.com` — verified
  `GET /up` → 200, `GET /login` → 200, and `POST /api/auth/login` (resident)
  → token through the tunnel. The first quick tunnel (QUIC protocol) began
  flapping ("control stream encountered a failure while serving") minutes after
  start; restarting with `--protocol http2` (TCP instead of UDP) fixed it. The
  QUIC flap then recurred as "Unauthorized: Tunnel not found" — quick tunnels
  are inherently unstable; a named tunnel needs a domain on Cloudflare (eu.org
  is the free option, ~days approval), so this release keeps the quick tunnel +
  the in-app editor as the operational model.

**Quick-tunnel operation (free, no domain)**
- Runner: `C:\Users\admin\AppData\Local\Temp\opencode\reskyo-tunnel.bat` runs
  `cloudflared tunnel --url http://localhost:8000 --protocol http2
  --no-autoupdate --logfile %TEMP%\cloudflared.err.log` in an infinite
  restart loop (auto-recovers if cloudflared dies). Owned by Task Scheduler
  task **`reskyo-tunnel`** (survives shell/reboots): `schtasks /run /tn
  reskyo-tunnel` to (re)start.
- After any restart the URL **changes**. Read the new URL with:
  `Get-Content $env:TEMP\cloudflared.err.log | Select-String "https://"` (last
  match), then re-enter it on the phone in **Server address** (login screen or
  resident/responder profile → Connection). No rebuild needed.
- Live status: `curl https://<current-url>/up` → 200 means the tunnel is
  serving the backend. Caveat: a quick-tunnel URL is random **per restart** —
  after any tunnel restart, re-enter the current URL in the app's Server
  address field.

**Runtime-configurable API base URL (no rebuilds)**
- `ApiConfig.baseUrl` is now mutable (was a compile-time const); the persisted
  value loads in `main()` before `ApiClient` is built.
- New reusable `lib/ui/widgets/server_url_tile.dart` — an editable "Server
  address" row that calls `ApiClient.updateBaseUrl()` and persists the choice
  via `SecureStorage` (`rk_api_base_url`). Added to the **login screen** (so a
  tester can fix the address before authenticating) and to the resident and
  responder **profiles** ("Connection" section).
- Dio timeouts bumped (`connectTimeout` 20 s, `receiveTimeout` 60 s) to absorb
  the slow server/tunnel. Image URLs (incident + dispatch details) already read
  `ApiConfig.baseUrl`, so they follow the change.
- Mobile: `flutter analyze` clean, `flutter test` **29/29**.

**Release APK**
- Rebuilt with `--dart-define=API_BASE_URL="https://volt-evaluation-utilization-beliefs.trycloudflare.com"`
  as the out-of-the-box default (tunnel URL byte-verified in the APK, 51.6 MB),
  installed on the phone (`3412531255000PD`) and launched. That URL is now
  dead (quick-tunnel restarts), so the phone must be pointed at the current
  URL via the **Server address** editor once. Future URL changes are handled
  the same way — no rebuilds.

### 2026-08-10 (pm) — Admin Live Map: prone-areas show/hide toggle

- The GIS Incident Map legend ("Prone areas") now has a **"Show prone areas"**
  checkbox that toggles the whole prone layer group (recorded hazard polygons +
  live report hotspot circles). When hidden the group is removed from the map
  and the 5 s refresh skips re-fetching `/map/prone-geojson` until re-enabled
  (`resources/views/livewire/map.blade.php` + `admin.css` `.rk-map-toggle`).
- Verified live (headless Chrome + CDP, `10.10.10.20:8000`): overlay paths
  17 → 6 → 17 across hide/show (6 = bounds rectangle + 5 incident markers;
  the 11 prone features dropped out and restored exactly), toggle `checked`
  state flips correctly. Evidence: `docs/testing/uat-rehearsal/38-admin-map-prone-on.png`
  + `38-admin-map-prone-off.png`.
- **Bug found via tunnel**: the admin login silently failed through the HTTPS
  tunnel — Chrome rejected the form with "Form is not secure" because Laravel
  generated `http://` form actions (no trusted proxies configured →
  `X-Forwarded-Proto: https` ignored, `request()->secure()` false). Fixed by
  adding `$middleware->trustProxies(at: '*')` in `bootstrap/app.php`; the form
  action is now `https://…/login` and the full login → `/map` → toggle flow
  passes through the tunnel. Verified with the CDP script against the tunnel
  URL (toggle exists, overlay paths 17 → 6 → 17).

### 2026-08-10 (evening) — Mobile: full-size incident photo viewer

- Incident photos were locked to a fixed 200 px thumbnail with no way to see
  the full image. Added a reusable fullscreen, pinch-zoomable viewer
  (`lib/ui/widgets/fullscreen_photo.dart` — `showFullscreenPhoto` +
  `FullscreenPhotoViewer`, `InteractiveViewer` 1×–5×, loading + error states).
- Both incident detail screens now wrap the photo in a tappable area with a
  "View full photo" hint chip: resident `incident_detail_screen.dart` and
  responder `dispatch_detail_screen.dart` (photo guard refactored to a
  promoted local via `if (incident?.photo case final photoPath?)` to satisfy
  the null-safety analyzer).
- **Admin web**: the incident detail page (`livewire/incidents/detail.blade.php`)
  photo is now clickable (`img.rk-photo.rk-photo-zoom`) and opens a full-size
  lightbox (`.rk-lightbox` overlay, Escape / × / backdrop-click to close).
  Verified live via headless Chrome + CDP on `/incidents/28`: lightbox opens
  with the correct `src`, body scroll locked, closes via button and Escape.
  Evidence: `docs/testing/uat-rehearsal/40-admin-incident-photo-lightbox.png`.
- Mobile: `flutter analyze` clean, `flutter test` **29/29**; release APK
  rebuilt with the current tunnel default, installed on `3412531255000PD`,
  launched (PID 1265).

### 2026-08-10 (night) — Push-notification root cause + fix verified end-to-end

**Root cause of dead push** (see §3 notification tables): after reinstall the
phone kept sending the *old* FCM token — `restore()` in `session_provider.dart`
never re-registered it, and `main.dart` runs `fcm.init()` before
`session.restore()` while the `onTokenRegistered` guard skips until
`isAuthenticated`. Server-side rows confirmed the damage: `device_tokens=8`,
last resident token `2026-08-07`, and recent pushes all failed with
`NotRegistered` (stale tokens). FCM credentials themselves were never the
problem — a tinker probe to a fabricated token got a **token-level** rejection
("not a valid FCM registration token", row deleted afterwards), proving the
service account + pipeline work.

**Fix**: `SessionProvider.restore()` now re-registers the fresh FCM token
(`_auth.registerDeviceToken`, best-effort try/catch) after a restored session.

**Verified end-to-end on `3412531255000PD`** (APK 51.7 MB, tunnel default
`https://sought-utils-beliefs-use.trycloudflare.com`):
- **Session lost after reinstalls**: logcat showed
  `FlutterSecureStorage: Key mismatch / Algorithm changed` — the old install's
  encrypted session was undecryptable, so the app was on the login screen.
  Fresh login as `resident@reskyo.test` registered token id=18
  (`d08-lEdwSja81B7t0o5e`, `last_used_at` updated).
- **Live push**: `NotificationService::sendPush` → row **#30 status=sent**
  (no `NotRegistered`). Device Alerts tab displayed *"RESKYO test push — Live
  push delivered to your device at 06:44:05"* (in-app alert via
  `FirebaseMessaging.onMessage`, not a system notification).
- **`restore()` re-registration**: force-stop + relaunch went straight to Home
  (no login) and token id=18's `last_used_at` bumped to `06:45:54` — the
  restart re-registered automatically.
- Note: the app surfaces foreground pushes as in-app alerts (Alerts tab,
  bottom nav 4 of 5); there is no system-notification channel/persistent tray
  entry. A background/terminated-device tray notification is future work if
  the thesis requires it.

### 2026-08-10 (night) — Resident Live Map: "Show prone areas" toggle

- The resident Zones map (`lib/ui/resident/prone_map_screen.dart`) only ever
  rendered the prone layers — it had no way to hide them (the web admin's
  Live Map gained a "Show prone areas" toggle earlier). Added the same control
  to the mobile map: a `Switch` in the top info card that hides/shows the
  whole prone layer group (dashed recorded zones + solid live hotspots) while
  keeping the Digos boundary rectangle. Hiding only affects rendering — the
  data stays cached, so toggling back is instant (no refetch).
- Layer lists are conditionally empty (`const <Polygon>[]` / `const
  <CircleMarker>[]`) when off to avoid stale paint. Toggle state is local UI
  state and survives tab switches.
- Verified on `3412531255000PD`: switch present in Zones tab (`checked=true`
  by default), tap → `checked=false` (layers hidden), tap again →
  `checked=true` (layers restored). `flutter analyze` clean, `flutter test`
  **29/29**; release APK (51.9 MB, tunnel default) rebuilt + installed +
  launched.

### 2026-08-10 (night) — Live maps use the real Digos City boundary

- Both live maps previously drew a **rectangular bounding box** for "Digos
  City" (`config/digos.php` bounds + `L.rectangle`, and the mobile
  `_digosBoundsLayer()` rectangle). Replaced with the actual city boundary
  polygon (simplified approximation digitized from the supplied map image).
  Source preserved at `docs/geo/digos-city-boundary.geojson`.
- **Backend**: `config/digos.php` now ships a `boundary` ring ([lat, lng]).
  `bounds` = the polygon's bbox (lat 6.724–6.92, lng 125.258–125.391) and
  `center` = bbox center (6.822, 125.3245). The bbox still drives the admin
  map camera lock and the Digos-only incident filters
  (`MapGeoJsonController`, `ProneAreaService`), so out-of-city reports are
  now correctly excluded.
- **Admin web map** (`livewire/map.blade.php`): `L.rectangle` →
  `L.polygon(digos.boundary)` ("Digos City" sticky tooltip). Verified via
  headless Chrome + CDP through the tunnel: `usesPolygon=true`,
  `usesRectangle=false`, new coords embedded, old `125.15/6.65` gone, prone
  toggle + 11 prone features + 17 overlay paths intact. Evidence:
  `docs/testing/uat-rehearsal/41-admin-map-real-boundary.png`.
- **Resident mobile map** (`prone_map_screen.dart`): rectangle replaced by the
  real ring (`_digosRing`), camera center/bounds updated to the polygon bbox;
  model fallback center updated too (`prone_area.dart`). Evidence:
  `docs/testing/uat-rehearsal/42-resident-map-real-boundary.png`.
- Test updated: `ProneAreaTest::test_prone_geojson_splits_distant_reports_and_filters_bounds`
  used a "distant but in Digos" point at (6.66, 125.20) which now falls
  *outside* the real boundary; moved to (6.73, 125.30) (still far enough for
  a separate 0.025° cluster, still inside the polygon bbox). Backend **73
  passed (326 assertions)**; mobile `flutter analyze` clean + `flutter test`
  **29/29**; release APK rebuilt (51.9 MB), installed, launched.


### 2026-08-10 (late) - Prone layer = past reports only (admin web + resident mobile)

- User redesign choice: when "Show prone areas" is ON, the maps draw **past
  emergency reports as organized per-type markers** (no giant filled hotspot
  circles, no hazard polygons). Hazard zones remain resolvable server-side for
  auto-tagging but are no longer rendered on the map layer.
- **Backend** (ProneAreaService::geoJson()): now returns one Point feature
  per past incident (newest first) with props: id, name, barangay, type_slug,
  type_name, description (truncated 140), status, source=reports,
  incident_count=1, report_window_days, created_at (ISO), color.
  eportHotspots() / syncFromReports() untouched (still drive prone_areas
  auto-tagging).
- **Admin map** (livewire/map.blade.php): prone layer renders each report as
  a small L.circleMarker (radius 6, white ring, per-type fill) with a sticky
  tooltip (name, type, status, barangay, description, reported time). Legend
  updated to "dots = past emergency reports".
- **Resident map** (prone_map_screen.dart): removed hotspot polygons +
  CircleLayer; added MarkerLayer of 18px colored dots (white ring + shadow).
  Tapping a dot opens a bottom sheet: type, barangay, status, reported time,
  description. Legend + info card text updated.
- Model (prone_area.dart): added incidentId / status / description /
  createdAt (optional), kept legacy props.
- Tests: ProneAreaTest updated (per-report counts + structure, window test,
  hazard-polygon test -> "returns past reports within bounds"). Backend **73
  passed (356 assertions)**; lutter analyze clean, lutter test **29/29**.
- Verified admin map over tunnel (CDP pronecheck.mjs): prone endpoint 200,
  7 features all Points, no radius_m, first report id 28 (dispatched,
  Medical, 2026-08-07), toggle toggles exactly the 7 markers
  (overlay paths 13 -> 6 -> 13, delta 7). Evidence:
  docs/testing/uat-rehearsal/43-admin-prone-past-reports.png.
- APK rebuilt (51.9 MB, tunnel default https://ecological-infants-fits-queen.trycloudflare.com).
  **Blocker: physical device currently not attached to adb** - install +
  Zones-tab verification pending until it is reconnected.


### 2026-08-11 (00:xx) - Prone zones: 5+ reports within 1 km (same type)

- User rule: when at least 5 reports of the SAME emergency type are within
  1 km, the maps draw a prone-area zone labelled with that type; individual
  report dots stay visible too (per user choice: "1 km zone + keep dots",
  "same type only").
- **Backend** (ProneAreaService): added MIN_REPORTS_TO_ZONE=5,
  ZONE_RADIUS_M=1000, haversineMeters(), and eportZones() (greedy
  per-type clustering within 1 km). geoJson() now appends a Polygon zone
  (32-gon circle, 1 km radius, centroid of the cluster) for every qualifying
  cluster: props name="<Type> prone area", incident_count, radius_m, type
  slug/name, source=reports. Point features unchanged.
- Tests added: 6 Fire reports at one point -> 7 features with a "Fire prone
  area" zone (incident_count 6, radius_m 1000); 4 reports -> no zone.
  Backend **75 passed (370 assertions)**.
- **Admin map**: polygon tooltip now shows "N reports within 1 km"; legend
  gained "zone = 5+ reports in 1 km".
- **Resident map** (prone_map_screen.dart): _zonePolygon PolygonLayer
  (translucent dashed per-type fill + "Fire prone area" label) drawn under
  the report dots; MarkerLayer now uses provider.reports (Point features
  only). Model isZone + zone detail; provider zones/eports getters.
  Legend "zone = 5+ reports in 1 km". lutter analyze clean, lutter test
  **29/29**.
- Verified live over the tunnel (CDP pronecheck.mjs): the 7 live incidents
  include 5 Fire reports within ~1 km (ids 22-26) -> endpoint returns
  8 features (7 points + 1 zone), zone "Fire prone area" count 5 radius 1000,
  toggle toggles all 8 (overlay paths 14 -> 6 -> 14). Evidence:
  docs/testing/uat-rehearsal/44-admin-prone-zones.png.
- Tunnel restarted (old URL died with "Unauthorized: Tunnel not found");
  new URL https://shoes-sheffield-attract-champions.trycloudflare.com
  verified 200. APK rebuilt (52.0 MB, new tunnel default).
- **Blocker: device still not attached to adb** - install + Zones-tab
  verification pending.


### 2026-08-11 - Report window can be hidden (admin web + resident app)

- **Admin web** (livewire/map.blade.php): the legend "Report window" header
  now has a small "minus/plus" collapse button (k-toggle-window) that hides
  or shows the days selector. The chosen window still applies when hidden.
  State persisted in localStorage (k-show-window), default shown.
- **Resident app** (prone_map_screen.dart): the legend card gained a
  "Report window" row with an expand/collapse chevron (_showWindow); when
  collapsed, the days SegmentedButton is not rendered. Current days still
  apply while hidden.
- Verified admin over the tunnel via CDP: windowBtnPresent=true, initial
  visible, click -> hidden, click -> restored, selector still present.
  lutter analyze clean, lutter test **29/29**. APK rebuilt (52.0 MB,
  tunnel default https://shoes-sheffield-attract-champions.trycloudflare.com).
- **Blocker: device still not attached to adb** - on-device verification
  pending.


### 2026-08-11 - Controls arranged at top, no map overlap (admin web + resident app)

- **Admin web** (livewire/map.blade.php + dmin.css): the legend panel no
  longer floats on the right. It is now a full-width top bar
  (	op:14px; left:14px; right:14px; display:flex; flex-wrap:wrap) holding
  four groups side by side: Live badge, **Resident status**, **Prone areas**
  (show toggle + type colors + dots/zone hints), **Report window**
  (collapse button + select). Nothing overlays the map center/bottom.
  Verified via CDP: legend position/top/left/right confirmed, 4 groups,
  headings [\"Resident status\", \"Prone areas\", \"Report window\"], window +
  prone toggles still work.
- **Resident app** (prone_map_screen.dart): the bottom legend card was
  moved to the top, stacked under the info card in one Positioned(top:12)
  column, so nothing overlays the map bottom / attribution. Report window
  collapse still works.
- Also fixed an encoding regression: an earlier PowerShell Set-Content
  double-encoded the em-dash and middle dot in prone_map_screen.dart
  (mojibake â€\"/Â·); reversed via CP1252->UTF-8 so the file holds the
  correct U+2014 / U+00B7.
- lutter analyze clean, lutter test **29/29**. APK rebuilt (52.0 MB,
  tunnel default https://shoes-sheffield-attract-champions.trycloudflare.com).
- **Blocker: device still not attached to adb** - on-device verification
  pending.

### 2026-08-11 - On-device verification of prone map (resident app, live tunnel)

- **Device**: Vivo V2124 attached (3412531255000PD), APK com.reskyo.mobile_app
  installed with API_BASE_URL = current quick tunnel
  (https://cam-deployment-licensing-professionals.trycloudflare.com).
- **Login**: entered resident@reskyo.test / password on the physical device;
  login succeeded -> resident home (\"Good morning, Demo Resident\"), location
  permission granted, GPS captured (6.74446, 125.34462). Bottom nav 5 tabs.
- **Zones tab (prone map)**: tapped Zones (tab 2 of 5). Top bar layout
  confirmed on-device: info card (\"Past reports - live\", \"Emergency reports
  from the last 14 days\", Refresh, Show prone areas switch) + legend card
  (Medical Emergency / Rescue Operation / Fire, past reports,
  zone = 5+ reports in 1 km, Report window) stacked at top, map below, no
  overlap with bottom nav or attribution.
- **Data loaded**: legend lists exactly the live types (Medical, Rescue,
  Fire) -> provider.features non-empty, prone API data rendering on device.
- **Show prone areas switch**: toggled OFF (checked=false) then back ON
  (checked=true) by tapping the switch at the right of the card.
- **Report window**: Hide report window button collapses the days selector
  (7d/14d/30d/60d/All disappear, button flips to \"Show report window\");
  tap again restores. Confirmed both directions on-device.
- Evidence: docs/testing/uat-rehearsal/45-resident-prone-top-bar.png,
  46-resident-prone-map.png, 47-resident-window-collapsed.png.
- Backend still 75 passed; flutter analyze clean; flutter test 29/29.

### 2026-08-11 - Hide/Show Incident Map Legend & Control Panel (admin live map)

- Added a "Hide panel" button (rk-toggle-panel) in the top bar legend of the
  admin GIS Incident Map (livewire/map.blade.php). Clicking it hides the whole
  legend & control panel so only the map is visible.
- Added a floating "+" restore button (rk-show-panel, top-right of the map,
  z-index 1000) that appears when the panel is hidden; clicking it brings the
  panel back. State persisted in localStorage (rk-show-panel, default shown).
- Map layers are NOT touched by the toggle (leaflet overlay path count stays
  14 while hiding/restoring) - only the panel chrome is hidden.
- Styles added in public/css/admin.css (.rk-map-panel-actions,
  .rk-map-icon-btn, .rk-map-fab).
- Verified via CDP over the tunnel: hideBtn present (text "Hide panel"), fab
  present; hide -> legend display:none + fab flex; fab click -> restored;
  localStorage 1 -> 0 on hide -> 1 on restore. Backend up, admin map live.
- Evidence: docs/testing/uat-rehearsal/48-admin-panel-visible.png,
  49-admin-panel-hidden.png.

### 2026-08-11 - Self-healing tunnel/backend stack + auto re-deploy

- Root cause of repeated "Failed host lookup"/timeouts found: the tunnel was
  up but the backend hung (port 8000 held by a stale `php -S` that accepted
  TCP but never responded). `artisan serve` children also died when launched
  hidden without output redirection.
- reskyo-tunnel-watchdog.ps1 now (a) probes the backend with a real HTTP GET
  (4s timeout) instead of a TCP connect; (b) kills whatever holds port 8000
  before restarting `php artisan serve`; (c) starts artisan serve + queue:work
  with -RedirectStandardOutput/-RedirectStandardError; (d) ensures exactly one
  cloudflared and restarts it on Unauthorized/Tunnel-not-found or zero
  registrations; (e) writes the live URL to %%TEMP%%\reskyo-current-url.txt.
- reskyo-app-autodeploy.ps1 (still PID 13572) polls the URL every 15s and, on
  change, robocopies lib, rebuilds the release APK with the new
  --dart-define=API_BASE_URL, adb install -r, force-stops + relaunches.
- Added auto-start: Startup\reskyo-stack.vbs launches both watchers (hidden)
  at logon. schtasks /Create was Access denied (no elevation), so Startup
  folder was used instead.
- This session: tunnel rotated declaration-lending ->
  avenue-though-particles-schema.trycloudflare.com. Autodeploy rebuilt and
  reinstalled; app relaunched with session preserved (Good afternoon, Demo
  Resident), GPS captured, Submit report visible, no reconnect/host-lookup
  errors. Backend 200 over the tunnel. Exactly one watchdog + one cloudflared.

### 2026-08-11 - App crash fix (secure-storage keystore key mismatch)

- Reported symptom: app crashes when reopened after background/screen-off.
- Root cause: an auto-reinstall invalidates the Android keystore key behind
  flutter_secure_storage ("Key mismatch detected during cipher
  initialization" seen in logcat). The old code called _storage.read/write
  unguarded (secure_storage.dart readToken/readUser/readApiBaseUrl and
  session.restore), so the PlatformException became an unhandled exception in
  main()/restore() on the next cold start -> the app died at launch after a
  reinstall, which matches "crashes when reopening after background".
- Fix: SecureStorage now routes every read/write/delete through try/catch
  helpers (_read/_write/_delete) that degrade to null / no-op on platform
  errors, so a dead keystore can never crash startup or session restore.
- Verified: flutter analyze clean, flutter test 29/29, rebuilt APK
  (avenue-though-particles-schema.trycloudflare.com), adb install -r + cold
  start OK, graceful degradation to onboarding + login (no crash), 5-tab
  navigation OK, 3-min screen-off + reopen OK, logcat has no FATAL/flutter
  errors. Backend login verified over the tunnel (200, token issued).
- Note: on-device login typing via adb is flaky on the Vivo (keyboard shifts
  the layout; uiautomator reads Flutter fields as NAF/empty) - the email is
  entered as resident + keyevent 77 (@) + reskyo.test. Not an app bug.

### 2026-08-12 - Watchdog self-heal root-caused: ps1 encoding + serve spawn

- Symptom: backend kept dying (port-8000 listener gone ~14:32) and the
  watchdog (alive, looping every 20 s) never restarted it; tunnel 502/Host
  Error recurred while the manual `artisan serve` held 8000 healthy.
- Root cause 1: reskyo-tunnel-watchdog.ps1 was saved WITHOUT a UTF-8 BOM.
  Windows PowerShell 5.1 reads no-BOM .ps1 files as ANSI (cp1252), so the
  `문서` bytes in `$backendDir` became mojibake (`��,�,o`) and Test-Path
  returned False. Win32_Process.Create then failed with rc=8 (bad
  CurrentDirectory) on every serve/queue spawn - backend never restarted.
  Fixed by re-saving the script with a UTF-8 BOM (EF BB BF).
- Root cause 2 (after BOM fix): launching serve via
  `cmd.exe /c ... artisan serve > log 2> log` (WMI Create) starts the process
  (rc=0) but artisan serve's child `php -S` dies silently - invalid stdio in
  the detached context. Reusing the same redirect file path also made the
  process exit silently. Fixed by launching via
  Start-Process -RedirectStandardOutput/-RedirectStandardError with UNIQUE
  timestamped redirect files per attempt (this is what served 14:26-14:32).
- Also added: Start-Backend now kills any stale `artisan serve` supervisor
  (not just the port-8000 listener) before relaunch; every loop iteration
  appends a timestamped decision line to %%TEMP%%\reskyo-watchdog-status.log.
- Same BOM bug found + fixed in reskyo-app-autodeploy.ps1 line 7 (`$srcLib`
  mojibake -> robocopy silently failed and deploys used a stale lib). Restarted
  the watcher so it loads the corrected script.
- Verified self-heal: killed the live port-8000 listener -> watchdog detected
  "backend down" -> launched serve via Start-Process -> backend 200 within
  ~15 s. Public tunnel /login returned HTTP 200. Cloudflared dials [::1]:8000
  first and falls back to 127.0.0.1 (log shows occasional "dial tcp
  [::1]:8000 ... refused" errors even when healthy - cosmetic, does not break
  proxying). Exactly one watchdog (PID 21216) + one autodeploy (PID 15016) +
  one cloudflared (PID 28040), URL
  https://nearly-determined-bargain-going.trycloudflare.com unchanged
  (no re-rotation needed, installed APK still matches).
