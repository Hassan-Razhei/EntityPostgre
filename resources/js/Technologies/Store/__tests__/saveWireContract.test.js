import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import axios from 'axios'
import { useEditorStore } from '../EditorStore'

// EditorStore imports useStudioLock from
// '@/Technologies/Common/studioLock'. If that module moves again, this mock
// path must move with it or the store will block the save for lack of an
// active lock.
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
const SAVED_AT = '2026-12-12T09:00:00+00:00'

let consoleLogSpy
let consoleErrorSpy

beforeEach(() => {
    setActivePinia(createPinia())

    lockState.nodeId.value = NODE_ID
    lockState.lockToken.value = 'lock-token-wire'

    setConflict.mockReset()
    axios.post.mockReset()

    consoleLogSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
    consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
})

afterEach(() => {
    consoleLogSpy.mockRestore()
    consoleErrorSpy.mockRestore()
})

describe('EditorStore save wire contract', () => {
    it('sends the wire names html_content/json_content instead of content_html/content_json', async () => {
        const store = useEditorStore()

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )
        store.setEditor({
            getHTML: () => '<p>نص</p>',
            getText: () => 'نص',
            getJSON: () => ({ type: 'doc' }),
            state: { doc: null },
        })

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)
        expect(axios.post).toHaveBeenCalledTimes(1)

        const payload = axios.post.mock.calls[0][1]

        // Fields read by UnifiedEditorController::save.
        expect(payload).toHaveProperty('child_id', NODE_ID)
        expect(payload).not.toHaveProperty('content')
        expect(payload).toHaveProperty('html_content', '<p>نص</p>')
        expect(payload).toHaveProperty('plain_text', 'نص')
        expect(payload).toHaveProperty('json_content', { type: 'doc' })
        expect(payload).toHaveProperty('save_mode', 'milestone')

        // The /studio route maps html_content/json_content internally and never
        // reads the legacy content_html/content_json aliases on the wire.
        expect(payload).not.toHaveProperty('content_html')
        expect(payload).not.toHaveProperty('content_json')
        expect(Object.keys(payload)).not.toContain('content_html')
        expect(Object.keys(payload)).not.toContain('content_json')
    })

    it('omits editor-only metadata when no editor exists', async () => {
        const store = useEditorStore()

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>نص</p>' },
        )

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        const payload = axios.post.mock.calls[0][1]

        expect(payload).not.toHaveProperty('plain_text')
        expect(payload).not.toHaveProperty('json_content')
        expect(payload).not.toHaveProperty('content')
        expect(payload).toHaveProperty('html_content', '<p>نص</p>')
    })

    it('sends footnote bodies once in the payload and strips them from json_content', async () => {
        const store = useEditorStore()
        const documentJson = {
            type: 'doc',
            content: [{
                type: 'paragraph',
                content: [{
                    type: 'text',
                    text: '[1]',
                    marks: [{
                        type: 'scientificFootnote',
                        attrs: {
                            id: 'f1',
                            type: 'sharh',
                            preview: 'preview',
                            content_json: { type: 'doc', content: [] },
                        },
                    }],
                }],
            }],
        }

        store.loadDocument(
            { slug: 'book-one', children: [] },
            { id: NODE_ID, title: 'فصل', content: '<p>[1]</p>' },
        )
        store.setEditor({
            getHTML: () => '<p>[1]</p>',
            getText: () => '[1]',
            getJSON: () => documentJson,
            state: { doc: null },
        })

        axios.post.mockResolvedValueOnce({
            data: { message: 'تم الحفظ بنجاح', last_saved: SAVED_AT },
        })

        await expect(store.save({ mode: 'milestone' })).resolves.toBe(true)

        const payload = axios.post.mock.calls[0][1]

        expect(payload.footnotes).toEqual({
            f1: {
                type: 'sharh',
                preview: 'preview',
                content_json: { type: 'doc', content: [] },
            },
        })
        expect(payload.json_content.content[0].content[0].marks[0].attrs).not.toHaveProperty('content_json')
        expect(payload.html_content).not.toContain('data-content-json')
    })
})
