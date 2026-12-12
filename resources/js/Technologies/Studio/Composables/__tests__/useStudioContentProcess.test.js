import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import axios from 'axios'
import { route } from 'ziggy-js'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import { useStudioContentProcess } from '../useStudioContentProcess'

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
    },
}))

const VISUAL_MAP = {
    segment: { tag: 'h4', behavior: 'marker', label: 'مقطع' },
}

let consoleLogSpy
let consoleErrorSpy

const stubAxios = () => {
    const post = vi.mocked(axios.post)
    post.mockReset()

    return post
}

beforeEach(() => {
    setActivePinia(createPinia())

    const editorStore = useEditorStore()
    editorStore.setEditorMode('audio')
    editorStore.currentEntity = { slug: 'clip' }
    editorStore.setResourceData({ visual_map: VISUAL_MAP })

    consoleLogSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
    consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
})

afterEach(() => {
    consoleLogSpy.mockRestore()
    consoleErrorSpy.mockRestore()
    vi.unstubAllEnvs()
})

describe('useStudioContentProcess insertNode', () => {
    it('returns a failure and rolls back the optimistic segment when persistence fails', async () => {
        const post = stubAxios()
        post.mockRejectedValueOnce({ response: { data: { message: 'خطأ في الخادم' } } })

        const editorStore = useEditorStore()
        const mediaStore = useMediaStore()
        const { insertNode } = useStudioContentProcess()

        const result = await insertNode('segment', 'مقطع', 5)

        expect(result.ok).toBe(false)
        expect(result.message).toContain('فشل')
        expect(mediaStore.segments).toHaveLength(0)
        expect(editorStore.lastSaveMessage).toContain('فشل')
        expect(editorStore.lastSaveIsError).toBe(true)
    })

    it('returns the optimistic segment and clears the error flag on success', async () => {
        const post = stubAxios()
        post.mockResolvedValueOnce({ data: { message: 'ok' } })

        const editorStore = useEditorStore()
        const mediaStore = useMediaStore()
        const { insertNode } = useStudioContentProcess()

        const result = await insertNode('segment', 'مقطع', 5)

        expect(result.ok).toBe(true)
        expect(result.segment.slug).toMatch(/^seg-/)
        expect(mediaStore.segments).toHaveLength(1)
        expect(editorStore.lastSaveIsError).toBe(false)
        expect(post).toHaveBeenCalledWith(
            route('studio.nodes.store', { type: 'audio', slug: 'clip' }),
            expect.objectContaining({ type: 'segment', title: 'مقطع', time: 5 }),
        )
    })

    it('emits debug logs in development', async () => {
        vi.stubEnv('DEV', true)
        const post = stubAxios()
        post.mockResolvedValueOnce({ data: { message: 'ok' } })

        await useStudioContentProcess().insertNode('segment', 'مقطع', 5)

        expect(consoleLogSpy).toHaveBeenCalledWith('[useStudioContentProcess] Sending persistence request...')
        expect(consoleLogSpy).toHaveBeenCalledWith('[useStudioContentProcess] Persistence successful:', 'ok')
    })

    it('stays silent outside development', async () => {
        vi.stubEnv('DEV', false)
        const post = stubAxios()
        post.mockResolvedValueOnce({ data: { message: 'ok' } })

        const result = await useStudioContentProcess().insertNode('segment', 'مقطع', 5)

        expect(result.ok).toBe(true)
        expect(consoleLogSpy).not.toHaveBeenCalled()
    })

    it('returns a failure when no entity is selected', async () => {
        stubAxios()

        const editorStore = useEditorStore()
        editorStore.currentEntity = null

        const result = await useStudioContentProcess().insertNode('segment', 'مقطع', 5)

        expect(result).toEqual({ ok: false, message: 'تعذر تحديد الكيان.' })
    })

    it('returns a failure for an unsupported node type', async () => {
        const post = stubAxios()

        const result = await useStudioContentProcess().insertNode('unknown', 'غير مدعوم', 5)

        expect(result).toEqual({ ok: false, message: 'نوع العنصر غير مدعوم.' })
        expect(post).not.toHaveBeenCalled()
    })
})
