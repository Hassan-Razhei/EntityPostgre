# Reader Technology - Reference Specification 📖

**Status:** Implemented (V2)
**Primary Component:** `ReaderClient.vue`
**Purpose:** Source of truth for the public Reader experience across books, manuscripts, audio, and video transcripts.

> This specification follows the current sibling-folder conventions in `resources/js/Technologies`. The historical `.cursorrules` reference was removed because no such file exists in the repository.

---

## 1. Core Architecture

### Inputs (Props)
| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `type` | String | Required | `book`, `manuscript`, `audio`, `video`. |
| `entity` | Object | Required | Primary entity metadata. |
| `content` | Object | `null` | Current content payload. |
| `html_content` | String | `null` | Rendered HTML for the current node. |
| `isFullView` | Boolean | `false` | Full-document mode. |
| `activeChildId` | String | `null` | Active content-node UUID. |
| `activeSlug` | String | `null` | Legacy slug; kept for compatibility. |
| `hierarchy` | Array | `[]` | Table-of-contents nodes. |
| `readingPosition` | Object | `null` | Saved position (`scroll_offset`, `node_slug`). |
| `title` | String | `null` | Page title. |
| `siblings_content` | Array | `[]` | Sibling nodes for manuscript views. |

### State (`Core/ReaderStore.js`)
| State | Description |
|-------|-------------|
| `currentNode` | Active content node. |
| `fontSize` | Reader font size; default 18. |
| `theme` | `light`, `dark`, or `sepia`; persisted as `reader_theme`. |
| `isTocOpen` | TOC sidebar visibility. |
| `isSearchOpen` | Search sidebar visibility. |
| `scrollProgress` | Reading progress (0–100). |
| `bookmarks` | Persisted bookmarks (`reader_bookmarks`), no UI consumer yet. |
| `isFullscreen` | Store flag; no Fullscreen API consumer yet. |

---

## 2. Behaviors

### Navigation
- TOC and next/previous emit navigation through Inertia route visits.
- `activeChildId` is the primary active-node identifier.
- Browser back/forward is Inertia-managed.

### Reading Position
- Saved only for authenticated users.
- Endpoint: `POST /api/reader/position` (`reader.save-position`).
- Debounce: 600ms.
- Restore: `readingPosition.scroll_offset` into `#reader-viewport` after mount.
- No `localStorage`/`sessionStorage` position persistence.

### Progress
- Scroll position is coalesced with `rafCoalesce.js` (one frame).
- `scrollProgress` feeds the progress bar.

### Search
- Server-side search only.
- Route `reader.search` is **authenticated** (`auth`/`active`).
- Guests do not see the search button and `/` is ignored.
- Request race guard ignores stale responses.
- Results render in a sidebar; in-document highlighting/match count is **planned**, not implemented.

### Themes
- `Core/useTheme.js` provides `light`, `dark`, `sepia` class sets.
- Theme is persisted through `ReaderStore.setTheme` to `reader_theme`.
- No CSS-variable theme system.

### Media Sync and Playlist Deletion
- `MediaSync.vue` highlights the active segment and seeks on click.
- `PlayerClient` confirms deletion, deletes the segment, and emits `deleted`.
- `ReaderClient` calls `refreshReaderAfterPlaylistDeletion(router)` with `READER_PLAYLIST_RELOAD_PROPS`.
- The Reader never navigates to Studio after deletion.

---

## 3. UI Layout

### Reading Viewport
- Scroll container: `#reader-viewport`.
- Centered content column with RTL typography.
- `ContentView.vue` renders the current HTML.

### Header
- Sticky header with entity title, progress, TOC toggle, search (authenticated), theme/settings.
- No auto-hide behavior.

### Table of Contents
- `TableOfContents.vue` sidebar with expand/collapse.
- Active-node highlighting and scroll-to-active.
- Search is a separate sidebar, not a TOC title filter.

### Footer
- Previous/next controls.
- "X of Y" for manuscripts.
- No reading-time estimate.

---

## 4. Keyboard Shortcuts

| Key | Action |
|-----|--------|
| `/` | Toggle search (authenticated only) |
| `F` | Toggle `isFullscreen` store flag (no Fullscreen API yet) |
| `T` | Toggle TOC |
| `ArrowLeft` / `ArrowRight` | Previous/next (RTL order) |
| `Ctrl`/`Cmd` + `,` | Toggle reading settings |

No `+`/`-`, `Ctrl+F`, or `B` shortcuts exist in the current implementation.

---

## 5. Data Flow & Backend

### Routes
- `GET /reader/{type}/{slug}/{childId?}` (`reader.show`, public).
- `GET /reader/{type}/{slug}/search` (`reader.search`, authenticated).
- `POST /api/reader/position` (`reader.save-position`, authenticated).

### Response Shape (Reader page)
- `entity`, `content`, `html_content`, `hierarchy`, `readingPosition`, `activeChildId`, `activeSlug`, `siblings_content`.
- Media nodes include `start_time`/`end_time` where available.

### Component Structure
```
Technologies/Reader/
├── ReaderClient.vue
├── Core/
│   ├── ReaderStore.js
│   └── useTheme.js
├── UI/
│   ├── ContentView.vue
│   ├── MediaSync.vue
│   ├── ProgressBar.vue
│   ├── ReadingControls.vue
│   ├── SearchPanel.vue
│   └── TableOfContents.vue
├── readerContract.js
├── readerShortcuts.js
├── readerAuth.js
├── readerPlaylist.js
└── rafCoalesce.js
```

`resources/js/Pages/Reader/Show.vue` exists but is unused; `ReaderController` renders `Technologies/Reader/ReaderClient`.

---

## 6. Planned / Not Implemented
- In-document search highlighting and match count.
- Bookmarks UI (`toggleBookmark` exists, no UI consumer).
- Real Fullscreen API.
- Lazy loading/unloading of adjacent nodes.
- Reading-time estimates.
- Dual-pane TOC mode.
- `sessionStorage` restoration.
- `.cursorrules`/`.ai/rules` references (files do not exist).

---

## 7. Design Principles
1. Distraction-free reading.
2. Accessibility-first controls and focus management.
3. Performance: coalesced scroll and bounded media updates.
4. Customization: font size and themes.
5. Respect for content typography.

---

**Last Updated:** 2026-12-12
**Maintainer:** Entity Development Team
