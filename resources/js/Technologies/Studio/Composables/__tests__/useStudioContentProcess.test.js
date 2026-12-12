import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import { useStudioContentProcess } from '../useStudioContentProcess'

const VISUAL_MAP = {
    segment: { tag: 'h4', behavior: 'marker', label: 'مقطع' },
}

const originalAxios = globalThis.axios

let consoleLogSpy
let consoleErrorSpy

const stubAxios = () => {
    const post = vi.fn()
    globalThis.axios = { post }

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
    if (originalAxios === undefined) {
        delete globalThis.axios
    } else {
        globalThis.axios = originalAxios
    }

    consoleLogSpy.mockRestore()
    consoleErrorSpy.mockRestore()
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
            '/studio/audio/clip/nodes',
            expect.objectContaining({ type: 'segment', title: 'مقطع', time: 5 }),
        )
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
