import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, inject, nextTick } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { router } from '@inertiajs/vue3'
import StudioLayout from '../StudioLayout.vue'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import {
    acquire as acquireStudioLock,
    isLocked as studioIsLocked,
    nodeId as studioNodeId,
    release as releaseStudioLock,
    stopHeartbeat as stopStudioHeartbeat,
} from './mocks/useStudioLockMock'
import {
    acquire as acquireDocumentLock,
    isLocked as documentIsLocked,
    lockToken as documentLockToken,
    release as releaseDocumentLock,
    stopHeartbeat as stopDocumentHeartbeat,
} from './mocks/useDocumentLockMock'
import {
    count as historyCount,
    error as historyError,
    isLoading as historyLoading,
    load as loadHistory,
    versions as historyVersions,
} from './mocks/useVersionSummariesMock'
import { insertNode } from './mocks/useStudioContentProcessMock'
import { useEditorSave } from './mocks/useEditorSaveMock'
import { confirmAction } from './mocks/confirmDialogMock'
import { reloadAfterMediaDeletion } from './mocks/studioMediaDeletionMock'

vi.mock('../Composables/useStudioLock', () => import('./mocks/useStudioLockMock.js'))
vi.mock('@/Technologies/Common/documentLock', () => import('./mocks/useDocumentLockMock.js'))
vi.mock('../Composables/useVersionSummaries', () => import('./mocks/useVersionSummariesMock.js'))
vi.mock('../Composables/useStudioContentProcess', () => import('./mocks/useStudioContentProcessMock.js'))
vi.mock('../../Editor/Composables/useEditorSave', () => import('./mocks/useEditorSaveMock.js'))
vi.mock('@/Technologies/Common/confirmDialog', () => import('./mocks/confirmDialogMock.js'))
vi.mock('../Composables/studioMediaDeletion', () => import('./mocks/studioMediaDeletionMock.js'))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const OTHER_NODE = '22222222-2222-4222-8222-222222222222'

const SplitPaneStub = defineComponent({
    name: 'SplitPane',
    template: '<div data-test="split-pane"><slot name="pane-1" /><slot name="pane-2" /></div>',
})

const EditorPaneStub = defineComponent({
    name: 'EditorPane',
    props: ['initialContent', 'type', 'mediaEntity'],
    emits: ['navigate', 'navigate-full', 'add-node', 'deleted'],
    setup() {
        return {
            toggleDock: inject('toggleDock'),
            isPlayerDocked: inject('isPlayerDocked'),
        }
    },
    template: `
        <div data-test="editor-pane">
            <span data-test="dock-state">{{ isPlayerDocked ? 'docked' : 'floating' }}</span>
            <button data-test="toggle-dock" @click="toggleDock">toggle-dock</button>
            <button data-test="editor-navigate" @click="$emit('navigate', '${OTHER_NODE}')">navigate</button>
            <button data-test="editor-navigate-full" @click="$emit('navigate-full')">navigate-full</button>
            <button data-test="editor-add" @click="$emit('add-node', { type: 'segment', title: 'New', time: 5 })">add</button>
            <button data-test="editor-deleted" @click="$emit('deleted')">deleted</button>
        </div>
    `,
})

const ReferencePaneStub = defineComponent({
    name: 'ReferencePane',
    props: ['type', 'entity', 'activeChildId'],
    template: '<div data-test="reference-pane" />',
})

const StudioAddButtonStub = defineComponent({
    name: 'StudioAddButton',
    props: ['visualMap', 'type', 'slug', 'contextData'],
    template: '<div data-test="studio-add-button" />',
})

const VersionHistoryPanelStub = defineComponent({
    name: 'VersionHistoryPanel',
    props: ['versions', 'count', 'type', 'slug', 'nodeId', 'disabled', 'loadError'],
    emits: ['close', 'restored'],
    template: `
        <div data-test="history-panel">
            <button data-test="history-restored" @click="$emit('restored')">restored</button>
            <button data-test="history-close" @click="$emit('close')">close</button>
        </div>
    `,
})

const baseProps = (overrides = {}) => ({
    type: 'audio',
    entity: {
        id: 'entity-1',
        slug: 'audio-one',
        title: 'Audio One',
        children: [
            { id: OTHER_NODE, slug: 'node-two', title: 'Two', start_time: 30 },
        ],
    },
    editorContent: '<p>text</p>',
    fullContent: '<h2 class="structure-marker" data-id="' + NODE_ID + '">Full</h2>',
    isFullView: false,
    activeChildId: NODE_ID,
    title: 'Audio One',
    visual_map: {},
    contentNode: {
        id: NODE_ID,
        slug: 'node-one',
        title: 'One',
        content: '<p>text</p>',
    },
    contentVersions: [],
    contentVersionsCount: 0,
    _legacy: {},
    ...overrides,
})

const wrappers = []

const mountLayout = (props = {}) => {
    const wrapper = mount(StudioLayout, {
        attachTo: document.body,
        props: { ...baseProps(), ...props },
        global: {
            plugins: [pinia],
            stubs: {
                SplitPane: SplitPaneStub,
                EditorPane: EditorPaneStub,
                ReferencePane: ReferencePaneStub,
                StudioAddButton: StudioAddButtonStub,
                VersionHistoryPanel: VersionHistoryPanelStub,
                StudioLockStatus: true,
                DocumentLockStatus: true,
            },
        },
    })

    wrappers.push(wrapper)

    return wrapper
}

let pinia
let consoleWarn

beforeEach(() => {
    pinia = createPinia()
    setActivePinia(pinia)

    studioNodeId.value = null
    studioIsLocked.value = false
    acquireStudioLock.mockClear()
    releaseStudioLock.mockClear()
    stopStudioHeartbeat.mockClear()

    documentLockToken.value = null
    documentIsLocked.value = false
    acquireDocumentLock.mockClear()
    releaseDocumentLock.mockClear()
    stopDocumentHeartbeat.mockClear()

    historyVersions.value = []
    historyCount.value = 0
    historyLoading.value = false
    historyError.value = null
    loadHistory.mockClear()

    insertNode.mockReset()
    insertNode.mockResolvedValue({ ok: true })
    useEditorSave.mockClear()
    confirmAction.mockReset()
    confirmAction.mockResolvedValue(true)
    reloadAfterMediaDeletion.mockClear()

    vi.mocked(router.get).mockClear()
    vi.mocked(router.reload).mockClear()
    vi.mocked(router.visit).mockClear()

    consoleWarn = vi.spyOn(console, 'warn').mockImplementation(() => {})
})

afterEach(() => {
    wrappers.forEach((wrapper) => wrapper.unmount())
    wrappers.length = 0
    vi.restoreAllMocks()
    document.body.innerHTML = ''
})

describe('StudioLayout', () => {
    it('loads the active node and acquires the node lock on mount', async () => {
        mountLayout()
        await flushPromises()

        const editorStore = useEditorStore()
        const mediaStore = useMediaStore()

        expect(editorStore.editorMode).toBe('audio')
        expect(mediaStore.isOpen).toBe(true)
        expect(editorStore.currentContentNode.id).toBe(NODE_ID)
        expect(acquireStudioLock).toHaveBeenCalledWith(NODE_ID)
        expect(releaseDocumentLock).toHaveBeenCalled()
    })

    it('acquires the document lock in full view and saves with it', async () => {
        const editorStore = useEditorStore()
        const save = vi.spyOn(editorStore, 'save').mockResolvedValue(true)

        const wrapper = mountLayout({ isFullView: true, contentNode: null })
        await flushPromises()

        expect(acquireDocumentLock).toHaveBeenCalledWith('audio', 'entity-1')
        expect(releaseStudioLock).toHaveBeenCalled()
        expect(documentIsLocked.value).toBe(true)
        expect(wrapper.find('#studio-save-btn').attributes('disabled')).toBeUndefined()

        await wrapper.find('#studio-save-btn').trigger('click')
        expect(save).toHaveBeenCalledWith({ mode: 'milestone' })
    })

    it('disables the full-view save until the document lock is held', async () => {
        acquireDocumentLock.mockImplementationOnce(async () => {})
        const wrapper = mountLayout({ isFullView: true, contentNode: null })
        await flushPromises()

        expect(documentIsLocked.value).toBe(false)
        expect(wrapper.find('#studio-save-btn').attributes('disabled')).toBeDefined()

        documentIsLocked.value = true
        await nextTick()
        expect(wrapper.find('#studio-save-btn').attributes('disabled')).toBeUndefined()
    })

    it('switches locks when leaving full view', async () => {
        const wrapper = mountLayout({ isFullView: true, contentNode: null })
        await flushPromises()
        acquireStudioLock.mockClear()

        await wrapper.setProps({
            isFullView: false,
            contentNode: baseProps().contentNode,
        })
        await flushPromises()

        expect(releaseDocumentLock).toHaveBeenCalled()
        expect(acquireStudioLock).toHaveBeenCalledWith(NODE_ID)
    })

    it('saves on Ctrl/Cmd+S', async () => {
        const editorStore = useEditorStore()
        const save = vi.spyOn(editorStore, 'save').mockResolvedValue(true)
        mountLayout()
        await flushPromises()

        window.dispatchEvent(new KeyboardEvent('keydown', { key: 's', ctrlKey: true }))
        expect(save).toHaveBeenCalledWith({ mode: 'milestone' })
    })

    it('disables saving and shows the status for ephemeral nodes', async () => {
        const wrapper = mountLayout({
            contentNode: { id: 'local-segment', slug: 'local-segment', title: 'Local', content: '<p>local</p>' },
            activeChildId: 'local-segment',
        })
        await flushPromises()

        expect(wrapper.find('#studio-save-btn').attributes('disabled')).toBeDefined()
        expect(wrapper.find('#studio-save-btn').attributes('title')).toContain('لا يمكن حفظ عقدة مؤقتة')
        expect(wrapper.find('[role="status"]').text()).toContain('عقدة مؤقتة')
    })

    it('reloads an active child change only when there are no unsaved changes', async () => {
        const wrapper = mountLayout()
        await flushPromises()
        const editorStore = useEditorStore()

        await wrapper.setProps({
            activeChildId: OTHER_NODE,
            contentNode: { id: OTHER_NODE, slug: 'node-two', title: 'Two', content: '<p>two</p>' },
        })
        expect(editorStore.currentContentNode.id).toBe(OTHER_NODE)

        editorStore.updateContent('<p>dirty</p>')
        await wrapper.setProps({
            activeChildId: NODE_ID,
            contentNode: baseProps().contentNode,
        })
        await flushPromises()

        expect(editorStore.currentContentNode.id).toBe(OTHER_NODE)
        expect(consoleWarn).toHaveBeenCalledWith(expect.stringContaining('Ignoring server node sync'))
    })

    it('ignores editorContent prop updates while dirty', async () => {
        const wrapper = mountLayout()
        await flushPromises()
        const editorStore = useEditorStore()

        await wrapper.setProps({ editorContent: '<p>server</p>' })
        expect(editorStore.content).toBe('<p>server</p>')

        editorStore.updateContent('<p>dirty</p>')
        await wrapper.setProps({ editorContent: '<p>other</p>' })
        await flushPromises()

        expect(editorStore.content).toBe('<p>dirty</p>')
        expect(consoleWarn).toHaveBeenCalledWith(expect.stringContaining('Ignoring server content sync'))
    })

    it('loads history summaries and reloads after restore', async () => {
        const wrapper = mountLayout()
        await flushPromises()

        await wrapper.find('#studio-history-btn').trigger('click')
        await flushPromises()

        expect(loadHistory).toHaveBeenCalled()
        expect(wrapper.find('[data-test="history-panel"]').exists()).toBe(true)

        await wrapper.find('[data-test="history-restored"]').trigger('click')
        expect(router.reload).toHaveBeenCalledWith({
            only: ['contentNode', 'editorContent', 'fullContent', 'contentVersions', 'contentVersionsCount', '_legacy'],
        })
    })

    it('disables history in full view', async () => {
        const wrapper = mountLayout({ isFullView: true, contentNode: null })
        await flushPromises()

        expect(wrapper.find('#studio-history-btn').attributes('disabled')).toBeDefined()
    })

    it('flushes dirty content before navigation and blocks on a refused confirmation', async () => {
        const wrapper = mountLayout()
        await flushPromises()
        const editorStore = useEditorStore()
        const save = vi.spyOn(editorStore, 'save').mockResolvedValue(false)
        editorStore.updateContent('<p>dirty</p>')
        confirmAction.mockResolvedValueOnce(false)

        await wrapper.find('[data-test="editor-navigate-full"]').trigger('click')
        await flushPromises()

        expect(save).toHaveBeenCalledWith({ mode: 'autosave', silent: true })
        expect(confirmAction).toHaveBeenCalled()
        expect(router.get).not.toHaveBeenCalled()
    })

    it('navigates to a child after a successful flush', async () => {
        const wrapper = mountLayout()
        await flushPromises()
        const editorStore = useEditorStore()
        vi.spyOn(editorStore, 'save').mockResolvedValue(true)

        await wrapper.find('[data-test="editor-navigate"]').trigger('click')
        await flushPromises()

        expect(router.get).toHaveBeenCalledWith(
            expect.stringContaining('studio.show'),
            {},
            { preserveState: true, preserveScroll: true },
        )
    })

    it('inserts nodes and surfaces insertion failures', async () => {
        const wrapper = mountLayout()
        await flushPromises()

        await wrapper.find('[data-test="editor-add"]').trigger('click')
        await flushPromises()
        expect(insertNode).toHaveBeenCalledWith('segment', 'New', 5)

        insertNode.mockResolvedValueOnce({ ok: false, message: 'تعذر الإضافة' })
        await wrapper.find('[data-test="editor-add"]').trigger('click')
        await flushPromises()

        expect(wrapper.find('[dusk="studio-insert-error"]').text()).toContain('تعذر الإضافة')
    })

    it('reloads after media deletion', async () => {
        const wrapper = mountLayout()
        await flushPromises()

        await wrapper.find('[data-test="editor-deleted"]').trigger('click')
        expect(reloadAfterMediaDeletion).toHaveBeenCalledWith(router)
    })

    it('toggles the dock and renders the manuscript split layout', async () => {
        const audio = mountLayout()
        await flushPromises()
        expect(audio.find('[data-test="dock-state"]').text()).toBe('docked')

        await audio.find('[data-test="toggle-dock"]').trigger('click')
        expect(audio.find('[data-test="dock-state"]').text()).toBe('floating')

        const manuscript = mountLayout({ type: 'manuscript' })
        await flushPromises()
        expect(manuscript.find('[data-test="split-pane"]').exists()).toBe(true)
        expect(manuscript.find('[data-test="reference-pane"]').exists()).toBe(true)
    })

    it('updates media time from the test event and cleans up on unmount', async () => {
        const removeListener = vi.spyOn(window, 'removeEventListener')
        const wrapper = mountLayout()
        await flushPromises()
        const mediaStore = useMediaStore()
        const editorStore = useEditorStore()
        editorStore.setDocumentLockToken('document-token')

        window.dispatchEvent(new CustomEvent('test:set-time', { detail: 42 }))
        expect(mediaStore.currentTime).toBe(42)

        wrapper.unmount()

        expect(releaseStudioLock).toHaveBeenCalledWith({ keepalive: true })
        expect(releaseDocumentLock).toHaveBeenCalledWith({ keepalive: true })
        expect(stopStudioHeartbeat).toHaveBeenCalled()
        expect(stopDocumentHeartbeat).toHaveBeenCalled()
        expect(editorStore.documentLockToken).toBeNull()
        expect(removeListener).toHaveBeenCalledWith('keydown', expect.any(Function))
        expect(removeListener).toHaveBeenCalledWith('test:set-time', expect.any(Function))
    })

    it('renders work_code/event_code and copy_symbol instead of legacy code in the studio header', async () => {
        const manuscript = mountLayout({
            type: 'manuscript',
            entity: {
                ...baseProps().entity,
                work_code: 'MS-GRP-7',
                copy_symbol: 'A2',
                code: 'LEGACY-MANUSCRIPT-CODE',
            },
        })
        await flushPromises()

        expect(manuscript.text()).toContain('MS-GRP-7')
        expect(manuscript.text()).toContain('A2')
        expect(manuscript.text()).not.toContain('LEGACY-MANUSCRIPT-CODE')

        const audio = mountLayout({
            entity: {
                ...baseProps().entity,
                event_code: 'EVT-9',
                copy_symbol: 'B1',
                code: 'LEGACY-AUDIO-CODE',
            },
        })
        await flushPromises()

        expect(audio.text()).toContain('EVT-9')
        expect(audio.text()).toContain('B1')
        expect(audio.text()).not.toContain('LEGACY-AUDIO-CODE')
    })
})
