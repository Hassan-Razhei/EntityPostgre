# Editor Technology - Reference Specification 📜

**Status:** Current
**Stack:** Tiptap (Vue 3) + Pinia + Vite
**Purpose:** A polymorphic rich-text editor for scholarly content (books, manuscripts, audio, video) with domain-specific extensions.

---

## 1. Core Architecture

### State: `resources/js/Technologies/Store/EditorStore.js` (Pinia)
- **Polymorphism:** `book`, `manuscript`, `audio`, `video`.
- **State:** `currentEntity`, `currentContentNode`, `content`, `editorMode`, `isSaving`, `lastSaveMessage`, `lastSaveIsError`.
- **Actions:** `loadDocument()`, `save()`, `snapshotEditor()`.
- **Snapshot:** `snapshotEditor()` captures `getHTML/getText/getJSON/doc` once per save; callers reuse it for the payload and full-view split.
- **Not in this store:** autosave. `startAutoSave()` does **not** exist here.

### Editor: `Editor/Core/TiptapEditor.vue`
- Wraps the Tiptap instance and extension configuration.
- **Registered families:** StarterKit, Table, Image, FileNode, custom Poetry/Quran/Footnote extensions, Placeholder, DragAndDrop, DragHandle, CommandExtension.
- **Caveat:** `Underline` and `Link` imports exist, but their registration lines are commented out. Do not claim those extensions as active without re-enabling them.
- **Events:** `setEditor`, `update:modelValue`, `navigate`; footnote click handling.

### Commands: `Editor/Core/TiptapStore.js`
- `executeCommand(name, value)` maps command names to Tiptap chains.
- `isActive(name, attrs)` reads selection state.
- Some command-map branches are legacy/unreachable; prefer the registered extension commands.

### Autosave: `Editor/Composables/useEditorSave.js`
- 30-second interval, started from `StudioLayout.vue`.
- Skips ephemeral/non-UUID nodes.
- Flushes on unmount where the host permits.

---

## 2. UI Layout & Components

### `Editor/EditorClient.vue`
- Entry component used by Studio and Sandbox.
- Renders the toolbar, editor surface, upload error banner, and scroll container.

### `Editor/Sandbox.vue`
- Standalone sandbox at `/dev/editor`.
- Protected by `auth`, `active`, and Studio role middleware.

### `Editor/UI/Toolbar/EditorToolbar.vue`
- Modular toolbar groups: History, Structure, Formatting, Lists, Blocks, Insert, Alignment, Scientific, Heritage.
- No built-in previous/next navigation.
- Save is triggered from the Studio header or `Ctrl/Cmd+S` in `StudioLayout.vue`.

### `/editor-test`
- Gated to `local/testing` in `routes/web.php`.
- `EditorTestController` renders `Editor/EditorPage`, which **does not exist**.
- Do not document `/editor-test` as a working editor; use `Sandbox.vue` or Vitest.

---

## 3. Extensions

1. **Poetry (`PoetryExtension`)**
   - Block-level Sadr/Ajuz visualization.
   - Node view: `Poetry/PoetryNodeView.vue`.
   - The legacy `PoetryModal.vue` is deprecated; current insertion flows through the editor command/toolbar path.
2. **Quran (`QuranExtension`)**
   - Custom Quranic verse node.
   - Node view: `Quran/QuranicVerseView.vue`.
   - The legacy `QuranicVerseModal.vue` is deprecated.
3. **Footnotes (`FootnoteExtension`)**
   - Inline markers backed by `FootnoteStore`.
   - `FootnoteEditor.vue` is the live editor; `FootnoteModal.vue` is deprecated.
4. **Slash Commands (`CommandExtension`)**
   - Triggered by `/`.
   - Suggestions in `Commands/SuggestionUtils.js`.
5. **Drag & Drop**
   - `DragAndDropExtension` uploads dropped/pasted files; no data URLs.
   - `DragHandleExtension` provides block handles.
   - `Nodes/File/FileNode.js` renders file attachments.

---

## 4. Uploads

- Route: `POST /studio/uploads` (`studio.uploads.store`).
- Controller: `StudioUploadController`.
- Limits: 10MB (`max:10240`).
- MIME allowlist: `jpg`, `jpeg`, `png`, `webp`, `gif`, `pdf`, `docx`.
- Storage: `public` disk under `uploads/{user_id}`.
- Frontend: `Extensions/DragAndDrop/uploadFile.js` uses explicit `axios`/`ziggy-js` imports and shows a visible error on failure.

---

## 5. Save, Lock, and Concurrency

- Endpoint: `POST /studio/{type}/{slug}/{childId?}/save`.
- Single-node saves require a valid `lock_token`; the server rejects missing/stale locks.
- Full view (`childId=full`) is exempt from the single-node lock requirement.
- Full-view saves send:
  - `segments` (per-child split),
  - `base_content_hashes` for optimistic concurrency,
  - and the aggregate HTML/JSON/text.
- Stale full-view batches are rejected with `409 stale_content`.
- Payload keys: `content`, `html_content`, `json_content`, `plain_text`, `segments`, `base_content_hashes`.
- `resources/js/types/studioContracts.ts` is the wire-aligned TypeScript contract.

---

## 6. Navigation

- Studio full view/node switches use Inertia `router.get` with `preserveState`/`preserveScroll`.
- Do not use `window.history.pushState`.
- Ephemeral MediaStore segments have no server route; they are either mapped to a persisted child or loaded locally as read-only.
- Browser back/forward is handled by Inertia, not manual `popstate`.

---

## 7. Styling

- No `index.css` inside `Editor/`.
- No `@tailwindcss/typography` dependency.
- Styles live in `TiptapEditor.vue` `<style>` and `resources/css/app.css`.
- RTL is enabled by the editor/Studio shell; fonts and prose styles are defined in the component styles.

---

## 8. Deprecated / Known Gaps

Marked `@deprecated P1d` and intentionally not deleted:
`Core/VideoSceneEditor.vue`, `Core/AudioSegmentEditor.vue`, `UI/EditorFloatingMenu.vue`, `UI/EditorBubbleMenu.vue`, `UI/TableBubbleMenu.vue`, `UI/Modals/ExportModal.vue`, `UI/Modals/FootnoteModal.vue`, `UI/Modals/PoetryModal.vue`, `UI/Modals/QuranicVerseModal.vue`, `Composables/useEditorNavigation.js`.

Other gaps:
- No `Core/EditorConfig.js`, `Timestamp*`, `SearchReplaceModal.vue`, `SpecialCharsModal.vue`, `QuranNodeView.vue`, or `FootnoteNodeView.vue`.
- No root `Modals/` directory.
- Link/Underline extensions are registered only if their commented imports are re-enabled.

---

## 9. Testing

- Vitest suites live under `Editor/__tests__/` and adjacent `__tests__/` folders.
- Relevant coverage: toolbar save lifecycle, uploads, full-view splitting, footnote JSON parsing, suggestion lifecycle, explicit-import guard.
- Backend tests use `phpunit.p0.xml` with the disposable `entity_adapter_p0_test` database.
