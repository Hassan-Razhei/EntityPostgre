import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import axios from 'axios'
import { useEditorStore } from '../EditorStore'

const { lockState, setConflict } = vi.hoisted(() => ({
    lockState: {
        nodeId: { value: null },
        lockToken: { value: null },
    },
    setConflict: vi.fn(),
}))

vi.mock('@/Technologies/Common/studioLock', async (importOriginal) => {
    const actual = await importOriginal()

    return {
        ...actual,
        useStudioLock: () => ({
            ...lockState,
            setConflict,
        }),
    }
})

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
    },
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const OTHER_NODE_ID = '22222222-2222-4222-8222-222222222222'
const SAVED_AT = '2026-12-07T12:00:00+00:00'

const CONFLICT_DATA = {
    message: 'القفل محجوز لمستخدم آخر',
    code: 'lock_conflict',
    locked_by: '33333333-3333-4333-8333-333333333333',
    expires_at: '2026-12-07T12:00:45+00:00',
}

let alertSpy
let consoleErrorSpy

beforeEach(() => {
    setActivePinia(createPinia())

    lockState.nodeId.value = null
    lockState.lockToken.value = null

    setConflict.mockReset()
    axios.post.mockReset()
    useEditorStore().setDocumentLockToken('document-lock-token')

    alertSpy = vi.spyOn(window, 'alert').mockImplementation(() => {})
    consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
})

afterEach(() => {
    alertSpy.mockRestore()
    consoleErrorSpy.mockRestore()
})

describe('EditorStore save payload', () => {
    it('blocks a full-view save without a document lock token', async () => {
        const store = useEditorStore()
        store.setDocumentLockToken(null)
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: 'full', title: 'كامل المحتوى', content: '<p>نص</p>' },
        )

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(store.lastSaveMessage).toContain('قفل المستند')
        expect(axios.post).not.toHaveBeenCalled()
    })

    it('sends lock_token when the active lock belongs to the saved node', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = 'lock-token-1'

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save()).resolves.toBe(true)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.lock_token).toBe('lock-token-1')
        expect(payload).not.toHaveProperty('lock_node_id')
        expect(payload.save_mode).toBe('autosave')
    })

    it('blocks a single node save when there is no active lock', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBe('لا يمكن الحفظ: لا يوجد قفل نشط لهذه العقدة.')
    })

    it('blocks a single node save when the active lock belongs to another node', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        lockState.nodeId.value = OTHER_NODE_ID
        lockState.lockToken.value = 'lock-token-other'

        await expect(store.save()).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBe('لا يمكن الحفظ: لا يوجد قفل نشط لهذه العقدة.')
    })

    it('stays silent when an auto-save is blocked without a lock', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        await expect(store.save({ mode: 'autosave', silent: true })).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBeNull()
    })

    it('sends autosave by default and milestone when requested', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = 'lock-token-1'

        axios.post
            .mockResolvedValueOnce({
                data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
            })
            .mockResolvedValueOnce({
                data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
            })

        await store.save()
        await store.save({ mode: 'milestone' })

        expect(axios.post.mock.calls[0][1].save_mode).toBe('autosave')
        expect(axios.post.mock.calls[1][1].save_mode).toBe('milestone')
    })

    it('sends lock_node_id with lock_token when saving the full view under a lock', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: 'full', title: 'كامل المحتوى', content: '<h2>فصل</h2><p>نص</p>' },
        )

        lockState.nodeId.value = OTHER_NODE_ID
        lockState.lockToken.value = 'lock-token-full'

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.child_id).toBe('full')
        expect(payload.document_lock_token).toBe('document-lock-token')
        expect(payload.lock_token).toBe('lock-token-full')
        expect(payload.lock_node_id).toBe(OTHER_NODE_ID)
        expect(payload.save_mode).toBe('milestone')
    })

    it('sends the document lock token for a full view save without a node lock', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: 'full', title: 'كامل المحتوى', content: '<h2>فصل</h2><p>نص</p>' },
        )

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.child_id).toBe('full')
        expect(payload.document_lock_token).toBe('document-lock-token')
        expect(payload).not.toHaveProperty('lock_token')
        expect(payload).not.toHaveProperty('lock_node_id')
    })

    it('stores the returned revision and shows its number in the save message', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = 'lock-token-1'

        const revision = {
            id: 'revision-uuid',
            node_type: 'content_node',
            node_id: NODE_ID,
            version_number: 7,
            content_hash: 'hash',
            title: 'فصل',
            content_html: '<p>نص</p>',
            content_json: null,
            plain_text: 'نص',
            word_count: 1,
            char_count: 2,
            change_summary: null,
            created_by: null,
            created_at: SAVED_AT,
        }

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT, revision },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        expect(store.lastRevision).toEqual(revision)
        expect(store.lastRevisions).toEqual([revision])
        expect(store.lastSaveMessage).toBe('تم الحفظ — مراجعة #7')
    })

    it('stores all revisions returned by a full-view save and reports their count', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: 'full', title: 'كامل المحتوى', content: '<h2>فصل</h2><p>نص</p>' },
        )

        const firstRevision = {
            id: 'revision-one',
            node_type: 'content_node',
            node_id: NODE_ID,
            version_number: 3,
            title: 'فصل',
        }

        const secondRevision = {
            id: 'revision-two',
            node_type: 'content_node',
            node_id: OTHER_NODE_ID,
            version_number: 4,
            title: 'باب',
        }

        axios.post.mockResolvedValueOnce({
            data: {
                message: 'تم الحفظ بنجاح',
                last_saved: SAVED_AT,
                revisions: [firstRevision, secondRevision],
            },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        expect(store.lastRevision).toEqual(firstRevision)
        expect(store.lastRevisions).toEqual([firstRevision, secondRevision])
        expect(store.lastSaveMessage).toBe('تم الحفظ — 2 مراجعات')
    })

    it('routes a 423 response to setConflict and returns false without an alert', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = 'lock-token-1'

        axios.post.mockRejectedValueOnce({
            response: {
                status: 423,
                data: CONFLICT_DATA,
            },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(setConflict).toHaveBeenCalledWith(CONFLICT_DATA)
        expect(store.lastSaveMessage).toBe('تعذر الحفظ: القفل محجوز لمستخدم آخر')
        expect(alertSpy).not.toHaveBeenCalled()
    })
})
