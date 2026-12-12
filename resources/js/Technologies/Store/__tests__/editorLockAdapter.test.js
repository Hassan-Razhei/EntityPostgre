import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { ref } from 'vue'
import axios from 'axios'
import { setEditorLockAdapter, useEditorStore } from '../EditorStore'
import { useStudioLock } from '@/Technologies/Common/studioLock'

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
        delete: vi.fn(),
    },
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const SAVED_AT = '2026-12-12T09:00:00+00:00'

const createLockAdapter = ({ nodeId = null, lockToken = null } = {}) => ({
    nodeId: ref(nodeId),
    lockToken: ref(lockToken),
    setConflict: vi.fn(),
})

let consoleLogSpy
let consoleErrorSpy

beforeEach(() => {
    setActivePinia(createPinia())
    setEditorLockAdapter(null)

    axios.post.mockReset()

    consoleLogSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
    consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
})

afterEach(() => {
    setEditorLockAdapter(null)
    consoleLogSpy.mockRestore()
    consoleErrorSpy.mockRestore()
})

describe('EditorStore lock adapter', () => {
    it('saves with the lock token exposed by the injected adapter', async () => {
        const lockAdapter = createLockAdapter({ nodeId: NODE_ID, lockToken: 'fake-token' })
        setEditorLockAdapter(lockAdapter)

        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save()).resolves.toBe(true)

        expect(axios.post).toHaveBeenCalledTimes(1)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.lock_token).toBe('fake-token')
        expect(payload).not.toHaveProperty('lock_node_id')
    })

    it('falls back to the shared Studio lock when the adapter is cleared', async () => {
        useStudioLock().reset()

        setEditorLockAdapter(null)

        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBe('لا يمكن الحفظ: لا يوجد قفل نشط لهذه العقدة.')
    })
})
