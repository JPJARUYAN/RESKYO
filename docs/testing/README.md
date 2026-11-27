# RESKYO — Phase 9: Testing

> Status index for the Phase 9 checklist. Automated suites are verified green;
> the field-test artifacts below are ready-to-execute templates. Results from
> UAT, GPS accuracy, and notification delivery become Chapters IV/V of the
> thesis document.

---

## 1. Checklist status

| # | Requirement | Artifact | Status |
|---|---|---|---|
| 1 | Unit tests: `ResponderMatchingService` (geofence + Haversine ranking), status transitions, idempotency keys | `reskyo-backend/tests/Unit/` (ResponderMatchingServiceTest, DistanceCalculatorTest, DispatchTransitionTest) + idempotency cases in `tests/Feature/IncidentApiTest.php`, `tests/Feature/MobileLookupEndpointsTest.php` | ✅ 64 backend tests / 256 assertions pass |
| 2 | Feature tests: auth, incident submission, dispatch accept/decline | `reskyo-backend/tests/Feature/` (AuthApiTest, IncidentApiTest, IncidentValidationTest, DispatchApiTest, AdminAuthTest, AdminIncidentWorkflowTest, MobileLookupEndpointsTest) | ✅ Passing |
| 3 | Flutter widget tests: report form, dispatch accept/decline, offline queue (offline → local save → reconnect → flush) | `reskyo_mobile_app/test/widgets/report_form_test.dart`, `test/widgets/dispatch_detail_test.dart`, `test/widgets/track_screen_test.dart`, `test/services/offline_queue_test.dart`, `test/services/offline_sync_service_test.dart` | ✅ 26 mobile tests pass |
| 4 | Integration: resident submits (incl. offline retry) → admin verifies → geofence/Haversine match → SMS + push → accept → resident tracking | `reskyo-backend/tests/Feature/IntegrationFlowTest.php` (full lifecycle on one thread) | ✅ Passing |
| 5 | UAT with CDRRMO personnel + volunteer testers, documented (Chapters IV/V) | `docs/testing/uat-test-script.md` | 🔄 Script rehearsed on-device 2026-08-06 (see §7); **panel sessions required** |
| 6 | GPS accuracy across Digos City vs. Limitations §1.4.2 | `docs/testing/field-test-logs.md` §2 | 📋 Template ready — **field execution required** |
| 7 | Notification delivery timing (SMS + push, Phase 7 step 3) | `docs/testing/field-test-logs.md` §3 | 📋 Template ready — **field execution required** |

---

## 2. How to run the automated suites

```powershell
# Backend (Laravel)
cd reskyo-backend
php artisan test

# Mobile (Flutter)
cd reskyo_mobile_app
flutter test
flutter analyze
```

---

## 3. Execution record

| Session date | Activity | Log file / results | Executed by |
|---|---|---|---|
| 2026-08-06 | Rehearsal A (lab desk, 1 device): resident online + offline report, admin verify/dispatch, responder lifecycle, resident resolved view, FCM alert delivery | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/08`–`14` | Developer (adb) |
| 2026-08-07 | Dark-mode audit of remaining 5 screens + resident profile (on-device, evidence `23`–`30`); admin Live Map constrained to Digos City bounds (evidence `31`); `php artisan test` 64/64, `flutter analyze` + `flutter test` 29/29 | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/23`–`31` | Developer (adb + headless Chrome) |
| 2026-08-09 | Web admin 10-tab UI/UX consistency (unified design system in `admin.css`, missing classes added, double-toolbar removed, reports chart heights fixed); Livewire v4 pagination override added (`resources/views/vendor/livewire/tailwind.blade.php`) — `/incidents` + `/notifications` now render styled `.rk-page` pager, click-through verified; backend IP now `192.168.68.118:8000` | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/32`–`33` | Developer (headless Chrome + CDP) |
| 2026-08-09 (pm) | Prone-area zones on the admin Live Map + incident zone tagging: `prone_areas` table, ray-casting point-in-polygon, 5 seeded Digos zones, auto-tag on incident create, `/map/prone-geojson`, map polygons + legend, Incidents "Prone zone" column; suite now 69 tests / 273 assertions | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/35`–`36` | Developer (headless Chrome + CDP) |
| 2026-08-09 (evening) | Report-driven prone zones (live + accurate to recent reports): `ProneAreaService::reportHotspots()` clustering, `/map/prone-geojson?days=N` returns recorded `hazard` polygons + live `reports` circles, map "Report window" selector (7/14/30/60/all), `prone-areas:sync` command + `dailyAt('00:10')` schedule, geometry-based hazard counts, `source` column (`1062_...`); suite now 72 tests / 309 assertions | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/37-admin-map-live-hotspots.png` | Developer (headless Chrome + CDP) |
| 2026-08-09 (night) | Mobile **Zones** tab: resident prone-areas map (flutter_map 8.3.1) with hazard dashed polygons + live report hotspots, report-window selector, legend + retry empty state; shared `ProneAreaService::geoJson()` feeds both `/map/prone-geojson` and new `GET /api/prone-areas` (Sanctum); seeder refined to 7 realistic barangay polygons; stale `php artisan serve` restarted (all `/api/*` were 302→`/login`); live API verified with resident token (7 hazard + 4 reports); backend 73 tests / 326 assertions; mobile `flutter analyze` clean + `flutter test` 29/29; release APK built with `--dart-define=API_BASE_URL=http://192.168.68.118:8000` (ASCII-path + R8 `androidx.window` fixes) | `docs/testing/field-test-logs.md` §5 | Developer (API + Flutter toolchain) |
| 2026-08-10 | Any-network access: Cloudflare quick tunnel exposes the backend publicly (verified `/up`, `/login`, resident login through tunnel); API base URL is now runtime-configurable — "Server address" editor on the login screen + resident/responder profiles (`ApiConfig` mutable, persisted via `flutter_secure_storage`, `ApiClient.updateBaseUrl`, timeouts bumped); machine Wi-Fi IP changed `192.168.68.118`→`10.10.10.20` (tunnel removes LAN dependency); APK rebuilt with tunnel default + installed; mobile `flutter analyze` clean + `flutter test` 29/29. Operational model chosen: **free quick tunnel** (no domain) run via `reskyo-tunnel.bat` + Task Scheduler task `reskyo-tunnel` with auto-restart loop; the quick-tunnel URL changes per restart, so the phone is re-pointed via the in-app Server address editor (named tunnel via eu.org/paid domain documented as the permanent upgrade) | `docs/testing/field-test-logs.md` §5 | Developer (tunnel + Flutter toolchain) |
| 2026-08-10 (pm) | Admin Live Map: prone-areas **show/hide toggle** ("Show prone areas" checkbox in the map legend) toggles the hazard polygon + report hotspot layers and skips the `/map/prone-geojson` refresh while hidden; verified live via headless Chrome + CDP (overlay paths 17→6→17 across hide/show). Also fixed **admin login through the HTTPS tunnel** ("Form is not secure" — Laravel emitted `http://` form actions because no trusted proxies were configured; added `$middleware->trustProxies(at: '*')` in `bootstrap/app.php`; login→map flow now verified end-to-end via the tunnel) | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/38-admin-map-prone-on/off.png` | Developer (headless Chrome + CDP) |
| 2026-08-10 (evening) | Mobile: **full-size incident photo viewer** — photos in resident + responder incident details are now tappable ("View full photo" chip) and open a fullscreen pinch-zoomable viewer (`lib/ui/widgets/fullscreen_photo.dart`, `InteractiveViewer` 1×–5×); `flutter analyze` clean + `flutter test` 29/29; APK rebuilt + installed on phone. Admin web: incident detail photo is now clickable and opens a full-size lightbox (Escape/×/backdrop to close), verified live via CDP (`40-admin-incident-photo-lightbox.png`) | `docs/testing/field-test-logs.md` §5; screenshots `docs/testing/uat-rehearsal/40-admin-incident-photo-lightbox.png` | Developer (Flutter toolchain + headless Chrome) |

---

## 4. Close-out

- [ ] All automated suites green (backend + mobile)
- [ ] UAT ≥ 3 CDRRMO personnel + ≥ 2 volunteer testers completed
- [ ] GPS accuracy logged at ≥ 5 Digos locations
- [ ] Notification delivery timed on ≥ 2 networks
- [ ] Findings rolled into Chapter IV/V
