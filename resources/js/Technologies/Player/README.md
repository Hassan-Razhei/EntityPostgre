# Media Player Technology 🎥

**Documentation Status:** ✅ Up to Date (Modular V2 Architecture)

The **Media Player** module provides a draggable, resizable media player for Studio and Reader. It supports audio and video, segment navigation, and an explicit unavailable state when no real media exists.

## 🏗 Modular Architecture

### Core Components
| Component | Description |
|-----------|-------------|
| **`MediaPlayer.vue`** | Main orchestrator. Window positioning, sizing, and UI assembly. |
| **`PlayerClient.vue`** | Integration layer. Props, source resolution, segment navigation, deletion events. |
| **`playerSource.js`** | Pure source resolver: active segment → main file → demo (explicit flag) → unavailable. |

### UI Components (`/UI`)
| Component | Description |
|-----------|-------------|
| **`PlayerHeader.vue`** | Window controls and title; drag starts from `pointerdown`. |
| **`PlayerControls.vue`** | Play/pause, seek, volume, speed, segments. |
| **`PlayerPlaylist.vue`** | Segment list with duration and active state. |
| **`ResizeHandles.vue`** | Resize handles; resize starts from `pointerdown`. |
| **`PlayerMenu.vue`** | Additional player menu. |
| **`VideoScreen.vue`** | `<video>`/`<audio>` surface. |

### State Management
- **`@/Technologies/Store/MediaStore.js`**: shared Pinia store.
  - Window state: `isDocked`, `isIntegrated`, `isMaximized`, `isPlaylistOpen`, `isOpen`, `isCollapsed`, `sizeMode`.
  - Position/dimensions: `windowPos`, `dimensions`.
  - `isFloating` is a **derived computed getter** (`!isDocked && !isIntegrated`), not stored state.
  - Volume/playback rate live in `Composables/useMedia.js`.
- **`Composables/useMedia.js`**: HTML5 media element events, mute/volume, bounded `timeupdate`.

## 🌟 Key Features

### 1. Window Management
- Draggable header, resizable edges/corners.
- Pointer Events + pointer capture when available; mouse fallback for synthetic events.
- Modes: floating, docked, integrated, maximized.

### 2. Sizing & Positioning
- Audio: 240px height; video: 480px.
- Initial position: `20px, 130px`.
- Z-index: full mode `z-[999999]`, floating `z-[90]`, integrated `z-50`. Do not describe all modes as `z-[999999]`.

### 3. Source Resolution
1. Active segment `file_path`.
2. Main media file (`media.versions[0].file_path || media.file_path`).
3. Demo sample only when `import.meta.env.VITE_PLAYER_DEMO === 'true'`.
4. Otherwise `{ src: null, unavailable: true }` and a visible "الوسائط غير متاحة" banner.
- There is **no external fallback in normal mode**.

### 4. Segment Deletion
- `window.confirm` first.
- `DELETE route('api.segments.destroy')`.
- Removes the local segment, emits `deleted`.
- Reader reloads its props; Studio reloads Studio props. Neither navigates to the Studio full view.

### 5. Keyboard Shortcuts
`Space`, `ArrowLeft/Right`, `ArrowUp/Down`, `M`, `F` (as implemented in `playerShortcuts.js` / `PlayerControls.vue`).

## 🛠 Usage

```vue
<PlayerClient
    :type="'audio'"
    :media="mediaObject"
    :active-child-id="currentNodeId"
    :is-integrated="false"
    @deleted="handleDeleted"
/>
```

The old `:active-slug` example is stale; use `:active-child-id`.

### Events
- `@toggle-dock`
- `@close`
- `@segment-change`
- `@deleted`

## ⚠️ Maintenance Notes
- Keep `playerSource.js` as the single source-resolution authority.
- Do not add a sample fallback outside the explicit demo flag.
- Pointer capture is best-effort; tests may pass mouse events, and the store falls back to mouse listeners.
- RTL: `PlayerHeader.vue` swaps DOM order for `dir="rtl"`; be careful when reordering.
