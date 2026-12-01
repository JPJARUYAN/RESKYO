# RESKYO — Project Technology and Results and Discussions

> Prepared from the actual `reskyo-backend` and `reskyo_mobile_app` implementations, following the section structure of the SHIELD manuscript sample. Section numbers may be adjusted to match the final table of contents. Figures are placeholders for screenshots taken from the working system.

---

## 2.8 Project Technology

The RESKYO platform was implemented as a client–server system composed of an Android mobile application, a web-based dashboard, a Laravel application server, and a centralized MariaDB database. The technologies were selected based on availability, low deployment cost, geospatial capability, and compatibility with the existing information and communications technology environment of the City Disaster Risk Reduction and Management Office (CDRRMO) of Digos City. The mobile application handles field reporting and responder actions, while the web dashboard handles verification, dispatch, monitoring, and records management.

### 2.8.1 Database Service (MariaDB 10.4)

RESKYO uses MariaDB 10.4 as its centralized relational database. MariaDB is a free, open-source, MySQL-compatible engine, so the application, its migrations, and its queries also run on MySQL 8 without modification. The schema is managed through Laravel migrations and seeders, which allow the database to be rebuilt consistently across development, testing, and deployment environments. The database stores user accounts and role profiles, emergency incidents, incident photographs, responder assignments, responder location history, notification records, partner agencies, agency support requests, vehicles, narrative reports, and incident audit trails.

MariaDB was selected because it supports foreign-key constraints, transactions, indexing, and native spatial data types. The `emergency_incidents` table maintains a spatial `POINT` column derived from the incident latitude and longitude, while barangay boundaries are stored as polygons. These spatial fields allow the system to perform point-in-polygon checks through `ST_Contains` and to support the geofencing requirement of the dispatch module. The spatial columns use the default Cartesian reference system, so point-in-polygon tests are planar; this is sufficient for the city-scale extent of Digos City. In development, MariaDB was provided through XAMPP; in production, the same schema can be hosted on any PHP 8.2-compatible MariaDB 10.4+ or MySQL 8 server.

Data access is performed through Laravel's Eloquent ORM and query builder, which use parameterized queries to reduce the risk of SQL injection. Database transactions are used for operations that must remain atomic, such as verifying an incident and creating its dispatch records in one step.

### 2.8.2 Programming Language and Backend Framework (PHP 8.2 and Laravel 12)

The server side of RESKYO was developed in PHP 8.2 using the Laravel 12 framework. Laravel provided the routing, middleware, authentication, validation, authorization policies, queues, scheduled tasks, event listeners, and database migration tools required by the system. The framework's model–view–controller structure kept the incident, dispatch, notification, and reporting logic organized into separate modules that can be maintained independently.

Laravel Sanctum was used to issue and validate API tokens for the Android application, while the web dashboard used session-based authentication with role restrictions. Authorization policies ensure that residents, volunteer responders, CDRRMO responders, and CDRRMO personnel can only access the functions and records assigned to their role. The backend also implements request validation, rate limiting, account-status checks, responder approval checks, UUID-based idempotency, and database transactions for critical workflows.

The application server exposes REST endpoints for mobile authentication, incident submission and tracking, dispatch updates, responder availability and location, narrative reports, notifications, and lookup data. It also renders the web dashboard through Laravel Blade and Livewire components. This single Laravel application therefore acts as the API server, the dashboard server, the notification dispatcher, and the central business-logic layer of RESKYO.

### 2.8.3 Web Front-End Technology (Blade, Livewire 4, Tailwind CSS 4, JavaScript, and Vite)

The CDRRMO dashboard was built with Laravel Blade templates, Livewire 4, Tailwind CSS 4, and JavaScript. Blade provides the server-rendered page structure, while Livewire provides reactive components for the dashboard, incident list, incident detail, dispatch board, monitoring page, user management, responder management, vehicle management, agency management, and notification log without requiring a separate single-page application framework.

Tailwind CSS was used for the responsive layout, status badges, cards, tables, forms, and dashboard controls. JavaScript supports the live map, the unacknowledged-incident alert, browser audio, and periodic refresh behavior. Vite was used to bundle the front-end assets during development and production builds. The dashboard is designed for desktop and laptop use in the CDRRMO operations area, but its responsive layout also allows it to be opened on tablets and smaller screens.

The interface follows a role-based navigation structure. CDRRMO personnel see the dashboard, incidents, live map, dispatch board, monitoring, reports, responders, users, vehicles, agencies, and notification log. Colour-coded status badges and source badges distinguish pending, verified, dispatched, ongoing, resolved, and duplicate incidents, as well as reports submitted through the mobile app, the responder app, SMS, or admin entry.

### 2.8.4 Mobile Application Technology (Flutter and Dart)

The RESKYO mobile application was developed with Flutter and Dart, producing a single Android codebase for residents, volunteer responders, and CDRRMO responders. Flutter was selected because it provides a consistent Material-based interface, reliable device integration, and a fast build-and-test cycle for a small development team.

The application uses Provider for state management and Dio for HTTP communication with the Laravel API. Device capabilities are accessed through Geolocator for GPS, ImagePicker for camera and gallery capture, Firebase Messaging for push notifications, and UrlLauncher for opening navigation in Google Maps. Local persistence uses SQLite through `sqflite`, which allows reports to be stored on the device when the network is unavailable. Connectivity is monitored with `connectivity_plus`, and the queued reports are automatically synchronized when the connection returns. `flutter_secure_storage` protects authentication tokens, while `uuid` generates the client reference used for idempotent submission.

The mobile interface is divided into resident and responder shells. Residents can register, log in, submit reports, track report status, view alerts, view hazard maps, and manage their profile. Volunteer and CDRRMO responders can view assignments, accept or acknowledge dispatches, update response status, open directions, submit narrative reports, share their location, manage availability, and submit emergency reports. The application also supports offline report capture, an SMS fallback composer, and an in-app server-address editor for deployment testing.

### 2.8.5 GIS and Mapping Technology (Leaflet.js, OpenStreetMap, flutter_map, and MariaDB Spatial)

RESKYO uses Leaflet.js and OpenStreetMap tiles on the web dashboard, and `flutter_map` with `latlong2` on the mobile application. These open-source mapping technologies provide an interactive map without requiring a paid map provider. Incident reports, responder positions, vehicle groups, and hazard zones are delivered to the map as GeoJSON features.

The system implements two complementary location-matching methods. The Haversine formula computes the great-circle distance between an incident and each responder, while geofencing checks whether a responder's GPS position falls inside the incident's barangay polygon. The backend combines a bounding-box pre-filter, exact Haversine distance, ray-casting logic, and MariaDB `ST_Contains` queries to find nearby responders. A road-network layer built from OpenStreetMap data then computes A* routes, so candidates can be ranked by estimated travel time instead of straight-line distance, with a Haversine estimate as the fallback when a coordinate cannot be snapped to a road. Incident coordinates are also validated against the Digos City bounding box, preventing reports outside the service area from entering the system.

The map displays incidents with status and source information, responder markers with availability colours, vehicle-group markers, and recent responder trails. Responders assigned to the same vehicle are rendered as one marker, while unassigned responders within 150 metres of one another are grouped. The live map refreshes periodically and includes a recent movement trail drawn as a dashed polyline.

### 2.8.6 Notification and SMS Technology (Firebase Cloud Messaging, Twilio, and sms-gate.app)

RESKYO uses Firebase Cloud Messaging (FCM) through the `kreait/laravel-firebase` package for in-app push notifications. Dispatch alerts, status updates, and administrative messages are recorded in the `notifications` table before delivery, allowing the dashboard to show whether a message was queued, sent, or failed. Device tokens are registered by the mobile application after login.

SMS is handled by `NotificationService`, which supports two providers. Twilio is used when a SID, token, and sender number are fully configured. When Twilio is unavailable, the system can use the sms-gate.app Android gateway, in which an Android phone with a SIM card acts as the SMS modem. The provider order, message identifier, delivery state, and failure reason are stored in the notification metadata for auditing.

The SMS channel supports outbound dispatch alerts, agency support requests, and reporter updates for verified, dispatched, and resolved incidents. Failed SMS deliveries are retried with a back-off schedule and are eventually dead-lettered for manual follow-up. The system also exposes a token-protected inbound SMS webhook. Incoming messages are parsed into structured reports, normalized into pending-verification incidents with `source = sms`, and plotted on the dashboard map. The mobile application can also hand an offline report to the phone's SMS composer using the same structured payload, allowing a resident or responder to report through the cellular network when mobile data is unavailable.

### 2.8.7 AI-Assisted Initial Assessment (OpenAI-Compatible API with Local Fallback)

The AI Initial Assessment module is implemented as an advisory service rather than an automatic decision-maker. When a report is submitted, the `AssessIncident` queued job calls `AiAssessmentService`, which produces a preliminary category, urgency level, extracted location, summary, and confidence score. The result is stored on the incident and displayed on the dashboard with an explicit "AI suggestion — not verified" label. The CDRRMO still performs the actual verification and dispatch decision.

When an OpenAI-compatible endpoint and API key are configured, the service sends the incident type, description, GPS coordinates, barangay, and photograph to a vision-capable model and requests a JSON response. When no key is configured, or when the external provider fails, the service falls back to a deterministic local model based on incident-type keywords, urgency terms, and place-name extraction. This design ensures that report submission is never blocked by an AI outage and that the assessment remains explainable during the defense demonstration.

### 2.8.8 Responder Response Guidance (Rule-Based Checklist with AI Scene Notes)

The responder side of the mobile application includes a response-guidance card on the dispatch screen. The function is implemented in `ResponseGuidanceService` and deliberately separates two layers. The equipment checklist and the safety reminders are rule based on the reported incident type: fire, medical emergency, vehicular accident, rescue operation, and a general fallback each have their own kit, and every kit is merged with the items all responders carry (radio and charged phone, responder ID, gloves). A critical report adds a request-for-backup reminder at the top of the safety list. The AI assessment writes a short scene note into `ai_responder_notes` for the responding team; when an external provider is configured the note comes from the model, otherwise the local assessment produces a rule-based note from the classified type, urgency, and extracted location.

The guidance is attached to each assignment in `GET /api/dispatches`, so the responder receives it together with the dispatch and it remains in the application after the list has loaded even if the connection drops. The card is labelled as advisory and ends with the sentence "Advisory only — the responder decides what to bring." The checklist is therefore a memory aid rather than an instruction, and the duty officer still controls dispatch.

---

## 2.9 Software Tools in Application Development

### 2.9.1 Visual Studio Code

Visual Studio Code was the primary source-code editor used by the researchers. It supported PHP, Blade, JavaScript, CSS, Dart, YAML, and Markdown through extensions, and it was used to edit the Laravel application, the Livewire components, the Blade views, the Flutter screens, the service classes, and the project documentation.

### 2.9.2 Android Studio and Flutter SDK

Android Studio and the Flutter SDK were used to build, run, and debug the mobile application. The Android emulator was used for interface testing and API integration, while physical Android devices were used to test camera capture, GPS acquisition, notification permissions, SMS handoff, and location updates. Flutter's hot-reload feature shortened the interface iteration cycle.

### 2.9.3 XAMPP (Apache, PHP, and MariaDB)

XAMPP provided the local development stack for the Laravel application. Apache served the web dashboard and API during development, PHP 8.2 executed the Laravel application, and the bundled MariaDB 10.4 server stored the system database. XAMPP also provided phpMyAdmin for inspecting tables, relationships, migrations, and test data.

### 2.9.4 Composer, Laravel Artisan, and NPM/Vite

Composer was used to install and manage PHP dependencies, including Laravel, Livewire, Sanctum, DomPDF, Firebase, and Twilio. Laravel Artisan was used for migrations, seeders, queue processing, scheduled tasks, route inspection, cache management, and automated testing. NPM and Vite were used to install front-end packages and build the dashboard's CSS and JavaScript assets.

### 2.9.5 phpMyAdmin and MySQL Workbench

phpMyAdmin, which is bundled with XAMPP, was the primary database tool used by the researchers. MySQL Workbench was also used, connecting to the MariaDB server through the MySQL protocol, to inspect the schema, verify relationships, review spatial columns, check migration results, and confirm that incident, dispatch, responder-location, and notification records were stored correctly. These tools were particularly useful when validating the `POINT` geometry, barangay polygons, and foreign-key constraints.

### 2.9.6 Postman

Postman was used to test the REST API independently of the mobile application. Authentication, incident submission, incident retrieval, dispatch updates, responder location updates, narrative reports, and notification endpoints were exercised with different user roles and invalid inputs. This allowed the researchers to confirm that authorization policies and validation rules worked before integrating them into the Flutter screens.

### 2.9.7 Firebase Console, Twilio Console, and sms-gate.app

The Firebase Console was used to configure the Android application, register the project, and manage cloud-messaging credentials. The Twilio Console was used to verify the SMS sender and account credentials when Twilio was selected as the provider. The sms-gate.app dashboard was used to pair the Android gateway device and confirm that messages were accepted by the local SMS gateway.

### 2.9.8 PHPUnit, Flutter Test, and Flutter Analyze

PHPUnit was used for backend feature and unit tests covering authentication, incident submission, validation, authorization, dispatch, duplicate detection, SMS handling, AI assessment, vehicle grouping, live tracking, and hardening behavior. Flutter Test was used for widget and service tests covering report submission, offline queueing, authentication, incident tracking, dispatch details, and navigation. Flutter Analyze was used for static analysis of the mobile codebase.

---

# 3. RESULTS AND DISCUSSIONS

This chapter presents the implementation plan, the results of the implemented RESKYO system, and the discussion of how each specific objective was achieved. The system was implemented as two integrated client applications—an Android mobile application for residents and responders, and a Laravel/Livewire web dashboard for CDRRMO personnel—sharing a single MariaDB database and notification service. Functional, integration, and regression testing were performed on both components, and the results were used to refine the interface, the dispatch rules, and the security controls.

## 3.1 Implementation Plan

The researchers conducted the following activities to guide the CDRRMO and the end users in implementing RESKYO.

**Table 4. Implementation Plan**

| Strategy | Activities | Persons Involved | Duration |
|---|---|---|---|
| Information Dissemination and Requirements Review | Present the system scope, user roles, reporting workflow, dispatch workflow, and data-privacy rules; confirm the Digos City coverage and the CDRRMO's verification process. | Researchers, CDRRMO personnel | 2 hours |
| Server and Database Setup | Install PHP 8.2, Laravel, MariaDB, and the required extensions; configure the environment file, storage, queue, scheduler, and SMS/FCM credentials; run migrations and seeders. | Researchers, CDRRMO IT personnel | 1 day |
| Mobile Application Installation and Account Provisioning | Build and install the Android APK; configure the API base URL and SMS gateway number; create resident and responder accounts; approve volunteer responder profiles; register test devices for push notifications. | Researchers, residents, volunteer responders | 3 hours |
| Dashboard and Dispatch Training | Demonstrate incident verification, ranked responder selection, dispatch-all, incident monitoring, map layers, duplicate review, agency support, and report generation. | Researchers, CDRRMO personnel | 3 hours |
| Field and End-to-End Testing | Conduct report-to-dispatch drills with GPS, photo capture, offline queueing, SMS fallback, push notification, responder status updates, and dashboard monitoring; record and fix issues found. | Researchers, CDRRMO personnel, volunteer responders | 1 day |
| Turnover and Acceptance | Turn over the source code, database, credentials, and user manual; conduct a final acceptance walkthrough and collect feedback for future improvements. | Researchers, CDRRMO personnel | 2 hours |

The plan follows the actual deployment sequence of the system: the server and database are prepared first, the mobile application and accounts are configured next, and the users are trained before the end-to-end drills. The duration estimates assume that the server, network, and SMS/FCM credentials are available on the training day.

## 3.2 Implementation Result

The implemented RESKYO system provides a complete reporting-to-dispatch workflow. A resident submits an emergency report with a photograph, incident type, description, and automatically captured GPS coordinates. The report appears on the CDRRMO dashboard as a pending-verification incident. Authorized personnel review the report, confirm its location and details, and select nearby volunteer responders from a ranked list. The selected responders receive in-app and SMS alerts, accept or decline the assignment, update their response status, and share their location while en route. The CDRRMO monitors the incident and responder movement on the live map, and the resident sees each status change through the mobile application.

The following discussions show how each specific objective of the study was achieved.

### 3.2.1 To Develop an Android Mobile Application That Enables Residents of Digos City to Report Emergencies by Taking a Picture of the Incident with Automatic GPS Location Capture and Incident Details for Submission to the CDRRMO

The mobile application was implemented with separate resident and responder experiences on a shared Flutter codebase. A resident registers with a name, email address, phone number, and password. The phone number is required because it is the destination for SMS updates, and the account is stored with an active-status flag. Volunteer responders register into a pending state and are shown a pending-approval screen until a CDRRMO administrator approves their profile. This prevents unapproved volunteers from receiving or acting on dispatch requests.

The emergency reporting form accepts the incident type, a description, and a photograph taken with the device camera or selected from the gallery. The GPS location is captured automatically through the device's location service, and the nearest barangay is resolved from the recorded boundary polygons. Before submission, the application checks that the coordinates fall inside the Digos City bounding box. Reports outside the service area are rejected by the server, ensuring that the dashboard only receives incidents within the city.

The application is offline-tolerant. When the device has no mobile data, the report is saved in a local SQLite queue and the resident is informed that it will be sent when connectivity returns. A connectivity listener automatically flushes the queue, and each queued report carries a client-generated UUID that is sent as an idempotency key. If the report is retried after a timeout, the server returns the existing incident instead of creating a duplicate. The application also offers an SMS fallback: the same report payload can be handed to the phone's SMS composer and sent to the configured CDRRMO gateway number when the internet is unavailable. The SMS payload includes the incident type, latitude, longitude, client reference, and description, and the inbound webhook converts it into a normal pending-verification incident.

Residents can view their submitted reports and track each status change. The application also shows in-app alerts and receives push notifications for verified, dispatched, and resolved updates. Figure 6 shows the resident emergency reporting form, Figure 7 shows the offline queue and SMS fallback flow, and Figure 8 shows the resident report-tracking screen.

**Figure 6. Resident Emergency Reporting Form.** The form captures the incident type, description, photograph, and automatic GPS location before submission to the CDRRMO.

**Figure 7. Offline Queue and SMS Fallback.** Reports captured without mobile data are stored locally, synchronized when connectivity returns, or handed to the phone's SMS application.

**Figure 8. Resident Report Tracking.** The resident monitors the report from pending verification through dispatch, ongoing response, and resolution.

The objective was met. The application provides the required photo capture, automatic GPS location, incident details, offline resilience, and submission path to the CDRRMO. The added idempotency and boundary validation strengthen the original requirement by preventing duplicate and out-of-area reports.

### 3.2.2 To Generate a Dashboard That Allows CDRRMO Personnel to Receive, Monitor, Verify, and Manage Reported Emergency Incidents, Responder Availability, and Incident Status in Real Time

The web dashboard was implemented as a Laravel/Livewire application for authorized CDRRMO personnel. It provides a centralized operations view with summary cards for reported, active, dispatched, ongoing, and resolved incidents, together with charts and recent-incident tables. The dashboard refreshes every ten seconds, so new reports appear without a manual page reload.

To support the "visibly and audibly alerted until acknowledged" requirement, the dashboard displays a pulsing banner for unacknowledged pending incidents and plays an audio tone at a fixed interval while unacknowledged reports remain. Each incident can be acknowledged individually, or all visible alerts can be acknowledged at once. The acknowledgement stores the time and the responsible user, and the action is written to the incident audit trail. This gives the CDRRMO a clear record of who saw the report and when.

The incident detail page shows the photograph, incident type, description, source channel, reporter, GPS coordinates, barangay, map pin, status timeline, assigned responders, AI assessment (when available), possible duplicates, and agency support requests. The page allows authorized personnel to verify an incident, select responders, dispatch, acknowledge, merge a duplicate, dismiss a duplicate suggestion, request external agency support, and update the incident status. The incident list and map use colour-coded badges so personnel can quickly distinguish pending, verified, dispatched, ongoing, resolved, and duplicate reports.

The live map integrates Leaflet.js and OpenStreetMap. It displays incident markers, responder positions, vehicle-group markers, hazard-zone polygons, and recent responder trails. Responders assigned to the same vehicle are rendered as one marker, and unassigned responders within 150 metres are grouped so the map remains readable during large operations. The monitoring page shows each responder's availability, last GPS ping, assigned vehicle, and current incident.

The dashboard also includes user management, responder management with approval and revocation, vehicle management, partner-agency management, narrative-report review, PDF report generation, and a notification delivery log. Figure 9 shows the CDRRMO dashboard with an unacknowledged incident alert, Figure 10 shows the incident detail page, and Figure 11 shows the responder monitoring view.

**Figure 9. CDRRMO Dashboard with Unacknowledged Incident Alert.** The dashboard refreshes every ten seconds and displays a pulsing alert and audible tone until pending reports are acknowledged.

**Figure 10. Incident Detail with GPS Coordinates, AI Assessment, and Response Timeline.** The detail page combines the incident photograph, description, barangay, GPS coordinates, AI assessment, assigned responders, and the status timeline.

**Figure 11. Incident and Responder Monitoring.** The monitoring view lists active incidents with their assigned responders and shows each responder's availability, last GPS ping, and latest coordinates.

The objective was met. The dashboard receives reports from the mobile application and the SMS webhook, supports verification and status management, displays responder availability, and provides near-real-time monitoring through ten-second polling and periodic GPS updates.

### 3.2.3 To Implement a Volunteer Responder Dispatch Module That Automatically Identifies Nearby Volunteer Responders Using Geofencing and the Haversine Distance Algorithm and Sends SMS and In-App Notifications Based on the Reported Incident Location

The dispatch module was implemented in `ResponderMatchingService`. When an incident is verified, the system computes candidate responders using two methods: a Haversine radius search with a default radius of three kilometres, and a barangay-polygon geofence that checks whether a responder's live GPS position falls inside the incident's barangay boundary. The results are merged and duplicate responders are removed. Each candidate is then snapped to an OpenStreetMap road graph so an A* search can return the road distance, a route polyline, and an estimated travel time; candidates are ranked by that travel time, and the straight-line Haversine estimate is used when a coordinate cannot be snapped to the road network. Each candidate row shows the responder's name, organisation, availability, distance, and estimated travel time.

The dashboard presents the ranked candidates as checkboxes. The CDRRMO can dispatch only the selected responders or choose "Dispatch all nearby" when a larger response is required. The actual dispatch is recorded in the `dispatches` table with the incident, responder, assignment time, and initial status. This preserves the human-in-the-loop selection required by the study while still supporting a fast mass-dispatch option during major incidents.

Official CDRRMO responders are treated as directed personnel: their assignment is automatically accepted and acknowledged, and they cannot decline it. Volunteer responders receive the assignment in the `assigned` state and can accept or decline. Accepted assignments move through the server-enforced transitions `accepted → en_route → arrived_on_scene → operation_ongoing → incident_completed`. The server validates every transition and writes an audit entry for each change.

Dispatch and status notifications are sent through Firebase Cloud Messaging and SMS. The SMS path uses Twilio when configured, otherwise the sms-gate.app Android gateway. The notification record stores the provider, provider message identifier, delivery state, and failure reason. Failed SMS deliveries are retried with a back-off schedule and are dead-lettered after the configured attempt limit, so a temporary network or modem failure does not silently lose an emergency alert.

While a responder is en route, the mobile application pushes the device GPS position at most once every twenty seconds. The backend stores the latest position and appends the point to the responder-location history. The dashboard map shows the latest position and a dashed trail of recent movement. The responder is also given a route preview with distance and estimated travel time, and can open the incident location in Google Maps for turn-by-turn guidance.

The responder dispatch screen also shows a "What to bring" card built by `ResponseGuidanceService`. The checklist and safety reminders are rule based on the incident type, while the scene note comes from the AI assessment; both travel with the dispatch payload, so the card still works when the responder loses mobile data after accepting the assignment. Items can be ticked off while preparing, and the card states that it is advisory: the responder still decides what to bring and how to approach the scene.

Figure 12 shows the ranked candidate list and dispatch selection, Figure 13 shows the responder dispatch screen on the mobile application, and Figure 14 shows the live responder trail on the dashboard map.

**Figure 12. Ranked Volunteer Responder Candidates.** The dashboard ranks nearby responders by estimated travel time over the OpenStreetMap road network after a Haversine and barangay-geofence pre-filter, and allows the CDRRMO to select the exact responders to dispatch.

**Figure 13. Volunteer Responder Dispatch Screen.** The responder views the incident details, the suggested equipment checklist, the AI scene note and safety reminders, accepts or declines the assignment, updates the response status, and opens navigation.

**Figure 14. Live Responder Tracking.** The dashboard displays the responder's latest GPS position and recent movement trail while the responder is en route.

The objective was met. The system identifies nearby responders using geofencing and the Haversine algorithm, refines the ranking with A* travel time over the road network, supports selected or mass dispatch, and sends both in-app and SMS notifications. The automatic acceptance rule for official CDRRMO responders and the accept/decline rule for volunteers match the two dispatch tracks described in the study.

### 3.2.4 Supporting Features and Cross-Cutting Results

Several supporting features were implemented to make the core workflow reliable and auditable. These features are not separate objectives but are part of the implemented system.

**SMS and notification handling.** The system supports outbound SMS through Twilio or the sms-gate.app gateway, inbound SMS reports through a token-protected webhook, reporter SMS for verified, dispatched, and resolved incidents, agency support requests with geotagged coordinates, and a notification log with delivery status. The retry and dead-letter mechanism improves the reliability of the SMS channel.

**Duplicate detection.** When a new incident is opened, the system searches for reports of the same incident type within a configurable distance and time window. Possible duplicates are presented as suggestions; the CDRRMO can merge the report into a master incident or dismiss the suggestion. Merged reports are marked with the `duplicate` status and are removed from the active queue, preserving the original report for audit purposes.

**External agency support.** The incident detail page allows CDRRMO personnel to select a partner agency, specify the support needed, and send a geotagged SMS request. The support row records the agency, support type, delivery state, notification reference, and the time the agency was notified.

**AI-assisted assessment.** The advisory AI module produces a preliminary category, urgency, location, and summary, and displays it on the incident detail page with a "not verified" label. The same assessment produces a short scene note for the responding team, which is shown with the rule-based equipment checklist and safety reminders on the responder dispatch screen. The CDRRMO remains responsible for verification and dispatch, and the responder remains responsible for deciding what to bring.

**Security and data integrity.** The system enforces role-based access control, active-account and approved-responder middleware, token revocation, rate limiting on authentication endpoints, UUID idempotency, server-side Digos City boundary validation, responder read isolation, database transactions for verify-and-dispatch, and spatial `location` synchronization. Release builds disallow cleartext HTTP traffic, while debug and profile builds retain HTTP for local testing.

**Functional and regression testing.** The implementation was verified with automated backend and mobile tests. Table 5 summarizes the results at the end of the hardening phase.

**Table 5. Summary of Functional and Regression Test Results**

| Test Area | Method | Result |
|---|---|---|
| Backend authentication, roles, and account status | PHPUnit feature tests | Passed |
| Incident reporting, validation, and Digos boundary checks | PHPUnit feature tests | Passed |
| Dispatch matching, selection, official auto-accept, and status transitions | PHPUnit feature tests | Passed |
| Duplicate detection, merge, and dismissal | PHPUnit feature tests | Passed |
| SMS gateway, inbound SMS, retry, and dead-lettering | PHPUnit feature tests with simulated provider responses | Passed |
| AI assessment and fallback behavior | PHPUnit feature tests | Passed |
| Responder guidance checklist, safety reminders, and AI scene note | PHPUnit and Flutter tests | Passed |
| Vehicle grouping, live tracking, and GeoJSON output | PHPUnit feature tests | Passed |
| Security hardening and idempotency | PHPUnit feature tests | Passed |
| Mobile forms, offline queue, tracking, and dispatch screens | Flutter widget and service tests | 48 tests passed |
| Mobile static analysis | `flutter analyze` | No issues found |
| Complete backend regression | `php artisan test` | 171 tests passed, 781 assertions |

The test results show that the implemented features are internally consistent and that the critical workflows are protected by validation and authorization rules. The backend suite covers the API, web dashboard, notification, GIS, and security behavior, while the mobile suite covers the resident and responder interfaces and the offline queue. Static analysis found no remaining warnings in the mobile codebase.

### 3.2.5 Discussion of Findings

The results show that RESKYO meets its three specific objectives: it provides a mobile reporting channel with automatic GPS and photo capture, a dashboard for receiving and managing incidents and responders, and a dispatch module that ranks nearby responders using geofencing and the Haversine algorithm, refined by A* road travel time, and notifies them through push and SMS.

The implementation also shows several practical improvements over the manual process described in the problem context. Report locations are captured automatically instead of being dictated over the phone, incidents are queued and acknowledged instead of relying on memory, responder candidates are ranked by actual distance instead of being contacted one by one, and every verification, dispatch, and status change is recorded in an audit trail. These features reduce the communication overhead on CDRRMO personnel and give the office a reliable record for monitoring, evaluation, and future planning.

The system is intentionally human-in-the-loop. Reports are not treated as verified until CDRRMO personnel review them, and the AI assessment is advisory only. This is consistent with the study's limitation that the system cannot determine whether a report is real or false. The CDRRMO remains the decision-maker for verification and dispatch.

The implementation also has practical limitations. Live GPS tracking is active while the responder is using the dispatch screen; a background location service would be needed for continuous tracking when the application is closed. Navigation is provided through a route preview and a handoff to Google Maps rather than in-app turn-by-turn guidance. Actual SMS and push delivery require valid Twilio, sms-gate.app, and Firebase credentials, and the AI module requires an API key to use an external model; without these, the system uses the configured fallback or records the delivery failure for follow-up. These limitations do not prevent the core workflow from operating, but they define the next steps for deployment and future enhancement.
