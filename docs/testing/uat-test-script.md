# RESKYO — User Acceptance Testing (UAT) Protocol & Forms (Phase 9)

> Goal: confirm the live system works for the people who will actually run it —
> CDRRMO personnel (admin) and volunteer testers (resident / responder roles).
> **This is the most heavily weighted evidence for the panel.** Document every
> session with timing, screenshots, and feedback forms; the compiled results
> become Chapter IV (system implementation) and Chapter V (testing) of the
> thesis document.

---

## 1. Setup

| Item | Detail |
|---|---|
| Environment | Backend (`php artisan serve` on the CDRRMO machine) + admin dashboard (Laravel Blade) + mobile app built with `flutter build apk --release` on ≥2 Android devices |
| Testers | ≥3 CDRRMO personnel + ≥2 volunteer testers, one session each, 25–40 min |
| Role | Facilitator hands over the task sheet, times each task, screenshots, and takes notes. Does **not** guide or hint |
| Networks | Run once on the office LAN and once on mobile data (SIM 1). Record which for every task |
| Consent | Oral consent noted per session: this is a live test with a separate test database (`RESKYO_APP_ENV=uat`); do not submit real personal data |
| Data prep | Seed: ≥2 incident types, ≥3 responders with real phones, ≥1 test account per role |

### Equipment
- Task sheet per role (§2), stopwatch, observation log (§4), feedback form (§5).
- Screenshot device: ADB `adb exec-out screencap -p > shot.png` on Android.

---

## 2. Task scripts

Each task: tester reads it aloud, states what they expect, then acts.
`PASS = completed without facilitator help and without a workaround.`

### Role A — Resident (2 sessions: one online, one with airplane mode ON)

1. Register a new account. (expect: success, lands on home)
2. **Online run:** report a fire near your location. GPS chip must show
   "GPS captured"; submit and note the confirmation.
3. **Offline run (airplane mode ON):** report a vehicular accident. Expect the
   report to save locally with *"Saved on your device"* — never an error.
4. Turn airplane mode OFF; pull to refresh on Track. Expect the saved report to
   flush automatically and appear in **My reports**.
5. Open the incident and read the status timeline. Confirm the four resident
   statuses (Pending Verification → Dispatched → Ongoing → Resolved) never show
   responder vocabulary.
6. Submit a report with each required field missing — confirm friendly
   validation messages, not crashes.

### Role B — Volunteer responder (1 session)

1. Log in, toggle availability Offline → On Shift. (expect: badge updates)
2. A dispatch for a vehicular accident arrives. List the info available *before*
   accepting (type, location, distance, reporter note).
3. Accept. (expect: status "Accepted", screen advances to En Route)
4. Mark En Route, Arrived on Scene, Operation Ongoing, Incident Completed —
   in order, no skipped states.
5. Decline a second dispatch; confirm the "another responder may pick it up"
   message and that actions disable.

### Role C — CDRRMO admin (1 session)

1. Log in to the dashboard. Read the stat cards aloud.
2. From the Live Map, open a pending incident and **Verify** it. (expect:
   nearest available responder auto-matched, dispatch row created)
3. Confirm the SMS + push attempt rows appear in the notification log.
4. Open Incident List; filter by status; open a *Resolved* incident.
5. Check Partner Agency Coordination shows the recent coordination entries.

---

## 3. Acceptance criteria

- All Role A tasks pass in both online and offline runs.
- Offline submission never shows an error state; data survives a force-stop +
  relaunch before flushing.
- Responder can move through all five status transitions in order.
- Admin verify-and-dispatch creates exactly one dispatch for the matched
  responder (no duplicates on retry).
- No cross-role vocabulary leaks (resident screens show only resident statuses).
- Validation failures are friendly; no crashes or unhandled errors.

---

## 4. Observation log template

```
Session: UAT-____   Role: [Resident / Responder / Admin]   Network: [LAN / SIM]
Tester ID: ____   Device/OS: ____   Date: ____   Facilitator: ____

Task # | Expected (tester's words) | Outcome (C/CH/F) | Time (s) | Notes / screenshot
1      |                            |                  |          |
2      |                            |                  |          |
...

Steps taken that deviated from the happy path:
  …

Confusing labels / dead ends:
  …

Quotes (verbatim):
  "…"
```

## 5. Feedback form (one per session)

| # | Question | Rating (1–5) | Comment |
|---|---|---|---|
| 1 | How easy was reporting an incident? | | |
| 2 | How clear were the status labels? | | |
| 3 | How did the offline message feel? (never saw / confusing / clear) | | |
| 4 | How confident are you that your report reached the CDRRMO? | | |
| 5 | How easy was accepting/updating a dispatch? (responder) | | |
| 6 | How useful was the dashboard for verifying & dispatching? (admin) | | |
| 7 | Would you trust this system for real emergency reporting? | | |
| Open | What would stop you from using this daily? | | |

## 6. Severity ratings

| Severity | Meaning |
|---|---|
| 🔴 Critical | Blocks the task or trust; must fix before panel |
| 🟡 Major | Slows the task noticeably; fix or document as known limitation |
| 🟢 Minor | Cosmetic / preference; note for polish pass |

## 7. Rehearsal record (lab run, not a scored UAT session)

Run by the developer on a single device from the lab desk (2026-08-06) to
validate the script before the panel sessions. No CDRRMO personnel/testers
involved — do **not** count this as a UAT session.

- Role A online + offline (airplane mode) reporting, admin verify-and-dispatch,
  responder accept → en route → arrived → ongoing → completed, resident
  Resolved view, and FCM alert delivery all exercised successfully.
- Roll-up: `docs/testing/field-test-logs.md` §5 (Rehearsal A). Evidence
  screenshots: `docs/testing/uat-rehearsal/08`–`14`.
- Key operational prerequisite found: the detached backend needs a running
  queue worker (`storage/serve.cmd` updated to start `reskyo-queue`) or
  notification jobs stall in `jobs`.
- Remaining true field requirements (humans + real network): Role A #5
  (status vocabulary), GPS accuracy, notification deltas, and the three
  required testers.

---

## 8. Summary (fill after all sessions)

| Session | Role | Network | Critical | Major | Minor | Overall (1–5) |
|---|---|---|---|---|---|---|
| UAT-01 | | | | | | |
| UAT-02 | | | | | | |
| UAT-03 | | | | | | |
| UAT-04 | | | | | | |
| UAT-05 | | | | | | |

### Top findings
1. `_`

### Decisions taken
| # | Finding | Decision | Where applied |
|---|---|---|---|
| | | | code / docs / limitation |

### Chapter material
- [ ] Screenshots archived per session (folder: `docs/testing/uat-*/`)
- [ ] Compiled findings drafted into Chapter IV/V
- [ ] All 🔴 closed, 🟡 documented in Limitations
