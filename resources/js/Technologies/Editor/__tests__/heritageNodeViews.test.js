import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import QuranicVerseView from '../Extensions/Quran/QuranicVerseView.vue'
import PoetryNodeView from '../Extensions/Poetry/PoetryNodeView.vue'

const nodeViewStub = {
    template: '<div><slot /></div>',
}

describe('Heritage node views', () => {
    it('updates Quran text attributes inline', async () => {
        const updateAttributes = vi.fn()
        const wrapper = mount(QuranicVerseView, {
            props: {
                node: { attrs: { text: '', surah: '', ayah: '' } },
                updateAttributes,
                deleteNode: vi.fn(),
            },
            global: { stubs: { NodeViewWrapper: nodeViewStub } },
        })

        await wrapper.find('textarea[aria-label="نص الآية"]').setValue('نص جديد')

        expect(updateAttributes).toHaveBeenCalledWith({ text: 'نص جديد' })
    })

    it('updates poetry sadr/ajuz attributes inline', async () => {
        const updateAttributes = vi.fn()
        const wrapper = mount(PoetryNodeView, {
            props: {
                node: { attrs: { sadr: '', ajuz: '', poet: '', source: '' } },
                updateAttributes,
                deleteNode: vi.fn(),
            },
            global: { stubs: { NodeViewWrapper: nodeViewStub } },
        })

        await wrapper.find('input[aria-label="صدر البيت"]').setValue('الصدر')
        await wrapper.find('input[aria-label="عجز البيت"]').setValue('العجز')

        expect(updateAttributes).toHaveBeenCalledWith({ sadr: 'الصدر' })
        expect(updateAttributes).toHaveBeenCalledWith({ ajuz: 'العجز' })
    })
})
