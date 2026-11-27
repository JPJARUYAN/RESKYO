# RESKYO

**GPS-Based Emergency Incident Reporting and Volunteer Responder Dispatch System with SMS Notification for Digos City**

RESKYO digitizes emergency reporting and volunteer dispatch for the City Disaster Risk Reduction and Management Office (CDRRMO) of Digos City. Residents report incidents from an Android app with a photo and automatic GPS coordinates; CDRRMO personnel verify the report on a web dashboard; nearby volunteer responders are ranked by distance and barangay geofence, then notified through push and SMS.

| | |
|---|---|
| **Authors** | John Clive C. Rodulfo, Huzaifah C. Sam, Jose Philip Jaruyan |
| **Adviser** | Joane May B. Delima, MIT |
| **Locale** | Digos City, Davao del Sur, Philippines |

---

## Features

**Resident mobile app**
- Emergency report with photo, incident type, description, and automatic GPS
- Offline queue (SQLite) with automatic sync and UUID idempotency
- SMS fallback when mobile data is unavailable
- Report tracking from pending verification to resolution
- In-app alerts and push notifications

**CDRRMO dashboard**
- Live incident queue with audible and visual alerts until acknowledged
- Verification, status management, and full audit trail
- Ranked responder candidates (Haversine distance + barangay geofence)
- Selected or mass dispatch, with human-in-the-loop confirmation
- Live map: incidents, responders, vehicle groups, hazard zones, movement trails
- Duplicate detection and merge, partner-agency support requests
- Responder, vehicle, user, and agency management; PDF reports

**Responder app**
- Accept or decline assignments (volunteers) or auto-accept (CDRRMO responders)
- Server-enforced status transitions: accepted → en route → arrived → ongoing → completed
- GPS position sharing, route preview, Google Maps handoff, narrative reports

**Reliability and security**
- Role-based access control, active-account and approved-responder checks
- Rate-limited authentication, token revocation, UUID idempotency
- Digos City bounding-box validation on every reported coordinate
- Transactional verify-and-dispatch, SMS retry with dead-letter queue
- Advisory AI assessment with a local fallback — never blocks a report

---

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2, Laravel 12, Laravel Sanctum |
| Dashboard | Blade, Livewire 4, Tailwind CSS 4, JavaScript, Vite |
| Database | MariaDB 10.4 (MySQL-compatible; MySQL 8 also supported) |
| GIS | Leaflet.js, OpenStreetMap, MySQL/MariaDB spatial types, Haversine |
| Mobile | Flutter 3.9+, Dart, Provider, Dio, sqflite, geolocator, flutter_map |
| Push | Firebase Cloud Messaging (kreait/laravel-firebase) |
| SMS | Twilio or sms-gate.app Android gateway, inbound webhook |
| AI | OpenAI-compatible endpoint, heuristic fallback |
| Reports | barryvdh/laravel-dompdf |

---

## Repository structure

```
.
├── reskyo-backend/     Laravel API and Livewire dashboard
├── reskyo_mobile_app/  Flutter Android app (residents + responders)
├── docs/               Manuscript sections, gap register, tests, UI/UX assets
└── start-tunnel.ps1    Dev helper: expose the local server with cloudflared
```

---

## Requirements

- PHP 8.2 with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`
- Composer 2.x
- MariaDB 10.4+ or MySQL 8
- Node.js 20+ and npm
- Flutter 3.9+ with the Android SDK
- Android device or emulator (Android 10 or higher)

---

## Getting started

### 1. Backend and dashboard

```bash
cd reskyo-backend

composer install
cp .env.example .env
php artisan key:generate
```

Create the database, then configure `.env`:

```sql
CREATE DATABASE reskyo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reskyo
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build

php artisan serve            # http://127.0.0.1:8000
php artisan queue:work       # notifications, SMS retries, AI assessment
php artisan schedule:work    # scheduled SMS retry sweep
```

### 2. Mobile app

```bash
cd reskyo_mobile_app
flutter pub get

# Android emulator (10.0.2.2 maps to the host machine)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000

# Physical device on the same LAN
flutter run --dart-define=API_BASE_URL=http://<your-lan-ip>:8000

# Release build
flutter build apk --release --dart-define=API_BASE_URL=https://<your-host>
```

The app also exposes an in-app server-address editor, so the API URL can be changed without rebuilding.

### 3. Demo accounts

Seeded by `DatabaseSeeder`; all use the password `password`.

| Role | Email |
|---|---|
| CDRRMO personnel | `admin@reskyo.test` |
| Resident | `resident@reskyo.test` |
| Volunteer responder | `responder@reskyo.test` |

---

## Configuration

All optional integrations degrade gracefully; the core workflow runs without them.

| Key | Purpose |
|---|---|
| `FIREBASE_CREDENTIALS` | Absolute path to the Firebase service-account JSON |
| `SMS_GATEWAY_*` | sms-gate.app cloud credentials for the Android SMS gateway |
| `SMS_INBOUND_TOKEN` | Shared secret for the inbound SMS webhook |
| `TWILIO_*` | Alternative SMS provider; used when fully configured |
| `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`, `AI_ENDPOINT` | Advisory incident assessment |

`.env` is excluded from version control. Never commit real credentials; the service-account JSON and gateway passwords stay outside the repository.

---

## Testing

```bash
cd reskyo-backend
php artisan test
```

The backend suite expects a separate test database configured in `phpunit.xml`
(`reskyo_test` on `127.0.0.1:3307`). Adjust it to match your environment.

```bash
cd reskyo_mobile_app
flutter test
flutter analyze
```

Status at the time of writing: **164 backend tests (719 assertions)**, **42 mobile tests**, and **no `flutter analyze` issues**.

---

## Documentation

| File | Contents |
|---|---|
| `docs/RESULTS-AND-PROJECT-TECHNOLOGY.md` | Project Technology and Results and Discussions (source) |
| `docs/RESKYO_Project_Technology_and_Results.docx` | Same sections, formatted for submission |
| `docs/GAP-AND-CHANGES-FULL.md` | Implementation status and gap register |
| `docs/testing/` | Test scripts, UAT evidence, screenshots |
| `docs/ui-ux/` | Style guide, mockups, brand assets |

---

## Known limitations

- GPS tracking is active while the responder uses the dispatch screen; continuous background tracking is not implemented.
- Navigation hands off to Google Maps instead of in-app turn-by-turn guidance.
- SMS is sent for verified, dispatched, and resolved events; not every status change.
- The AI assessment is advisory only; CDRRMO personnel always verify and dispatch.
- Live SMS, push, and AI features require external credentials; otherwise the system records the failure or uses the local fallback.

---

## Saving and publishing changes

GitHub is not updated automatically. After editing code or documentation:

```powershell
.\publish.ps1 "feat: describe the change"
```

The script stages everything, commits, pushes, and refuses to run if `.env`
is staged. Without the script, use the manual equivalent:

```bash
git add -A
git commit -m "describe the change"
git push
```

Database rows (incidents, users, dispatches) are not versioned. To share sample
data, use `php artisan db:seed` rather than copying the database.

---

## License

Academic capstone project. Please contact the authors before reusing the code or data.
