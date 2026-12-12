import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import axios from 'axios'
import { useEditorStore } from '../../../Store/EditorStore'

const { lockState } = vi.hoisted(() => ({
    lockState: {
        nodeId: { value: null },
        lockToken: { value: null },
    },
}))

vi.mock('@/Technologies/Common/studioLock', async (importOriginal) => {
    const actual = await importOriginal()

    return {
        ...actual,
        useStudioLock: () => ({
            ...lockState,
            setConflict: vi.fn(),
        }),
    }
})

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
    },
}))

const NODE_A = '11111111-1111-4111-8111-111111111111'
const NODE_B = '22222222-2222-4222-8222-222222222222'
const SAVED_AT = '2026-12-12T09:00:00+00:00'

const deferred = () => {
    let resolve
    let reject
    const promise = new Promise((res, rej) => {
        resolve = res
        reject = rej
    })

    return { promise, resolve, reject }
}

let consoleLogSpy
let consoleErrorSpy

beforeEach(() => {
    setActivePinia(createPinia())
    lockState.nodeId.value = NODE_A
    lockState.lockToken.value = 'token-a'
    axios.post.mockReset()
    consoleLogSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
    consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
})

afterEach(() => {
    consoleLogSpy.mockRestore()
    consoleErrorSpy.mockRestore()
})

describe('EditorStore save lifecycle', () => {
    it('tracks dirty state against the last saved snapshot', async () => {
        const store = useEditorStore()

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_A, title: 'فصل', content: '<p>old</p>' },
        )

        expect(store.hasUnsavedChanges).toBe(false)

        store.updateContent('<p>new</p>')
        expect(store.hasUnsavedChanges).toBe(true)

        axios.post.mockResolvedValueOnce({
            data: { message: 'ok', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)
        expect(store.hasUnsavedChanges).toBe(false)
    })

    it('shares one request between concurrent save calls', async () => {
        const store = useEditorStore()

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_A, title: 'فصل', content: '<p>old</p>' },
        )
        store.updateContent('<p>new</p>')

        const request = deferred()
        axios.post.mockReturnValueOnce(request.promise)

        const first = store.save({ mode: 'milestone' })
        const second = store.save({ mode: 'milestone' })

        expect(axios.post).toHaveBeenCalledTimes(1)

        request.resolve({ data: { message: 'ok', last_saved: SAVED_AT } })

        await expect(first).resolves.toBe(true)
        await expect(second).resolves.toBe(true)
        expect(axios.post).toHaveBeenCalledTimes(1)
    })

    it('does not apply a stale save response to a newly loaded node', async () => {
        const store = useEditorStore()

        store.loadDocument(
            { slug: 'book-one', children: [{ id: NODE_A }] },
            { id: NODE_A, title: 'فصل', content: '<p>node-a</p>' },
        )
        store.updateContent('<p>node-a-edited</p>')

        const request = deferred()
        axios.post.mockReturnValueOnce(request.promise)

        const savePromise = store.save({ mode: 'milestone' })

        store.loadDocument(
            { slug: 'book-one', children: [{ id: NODE_B }] },
            { id: NODE_B, title: 'باب', content: '<p>node-b</p>' },
        )
        lockState.nodeId.value = NODE_B
        lockState.lockToken.value = 'token-b'

        request.resolve({ data: { message: 'ok', last_saved: SAVED_AT } })
        await savePromise

        expect(store.currentContentNode.id).toBe(NODE_B)
        expect(store.content).toBe('<p>node-b</p>')
        expect(store.currentContentNode.content).toBe('<p>node-b</p>')
    })

    it('takes one editor HTML snapshot per save and reuses it', async () => {
        const store = useEditorStore()

        const editor = {
            getHTML: vi.fn(() => '<p>editor</p>'),
            getText: vi.fn(() => 'editor text'),
            getJSON: vi.fn(() => ({ type: 'doc' })),
            state: { doc: { forEach: () => {} } },
        }

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_A, title: 'فصل', content: '<p>old</p>' },
        )
        store.setEditor(editor)

        axios.post.mockResolvedValueOnce({
            data: { message: 'ok', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        expect(editor.getHTML).toHaveBeenCalledTimes(1)
        expect(editor.getText).toHaveBeenCalledTimes(1)
        expect(editor.getJSON).toHaveBeenCalledTimes(1)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.content).toBe('<p>editor</p>')
        expect(payload.html_content).toBe('<p>editor</p>')
        expect(payload.plain_text).toBe('editor text')
        expect(payload.json_content).toEqual({ type: 'doc' })
    })
})
