import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { ref } from 'vue'
import axios from 'axios'
import { setEditorLockAdapter, useEditorStore } from '../EditorStore'

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
    },
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const SAVED_AT = '2026-12-12T09:00:00+00:00'
const EPHEMERAL_MESSAGE = 'لا يمكن حفظ عقدة مؤقتة — افتح العقدة المحفوظة أولاً.'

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

describe('EditorStore ephemeral save guard', () => {
    it('refuses to save a node flagged as ephemeral', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'clip', children: [] },
            { id: 'seg-1700000000000', title: 'مقطع', content: 'x', isEphemeral: true },
        )

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBe(EPHEMERAL_MESSAGE)
        expect(store.lastSaveIsError).toBe(true)
    })

    it('refuses to save a slug identifier even without the ephemeral flag', async () => {
        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: 'chapter-one', title: 'فصل', content: '<p>نص</p>' },
        )

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(store.lastSaveMessage).toBe(EPHEMERAL_MESSAGE)
        expect(store.lastSaveIsError).toBe(true)

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        expect(store.lastSaveIsError).toBe(false)
    })

    it('still saves a UUID node when the injected lock adapter matches', async () => {
        setEditorLockAdapter(createLockAdapter({ nodeId: NODE_ID, lockToken: 'fake-token' }))

        const store = useEditorStore()
        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        axios.post.mockResolvedValueOnce({
            data: { last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        expect(axios.post).toHaveBeenCalledTimes(1)
        expect(axios.post.mock.calls[0][1].lock_token).toBe('fake-token')
        expect(store.lastSaveIsError).toBe(false)
        expect(store.lastSaveMessage).toBe('تم الحفظ بنجاح')
    })
})
