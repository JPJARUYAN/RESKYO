# RESKYO — Usability Testing Protocol (Phase 4)

> Goal: catch navigation, labeling, and status-clarity problems in the mockup
> gallery **before** Phases 5/6 turn it into real views. Run a cold-walk with
> 3–5 outside testers (people who have never seen the app or the document).

---

## 1. Setup

| Item | Detail |
|---|---|
| Artifact under test | `docs/ui-ux/mockup-gallery.html` (open in a browser; the filter tabs map to the roles) |
| Testers | 3–5 people, one per session, 20–25 min each |
| Role | Facilitator sits with the tester, takes notes, does **not** guide or hint |
| Tester profile mix | 1 resident-type, 1 volunteer-responder-type, 1 admin/office-type, rest general |
| Environment | Desktop browser first (admin) + phone-width window (resident/responder frames) |
| Consent | One-line oral note that this is a mockup; nothing is live, data is fake |

### Equipment
- The gallery open with **Light mode** (default) and the tester's role tab active.
- Phone frames shown at ~375 px width for the app screens.
- A task sheet per role (below), a stopwatch, and the observation log (§4).

---

## 2. Task scripts

Each task asks the tester to think aloud and tell the facilitator *what they
expect to happen* before acting.

### Tester A — Resident
1. From the splash, register as a new user. Where do you tap? (expect: Register)
2. Report a fire near your location. Note what you type, whether the GPS chip
   is understandable, and whether the offline chip appears when the device is
   offline.
3. After submitting, track the incident status. Read back the four statuses you
   see on the timeline.
4. Find your previous reports in Incident History and open the most recent one.

### Tester B — Volunteer responder
1. Log in and check your availability. Toggle yourself **Offline** → **On Shift**.
2. A dispatch for a vehicular accident arrives. What information do you have
   before you accept? (expect: location, type, distance from Haversine, reporter
   note)
3. Accept the dispatch and go to the Route screen. Where would you expect the
   "Open in Google Maps" action?
4. After you arrive, how would you mark that you're on scene? Find the two
   responder statuses between *En Route* and *Incident Completed*.

### Tester C — Admin
1. Log in to the dashboard. What are the numbers on the stat cards?
2. On the Live Map, filter the legend. Does a *Resolved* incident still appear?
3. Open the Incident List and verify a pending incident, then dispatch it.
4. Open **Partner Agency Coordination**. Name the columns of the agency table and
   find the most recent coordination log entry.
5. Check the Analytics page: which chart shows dispatches per responder?

---

## 3. Heuristics checklist (facilitator observes)

| Heuristic | Pass | Note |
|---|---|---|
| Status vocabulary is internally consistent on every screen (resident screens never show responder terms and vice versa) | | |
| Primary action color = red; every screen has one obvious primary action | | |
| Offline chip appears with a *Saved* message, not an error | | |
| Dispatch Detail shows distance + type + location before accept | | |
| Partner Agency Coordination matches Responder Management's table style | | |
| Dark mode reads well on the same screens | | |
| The logo is the official mark everywhere (never a redraw) | | |

---

## 4. Observation log template

```
Tester: ____   Role task: [Resident / Responder / Admin]   Mode: [Light / Dark]
Task #: ____   Time to complete: ____s   Outcome: [Completed / Completed w/ help / Failed]

Steps taken (what the tester actually tapped/expected):
  …

Misleading labels / dead ends / confusing colors:
  …

Testers' own words (quotes):
  "…"
```

---

## 5. Severity ratings

| Severity | Meaning |
|---|---|
| 🔴 Critical | Blocks the task; must fix before Phase 5/6 builds the screen |
| 🟡 Major | Slows the task noticeably; fix or document |
| 🟢 Minor | Cosmetic / preference; note for polish pass |

---

## 6. Summary (fill after all sessions)

| Session | Role task | Critical | Major | Minor | Overall (1–5) |
|---|---|---|---|---|---|
| T1 | | | | | |
| T2 | | | | | |
| T3 | | | | | |
| T4 | | | | | |
| T5 | | | | | |

### Most common findings (top 5)
1. `_`

### Decisions taken
| # | Finding | Decision | Where applied |
|---|---|---|---|
| | | | style guide / gallery / code |

### Status
- [ ] Phase 4 usability check complete (≥3 testers)
- [ ] Critical issues closed
- [ ] Result rolled into Chapter III panel
