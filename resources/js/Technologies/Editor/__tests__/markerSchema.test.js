import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { nextTick } from 'vue'
import TiptapEditor from '../Core/TiptapEditor.vue'

describe('Tiptap marker schema', () => {
    it('round-trips structural marker attributes through getHTML', async () => {
        setActivePinia(createPinia())

        const wrapper = mount(TiptapEditor, {
            props: { modelValue: '<p>start</p>' },
            attachTo: document.body,
        })

        await vi.waitFor(() => {
            if (!wrapper.emitted('setEditor')) {
                throw new Error('editor not ready')
            }
        })

        const editor = wrapper.emitted('setEditor')?.[0]?.[0]

        expect(editor).toBeTruthy()

        editor.commands.insertMarkerNode('chapter', 'عنوان', {
            level: 2,
            id: 'node-1',
            time: 12,
            folio: 'f-1',
            page: 'p-1',
            contentHash: 'hash-1',
        })

        const html = editor.getHTML()

        expect(html).toContain('data-id="node-1"')
        expect(html).toContain('data-segment-link="true"')
        expect(html).toContain('data-start-time="12"')
        expect(html).toContain('data-folio="f-1"')
        expect(html).toContain('data-page="p-1"')
        expect(html).toContain('data-content-hash="hash-1"')
        expect(html).toMatch(/<span[^>]*data-segment-link/)

        wrapper.unmount()
    })
})
