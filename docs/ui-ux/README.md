# RESKYO — Phase 4: UI/UX Design & Prototyping

Finalized visual identity, style guide, and interactive prototype for RESKYO
(Laravel/MySQL backend rebuild + Flutter app). This is the design contract that
Phases 5 (Laravel Blade dashboard) and 6 (Flutter app) build from.

## Contents

| Artifact | Path | What it is |
|---|---|---|
| Style guide | [`style-guide.md`](./style-guide.md) | Tokens, typography, components, the two status vocabularies, changelog vs the old mockup |
| Mockup prototype | [`mockup-gallery.html`](./mockup-gallery.html) | 18 screens across Resident/Responder/Admin with role tabs + dark mode; open in any browser |
| Usability protocol | [`usability-testing.md`](./usability-testing.md) | Test scripts, heuristics, log templates, severity ratings |
| Chapter III panel | [`chapter3-uiux.md`](./chapter3-uiux.md) | The deliverable panel for the documentation set |
| Brand assets | [`assets/brand/`](./assets/brand/) | Master SVGs + PNG icon family |
| Icon generator | [`scripts/generate-icons.ps1`](./scripts/generate-icons.ps1) | Re-runnable PowerShell that renders the PNG family via GDI+ |

## Quick start

1. Open `mockup-gallery.html` in a browser. Use the tabs to switch role
   (`All / Resident / Responder / Admin`) and the toggle for dark mode.
2. Cross-check any screen's labels/badges against `style-guide.md` — status
   words map 1:1 to the Laravel enums (`emergency_incidents.status`,
   `dispatches.status`, `volunteer_responders.availability_status`).
3. To modify the brand PNGs, edit `generate-icons.ps1` and re-run it; outputs
   are written to `assets/brand/`.

## Asset mirrors (already deployed)

| Consumer | Path |
|---|---|
| Flutter app | `reskyo_mobile_app/assets/brand/` |
| Laravel dashboard | `reskyo-backend/public/images/brand/` |

## Phase 4 requirements checklist

- [x] Official RESKYO logo used as the brand mark (never redrawn)
- [x] Palette derived from the logo
- [x] Mockup gallery checked against the Laravel vocabularies
- [x] **Partner Agency Coordination** admin screen added
- [x] **Offline-state indicator** added to Report Incident
- [x] SVG + PNG assets exported (Play Store, adaptive, web, apple-touch, favicon)
- [ ] Usability check with 3–5 testers run (protocol ready; results to be logged in `usability-testing.md` and `chapter3-uiux.md`)
- [x] Chapter III UI/UX section produced
