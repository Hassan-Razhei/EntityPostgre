# Manuscripter Technology - Reference Specification 📜

**Status:** Current (V2 Modular)
**Primary Component:** `ManuscriptClient.vue`
**Note:** This document originated as a V1 monolith specification. The implementation is now modular; historical V1 sections are marked rather than deleted.

---

## 1. Core Architecture

### Inputs (Props)
| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `manuscript` | Object | Required | Primary manuscript entity. |
| `siblings` | Array | `[]` | Related versions/copies. |
| `activeChildId` | String | `null` | Active page/content-node UUID. |
| `activeSlug` | String | `null` | Legacy slug field; not the primary navigation prop. |

### State (`@/Technologies/Store/ManuscriptStore.js`)
| State | Description |
|-------|-------------|
| `shotNumber` | Current page index (1-based), synced with `activeChildId`. |
| `viewMode` | `list`, `grid`, or `default`. |
| `isCompareMode` | Side-by-side version comparison. |
| `selectedVersionIds` | Versions displayed; one in single mode, multiple in compare mode. |
| `panelWidths` | Split-pane width percentages in compare mode. |
| `windowWidth` | Responsive filmstrip calculations. |

`setResource()` calls `reset()` first. It runs on mount and when `manuscript.id` changes, so state does not leak across entities.

---

## 2. Behaviors

### Navigation
- `shotNumber` changes emit `navigate` with a **page ID**, not a slug.
- `activeChildId` changes update `shotNumber`.
- Inertia handles route visits and rapid navigation cancellation.
- `parseFilename(url)` uses `try/catch` and returns `'N/A'` on failure.

### Compare Resizing
- Custom split-pane resizing without external libraries.
- `mousemove`/`mouseup` listeners during drag.
- RTL-aware delta calculation.
- Minimum panel width: 10%.
- Widths reset to equal distribution when versions change.

### Versions & Comparison
- `allVersions` merges `manuscript` + `siblings`.
- Single mode: selecting a version replaces `selectedVersionIds`.
- Compare mode: toggles selection; prevents deselecting the last version.

---

## 3. UI Zones & Layout

### A. Viewport (`<main>`)

1. **Default View (Metadata Table):**
   - Thumbnail, shot number, "Shot X", filename.
   - Click selects the shot; double-click switches to `list` and scrolls to it.
   - Hover "View" action.

2. **Grid View (Contact Sheet):**
   - Responsive grid.
   - Hover overlay with shot number.
   - Active indicator dot.

3. **List View (Reading Mode):**
   - **Single:** vertical scroll of full-width images, lazy loaded.
   - **Compare:** horizontal flex container with resizable dividers.

### B. Header HUD
- Absolute top bar with gradient background.
- Version pills, global shot input, view toggles (List/Grid/Default), and Compare switch.

### C. Footer HUD
- Horizontal filmstrip with active shot highlighting.
- Zoom `- 100% +` buttons are **visual placeholders** with no handlers.
- Displays "Shot #X".

### D. Detail Viewer — Deprecated
- `UI/DetailViewer.vue` is marked `@deprecated P1d` and is not mounted/imported in live code.
- Pan/zoom capabilities described in the old V1 spec belong to this deprecated component, not to the current `ManuscriptClient`.
- There is no `ManuscriptViewer.vue` in the repository.

---

## 4. Critical Implementation Details
- **Scroll-to-Shot:** `scrollIntoView({ block: 'center' })` inside a 100ms timeout after a view switch.
- **Scrollbars:** `.custom-scrollbar` WebKit styling.
- **Z-Index:** content `z-0`, header/footer overlays `z-10`, resize handles `z-50`.
- **Responsive:** `windowWidth` is tracked for internal layout calculations.

---

## 5. Historical V1 Notes
- The original V1 spec described a monolithic `ManuscriptViewer.vue` with pan/zoom and a `ResourceNavigator` toolbar. That implementation is deprecated/unmounted.
- The duplicate "UI Zones & Layout" section from the V1 document was consolidated here rather than kept twice.
- `activeSlug` was the V1 navigation field; the live implementation uses `activeChildId` and page IDs.

---

## 6. Testing
- `ManuscriptStore` reset/switch behavior: `Store/__tests__/manuscriptStore.test.js`.
- Component entity switching: `Manuscripter/__tests__/ManuscriptClient.test.js`.
- Use the disposable `entity_adapter_p0_test` database for backend tests (`phpunit.p0.xml`).

---

**Last Updated:** 2026-12-12
**Maintainer:** Entity Development Team
